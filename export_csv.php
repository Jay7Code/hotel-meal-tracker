<?php
// ============================================================
// export_csv.php — CSV Download for Meal Reports
// Generates and downloads a CSV file of meal logs
// Supports single date, date range, and department filtering
// ============================================================

require_once __DIR__ . '/config/auth.php'; // Load authentication helper
require_once __DIR__ . '/config/db.php'; // Load database connection helper
requireLogin(); // Redirect to login if not authenticated

$db = getDB(); // Get the PDO database connection

// --- Read filter parameters from URL query string ---
$startDate = $_GET['start'] ?? $_GET['date'] ?? date('Y-m-d'); // Start date (defaults to today)
$endDate = $_GET['end'] ?? $_GET['date'] ?? date('Y-m-d'); // End date (defaults to today)
$department = $_GET['department'] ?? ''; // Optional department filter

// Validate date formats (must be YYYY-MM-DD)
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) { // Check start date format
    $startDate = date('Y-m-d'); // Reset to today if invalid
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) { // Check end date format
    $endDate = date('Y-m-d'); // Reset to today if invalid
}

// Detect if extra_rice column exists (migration may not have been run yet)
$hasExtraRice = false;
try {
    $db->query('SELECT extra_rice FROM meal_logs LIMIT 0');
    $hasExtraRice = true;
}
catch (PDOException $e) {
}
$riceCol = $hasExtraRice ? ', ml.extra_rice' : ''; // Only select extra_rice if it exists

// --- Build the SQL query dynamically based on filters ---
$sql = "SELECT e.name, e.department, e.shift, ms.meal_name, ml.scan_date, ml.scanned_at{$riceCol}
        FROM meal_logs ml
        JOIN employees e ON e.id = ml.employee_id
        JOIN meal_schedules ms ON ms.id = ml.meal_schedule_id
        WHERE ml.scan_date BETWEEN ? AND ?";
$params = [$startDate, $endDate]; // Query parameters array

// Add department filter if specified
if ($department !== '') { // Check if department filter was provided
    $sql .= ' AND e.department = ?'; // Append department condition to query
    $params[] = $department; // Add department to parameters
}

$sql .= ' ORDER BY ml.scan_date DESC, ml.scanned_at DESC'; // Sort by date then time, newest first

$stmt = $db->prepare($sql); // Prepare the SQL statement
$stmt->execute($params); // Execute with the filter parameters
$logs = $stmt->fetchAll(); // Fetch all matching records

// --- Generate and output CSV ---
$filename = 'meal_report_' . $startDate; // Start building filename
if ($startDate !== $endDate) { // If date range spans multiple days
    $filename .= '_to_' . $endDate; // Append end date to filename
}
if ($department !== '') { // If filtered by department
    $filename .= '_' . preg_replace('/[^a-zA-Z0-9]/', '', $department); // Append sanitized department name
}
$filename .= '.csv'; // Add .csv extension

// Set HTTP headers to trigger file download in the browser
header('Content-Type: text/csv; charset=UTF-8'); // Tell browser this is a CSV file
header('Content-Disposition: attachment; filename="' . $filename . '"'); // Trigger download with filename
header('Pragma: no-cache'); // Prevent caching
header('Expires: 0'); // Expire immediately

$output = fopen('php://output', 'w'); // Open output stream for writing CSV

// Write the CSV header row
$headers = ['Employee', 'Department', 'Shift', 'Meal'];
if ($hasExtraRice)
    $headers[] = 'Extra Rice'; // Only add Extra Rice column if migration has been run
$headers[] = 'Date';
$headers[] = 'Scanned At';
fputcsv($output, $headers);

// Write each log entry as a CSV row
foreach ($logs as $log) { // Loop through all meal log records
    $row = [
        $log['name'], // Employee name
        $log['department'], // Department name
        $log['shift'], // Shift type
        $log['meal_name'], // Meal type
    ];
    if ($hasExtraRice)
        $row[] = (!empty($log['extra_rice'])) ? 'Yes' : 'No'; // Extra rice
    $row[] = date('M j, Y', strtotime($log['scan_date'])); // Date
    $row[] = date('h:i:s A', strtotime($log['scanned_at'])); // Time
    fputcsv($output, $row);
}

fclose($output); // Close the output stream
exit; // Stop script execution
