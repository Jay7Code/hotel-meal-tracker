<?php
// ============================================================
// api/recent_scans.php — JSON API for recent scans today
// Returns the last 10 meal scans for the current date
// Used by the scanner page and dashboard for live feed
// John Hay Hotels Employee Meal Tracker v1.0
// ============================================================

header('Content-Type: application/json'); // Tell the browser this returns JSON
header('X-Content-Type-Options: nosniff'); // Security: prevent MIME sniffing

require_once __DIR__ . '/../config/db.php'; // Load database connection helper

$db = getDB(); // Get the PDO database connection
$today = date('Y-m-d'); // Get today's date in YYYY-MM-DD format

// Detect which optional columns exist (migration may not have been run yet)
$hasPhoto = false;
try {
    $db->query('SELECT photo_path FROM employees LIMIT 0');
    $hasPhoto = true;
}
catch (PDOException $e) {
}
$hasRice = false;
try {
    $db->query('SELECT extra_rice FROM meal_logs LIMIT 0');
    $hasRice = true;
}
catch (PDOException $e) {
}

$photoCol = $hasPhoto ? 'e.photo_path,' : ''; // Only select photo_path if it exists
$riceCol = $hasRice ? 'ml.extra_rice,' : ''; // Only select extra_rice if it exists

// Query the last 10 scans for today, joining employee and meal schedule details
$stmt = $db->prepare(
    "SELECT e.name, e.department, e.shift, {$photoCol} {$riceCol} ms.meal_name, ml.scanned_at
     FROM meal_logs ml
     JOIN employees e ON e.id = ml.employee_id
     JOIN meal_schedules ms ON ms.id = ml.meal_schedule_id
     WHERE ml.scan_date = ?
     ORDER BY ml.scanned_at DESC
     LIMIT 10"
);
$stmt->execute([$today]); // Execute the query with today's date
$scans = $stmt->fetchAll(); // Fetch all results as an array

// Format each scan for the JSON response
$result = []; // Initialize empty result array
foreach ($scans as $scan) { // Loop through each scan record
    $result[] = [ // Add formatted scan to result
        'name' => $scan['name'], // Employee name
        'department' => $scan['department'], // Employee department
        'shift' => $scan['shift'], // Employee shift type
        'photo' => $scan['photo_path'] ?? null, // Employee photo (null if column missing)
        'meal' => $scan['meal_name'], // Which meal was claimed
        'time' => date('h:i A', strtotime($scan['scanned_at'])), // Formatted time
        'extra_rice' => (int)($scan['extra_rice'] ?? 0), // Extra rice status (0 if column missing)
    ];
}

echo json_encode(['scans' => $result]); // Output the JSON response
