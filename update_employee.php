<?php
// ============================================================
// update_employee.php — Employee Edit & Deactivation API
// Handles POST requests to update or deactivate employees
// Returns JSON responses for AJAX calls from the HR Portal
// ============================================================

header('Content-Type: application/json'); // Tell the browser this returns JSON
header('X-Content-Type-Options: nosniff'); // Security: prevent MIME type sniffing

require_once __DIR__ . '/config/auth.php'; // Load authentication helper
require_once __DIR__ . '/config/db.php'; // Load database connection helper
requireLogin(); // Redirect to login if not authenticated

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { // Check if the request method is POST
    http_response_code(405); // Return 405 Method Not Allowed
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']); // Error message
    exit; // Stop script execution
}

$db = getDB(); // Get the PDO database connection

// Read the action type and employee ID from the POST data
$action = $_POST['action'] ?? ''; // Action: 'update' or 'deactivate'
$id = (int)($_POST['id'] ?? 0); // Employee ID (cast to integer for safety)

// Validate that an employee ID was provided
if ($id <= 0) { // Check if ID is valid (must be positive)
    echo json_encode(['status' => 'error', 'message' => 'Invalid employee ID']); // Error response
    exit; // Stop script
}

// ---------------------------------------------------------------
// ACTION: DEACTIVATE — Sets is_active to 0 (soft delete)
// ---------------------------------------------------------------
if ($action === 'deactivate') { // Check if deactivating an employee
    $stmt = $db->prepare('UPDATE employees SET is_active = 0 WHERE id = ?'); // Prepare deactivation query
    $stmt->execute([$id]); // Execute with the employee ID
    echo json_encode(['status' => 'success', 'message' => 'Employee deactivated successfully']); // Success response
    exit; // Stop script
}

// ---------------------------------------------------------------
// ACTION: UPDATE — Updates employee name, department, and shift
// ---------------------------------------------------------------
if ($action === 'update') { // Check if updating employee details
    $name = trim($_POST['name'] ?? ''); // Get and trim name from POST data
    $department = trim($_POST['department'] ?? ''); // Get and trim department from POST data
    $shift = trim($_POST['shift'] ?? ''); // Get and trim shift from POST data
    $validShifts = ['Morning', 'Afternoon', 'Night', 'Flexible']; // Allowed shift values

    // Validate that all required fields are filled and shift is valid
    if ($name === '' || $department === '' || !in_array($shift, $validShifts, true)) { // Check fields
        echo json_encode(['status' => 'error', 'message' => 'Please fill in all fields correctly']); // Validation error
        exit; // Stop script
    }

    // Update the employee record in the database
    $stmt = $db->prepare('UPDATE employees SET name = ?, department = ?, shift = ? WHERE id = ?'); // Prepare update query
    $stmt->execute([$name, $department, $shift, $id]); // Execute with new values and employee ID
    echo json_encode(['status' => 'success', 'message' => 'Employee updated successfully']); // Success response
    exit; // Stop script
}

// If action is not recognized, return an error
echo json_encode(['status' => 'error', 'message' => 'Invalid action']); // Unknown action error
