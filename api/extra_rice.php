<?php
// ============================================================
// api/extra_rice.php — Toggle Extra Rice on a Meal Log Entry
// Accepts POST with log_id to mark extra rice as claimed
// Returns JSON success/error response
// John Hay Hotels Employee Meal Tracker v1.0
// ============================================================

header('Content-Type: application/json'); // Tell the browser this returns JSON
header('X-Content-Type-Options: nosniff'); // Security: prevent MIME type sniffing

require_once __DIR__ . '/../config/db.php'; // Load database connection helper

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { // Check if the request method is POST
    http_response_code(405); // Return 405 Method Not Allowed status
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']); // Error response
    exit; // Stop script execution
}

// Read the log_id from the request body (JSON or form POST)
$input = json_decode(file_get_contents('php://input'), true); // Try to parse JSON request body
$logId = (int)($input['log_id'] ?? $_POST['log_id'] ?? 0); // Extract log_id (cast to integer)

// Validate that a log_id was provided
if ($logId <= 0) { // Check if log_id is a valid positive integer
    echo json_encode(['status' => 'error', 'message' => 'Missing or invalid log_id']); // Error response
    exit; // Stop script
}

$db = getDB(); // Get the PDO database connection

// Verify the meal log entry exists and belongs to today
$stmt = $db->prepare( // Prepare verification query
    'SELECT id, extra_rice FROM meal_logs         -- Check if log exists
     WHERE id = ? AND scan_date = CURDATE()       -- Must be from today (can only add rice same day)
     LIMIT 1' // Only need one result
);
$stmt->execute([$logId]); // Execute with the provided log_id
$log = $stmt->fetch(); // Fetch the result

// If the log entry doesn't exist or isn't from today
if (!$log) { // Check if log was found
    echo json_encode(['status' => 'error', 'message' => 'Meal log not found or not from today']); // Error response
    exit; // Stop script
}

// Toggle extra rice: if already claimed, remove it; if not, add it
$newValue = $log['extra_rice'] ? 0 : 1; // Toggle: 0 → 1, 1 → 0
$stmt = $db->prepare( // Prepare update query
    'UPDATE meal_logs SET extra_rice = ?           -- Set extra_rice to new value
     WHERE id = ?' // For this specific log entry
);
$stmt->execute([$newValue, $logId]); // Execute with new value and log_id

// Return success response with the new state
echo json_encode([
    'status' => 'success', // Success status
    'extra_rice' => $newValue, // New extra_rice value (0 or 1)
    'message' => $newValue ? 'Extra rice added!' : 'Extra rice removed', // Human-readable message
]);
