<?php
// ============================================================
// logout.php — Admin Logout Handler
// Destroys the current session and redirects to login page
// John Hay Hotels Employee Meal Tracker v1.0
// ============================================================

session_start(); // Start the session so we can access and destroy it

$_SESSION = []; // Clear all session variables (remove admin_id, admin_username, etc.)

// Delete the session cookie from the browser
if (ini_get('session.use_cookies')) { // Check if PHP is configured to use session cookies
    $p = session_get_cookie_params(); // Get the current session cookie parameters (path, domain, secure, httponly)
    setcookie( // Send an expired cookie to delete it from the browser
        session_name(), // Cookie name (usually "PHPSESSID")
        '', // Empty value
        time() - 42000, // Expiration time in the past (42000 seconds ago) to force deletion
        $p['path'], // Cookie path (usually "/")
        $p['domain'], // Cookie domain
        $p['secure'], // Secure flag (HTTPS only)
        $p['httponly'] // HttpOnly flag (prevents JavaScript access)
    );
}

session_destroy(); // Destroy the session data on the server

header('Location: login.php'); // Redirect the browser to the login page
exit; // Stop script execution after redirect
