<?php
// ============================================================
// process_scan.php — Core QR Scan Processor
// Handles employee meal QR code scans from the canteen scanner
// Returns JSON response with scan result (success/error)
// John Hay Hotels Employee Meal Tracker v1.0
// ============================================================

header('Content-Type: application/json'); // Tell the browser this returns JSON data
header('X-Content-Type-Options: nosniff'); // Security: prevent MIME type sniffing attacks

require_once __DIR__ . '/config/db.php'; // Load database connection helper

// Only accept POST requests (QR scans are sent via POST)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { // Check if request method is POST
    http_response_code(405); // Return 405 Method Not Allowed status
    echo json_encode(['status' => 'error', 'reason' => 'method_not_allowed']); // Error response
    exit; // Stop script execution
}

// Accept JSON body OR form-post data
$input = json_decode(file_get_contents('php://input'), true); // Try to parse JSON request body
$uuid = trim($input['uuid'] ?? $_POST['uuid'] ?? ''); // Extract UUID from JSON or form POST

// Validate that a UUID was provided
if (empty($uuid)) { // Check if UUID is empty
    echo json_encode(['status' => 'error', 'reason' => 'missing_uuid']); // Error: no UUID
    exit; // Stop script
}

// Strip the "EMP-" prefix if the QR was encoded with it
$uuid = preg_replace('/^EMP-/i', '', $uuid); // Remove "EMP-" prefix (case-insensitive)

$db = getDB(); // Get the PDO database connection

// ------------------------------------------------------------------
// STEP 1: Look up employee by UUID
// ------------------------------------------------------------------
// Detect if photo_path column exists (migration may not have been run yet)
$hasPhoto = false;
try {
    $db->query('SELECT photo_path FROM employees LIMIT 0');
    $hasPhoto = true;
}
catch (PDOException $e) {
}
$photoCol = $hasPhoto ? ', photo_path' : ''; // Only select photo_path if column exists

$stmt = $db->prepare( // Prepare employee lookup query
    "SELECT id, name, department, shift{$photoCol}
     FROM employees
     WHERE uuid = ? AND is_active = 1
     LIMIT 1"
);
$stmt->execute([$uuid]); // Execute query with the scanned UUID
$employee = $stmt->fetch(); // Fetch the employee record

// If no matching active employee found
if (!$employee) { // Check if employee was found
    echo json_encode(['status' => 'error', 'reason' => 'unknown_employee',
        'message' => 'Employee not found or inactive.']); // Error response
    exit; // Stop script
}

// ------------------------------------------------------------------
// STEP 2: Determine current meal window based on scan time
// ------------------------------------------------------------------
$now = new DateTime('now'); // Get current date/time object
$currentTime = $now->format('H:i:s'); // Format as 24-hour time string (e.g. 14:30:00)
$today = $now->format('Y-m-d'); // Format as date string (e.g. 2026-02-21)

$stmt = $db->prepare( // Prepare meal schedule lookup
    'SELECT id, meal_name FROM meal_schedules    -- Get meal schedule ID and name
     WHERE is_active = 1                         -- Only check active schedules
       AND start_time <= ?                       -- Current time is after start
       AND end_time   >= ?                       -- Current time is before end
     LIMIT 1' // At most one active meal period
);
$stmt->execute([$currentTime, $currentTime]); // Execute with current time for both comparisons
$schedule = $stmt->fetch(); // Fetch the matching meal schedule

// If no meal is currently being served
if (!$schedule) { // Check if a meal period is active
    echo json_encode([
        'status' => 'error', // Error status
        'reason' => 'outside_meal_hours', // Reason code for the scanner UI
        'message' => 'No meal is being served right now. Meal hours: Breakfast 6-11 AM, Lunch 11 AM-5 PM, Dinner 5-10 PM.', // Human-readable message
        'time' => $now->format('h:i A'), // Current time for display
    ]);
    exit; // Stop script
}

// ------------------------------------------------------------------
// STEP 3: Check if employee's shift entitles them to this meal
// ------------------------------------------------------------------
$shiftEntitlements = [ // Define which meals each shift gets
    'Morning' => ['Breakfast', 'Lunch'], // Morning shift: Breakfast + Lunch
    'Afternoon' => ['Lunch', 'Dinner'], // Afternoon shift: Lunch + Dinner
    'Night' => ['Dinner', 'Breakfast'], // Night shift: Dinner + Breakfast
    'Flexible' => ['Breakfast', 'Lunch', 'Dinner'], // Flexible shift: all meals
];

$shift = $employee['shift']; // Get the employee's shift type
$allowed = $shiftEntitlements[$shift] ?? ['Breakfast', 'Lunch', 'Dinner']; // Get allowed meals (fallback: all)

// If employee's shift doesn't include this meal
if (!in_array($schedule['meal_name'], $allowed, true)) { // Check if meal is in allowed list
    echo json_encode([
        'status' => 'error', // Error status
        'reason' => 'not_entitled', // Reason code
        'message' => $employee['name'] . ' (' . $shift . ' shift) is not entitled to ' . $schedule['meal_name'] . '. Entitled meals: ' . implode(' & ', $allowed) . '.', // Detailed message
        'employee_name' => $employee['name'], // Employee name for display
        'meal' => $schedule['meal_name'], // Meal that was attempted
    ]);
    exit; // Stop script
}

// ------------------------------------------------------------------
// STEP 4: Duplicate-scan check (one meal per type per day)
// ------------------------------------------------------------------
$stmt = $db->prepare( // Prepare duplicate check query
    'SELECT id FROM meal_logs                    -- Check if log exists
     WHERE employee_id      = ?                  -- For this employee
       AND meal_schedule_id = ?                  -- For this meal type
       AND scan_date        = ?                  -- On todays date
     LIMIT 1' // Only need to know if one exists
);
$stmt->execute([$employee['id'], $schedule['id'], $today]); // Execute with employee, meal, and date
$existing = $stmt->fetch(); // Fetch existing record (or null)

// If employee already claimed this meal today
if ($existing) { // Check if duplicate exists
    echo json_encode([
        'status' => 'error', // Error status
        'reason' => 'already_eaten', // Reason code
        'employee_name' => $employee['name'], // Employee name for display
        'meal' => $schedule['meal_name'], // Meal type
        'message' => $employee['name'] . ' has already claimed ' . $schedule['meal_name'] . ' today.', // Message
    ]);
    exit; // Stop script
}

// ------------------------------------------------------------------
// STEP 5: Record the scan — all checks passed!
// ------------------------------------------------------------------
$stmt = $db->prepare( // Prepare insert query for new meal log
    'INSERT INTO meal_logs (employee_id, meal_schedule_id, scan_date, scanned_at)  -- Insert new log entry
     VALUES (?, ?, CURDATE(), NOW())' // Use MySQL's CURDATE() and NOW() for accuracy
);
$stmt->execute([$employee['id'], $schedule['id']]); // Execute with employee and schedule IDs
$logId = $db->lastInsertId(); // Get the auto-generated meal_log ID for extra rice toggling

// Return success response with all details for the scanner overlay
echo json_encode([
    'status' => 'success', // Success status
    'log_id' => (int)$logId, // Meal log ID (used for extra rice toggle)
    'employee_id' => (int)$employee['id'], // Employee ID for profile card display
    'employee_name' => $employee['name'], // Employee name for display
    'department' => $employee['department'], // Department for display
    'shift' => $employee['shift'], // Shift type for display
    'meal' => $schedule['meal_name'], // Meal name for display
    'time' => $now->format('h:i:s A'), // Formatted scan time
    'photo' => $employee['photo_path'] ?? null, // Employee photo path (null if column doesn't exist)
]);
