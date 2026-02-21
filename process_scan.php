<?php
// ============================================================
// process_scan.php - Core QR Scan Processor
// John Hay Hotels Employee Meal Tracker
// Returns JSON response
// ============================================================

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'reason' => 'method_not_allowed']);
    exit;
}

// Accept JSON body OR form-post
$input = json_decode(file_get_contents('php://input'), true);
$uuid = trim($input['uuid'] ?? $_POST['uuid'] ?? '');

if (empty($uuid)) {
    echo json_encode(['status' => 'error', 'reason' => 'missing_uuid']);
    exit;
}

// Strip the "EMP-" prefix if the QR was encoded with it
$uuid = preg_replace('/^EMP-/i', '', $uuid);

$db = getDB();

// ------------------------------------------------------------------
// STEP 1: Look up employee (now also fetches shift)
// ------------------------------------------------------------------
$stmt = $db->prepare('SELECT id, name, department, shift FROM employees WHERE uuid = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$uuid]);
$employee = $stmt->fetch();

if (!$employee) {
    echo json_encode(['status' => 'error', 'reason' => 'unknown_employee',
        'message' => 'Employee not found or inactive.']);
    exit;
}

// ------------------------------------------------------------------
// STEP 2: Determine current meal window based on scan time
// ------------------------------------------------------------------
$now = new DateTime('now');
$currentTime = $now->format('H:i:s');
$today = $now->format('Y-m-d');

$stmt = $db->prepare(
    'SELECT id, meal_name FROM meal_schedules
     WHERE is_active = 1
       AND start_time <= ?
       AND end_time   >= ?
     LIMIT 1'
);
$stmt->execute([$currentTime, $currentTime]);
$schedule = $stmt->fetch();

if (!$schedule) {
    echo json_encode([
        'status' => 'error',
        'reason' => 'outside_meal_hours',
        'message' => 'No meal is being served right now. Meal hours: Breakfast 6-11 AM, Lunch 11:30 AM-5 PM, Dinner 5:30-11 PM.',
        'time' => $now->format('h:i A'),
    ]);
    exit;
}

// ------------------------------------------------------------------
// STEP 3: Check if employee's shift entitles them to this meal
// ------------------------------------------------------------------
$shiftEntitlements = [
    'Morning'   => ['Breakfast', 'Lunch'],
    'Afternoon' => ['Lunch', 'Dinner'],
    'Night'     => ['Dinner', 'Breakfast'],
    'Flexible'  => ['Breakfast', 'Lunch', 'Dinner'],
];

$shift = $employee['shift'];
$allowed = $shiftEntitlements[$shift] ?? ['Breakfast', 'Lunch', 'Dinner'];

if (!in_array($schedule['meal_name'], $allowed, true)) {
    echo json_encode([
        'status'  => 'error',
        'reason'  => 'not_entitled',
        'message' => $employee['name'] . ' (' . $shift . ' shift) is not entitled to ' . $schedule['meal_name'] . '. Entitled meals: ' . implode(' & ', $allowed) . '.',
        'employee_name' => $employee['name'],
        'meal' => $schedule['meal_name'],
    ]);
    exit;
}

// ------------------------------------------------------------------
// STEP 4: Duplicate-scan check (one meal per type per day)
// ------------------------------------------------------------------
$stmt = $db->prepare(
    'SELECT id FROM meal_logs
     WHERE employee_id      = ?
       AND meal_schedule_id = ?
       AND scan_date        = ?
     LIMIT 1'
);
$stmt->execute([$employee['id'], $schedule['id'], $today]);
$existing = $stmt->fetch();

if ($existing) {
    echo json_encode([
        'status' => 'error',
        'reason' => 'already_eaten',
        'employee_name' => $employee['name'],
        'meal' => $schedule['meal_name'],
        'message' => $employee['name'] . ' has already claimed ' . $schedule['meal_name'] . ' today.',
    ]);
    exit;
}

// ------------------------------------------------------------------
// STEP 5: Record scan
// ------------------------------------------------------------------
$stmt = $db->prepare(
    'INSERT INTO meal_logs (employee_id, meal_schedule_id, scan_date, scanned_at)
     VALUES (?, ?, CURDATE(), NOW())'
);
$stmt->execute([$employee['id'], $schedule['id']]);

echo json_encode([
    'status' => 'success',
    'employee_name' => $employee['name'],
    'department' => $employee['department'],
    'shift' => $employee['shift'],
    'meal' => $schedule['meal_name'],
    'time' => $now->format('h:i:s A'),
]);
