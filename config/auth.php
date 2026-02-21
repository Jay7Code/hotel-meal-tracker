<?php
// ============================================================
// config/auth.php — Session Authentication Helper
// Provides functions to check/enforce admin login status
// John Hay Hotels Employee Meal Tracker v1.0
// ============================================================

/**
 * requireLogin() — Enforce admin authentication
 * Redirects to login.php if the user is not logged in.
 * Call this at the top of any page that requires admin access.
 */
function requireLogin(): void
{
    if (session_status() === PHP_SESSION_NONE) { // Check if a session has NOT been started yet
        session_start(); // Start the session (needed to access $_SESSION)
    }
    if (empty($_SESSION['admin_id'])) { // Check if admin_id is missing from the session (not logged in)
        header('Location: login.php'); // Redirect the browser to the login page
        exit; // Stop script execution immediately after redirect
    }
}

/**
 * isLoggedIn() — Check if an admin is currently logged in
 * Returns true if the admin session exists, false otherwise.
 * Use this for conditional display (e.g. show/hide nav links).
 * @return bool True if admin is authenticated, false otherwise
 */
function isLoggedIn(): bool
{
    if (session_status() === PHP_SESSION_NONE) { // Check if a session has NOT been started yet
        session_start(); // Start the session (needed to access $_SESSION)
    }
    return !empty($_SESSION['admin_id']); // Return true if admin_id exists in the session
}
