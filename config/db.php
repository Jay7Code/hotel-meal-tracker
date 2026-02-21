<?php
// ============================================================
// config/db.php — Database Connection Helper (PDO)
// Provides a singleton PDO database connection
// John Hay Hotels Employee Meal Tracker v1.0
// ============================================================

date_default_timezone_set('Asia/Manila'); // Set timezone to Philippine Standard Time (UTC+8)

// --- Database connection credentials ---
define('DB_HOST', 'localhost'); // MySQL server hostname (localhost for XAMPP)
define('DB_NAME', 'hotel_meals'); // Database name for the meal tracker
define('DB_USER', 'root'); // MySQL username (change for production)
define('DB_PASS', ''); // MySQL password (empty for XAMPP default; change for production)
define('DB_CHAR', 'utf8mb4'); // Character set: utf8mb4 supports full Unicode including emojis

/**
 * getDB() — Returns a singleton PDO database connection
 * Uses static variable to reuse the same connection across multiple calls
 * @return PDO The database connection object
 */
function getDB(): PDO
{
    static $pdo = null; // Static variable persists across function calls (singleton pattern)
    if ($pdo === null) { // Only create connection if it doesn't exist yet
        // Build the DSN (Data Source Name) string for PDO
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHAR; // Connect to MySQL with specified host, db, and charset
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Throw exceptions on database errors (instead of silent failures)
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Return rows as associative arrays (column_name => value)
            PDO::ATTR_EMULATE_PREPARES => false, // Use real prepared statements (better security against SQL injection)
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options); // Create the PDO connection with credentials and options
        }
        catch (PDOException $e) { // Catch connection errors (wrong credentials, server down, etc.)
            http_response_code(500); // Return HTTP 500 Internal Server Error status
            die(json_encode(['status' => 'error', 'reason' => 'db_connection_failed'])); // Output JSON error and stop execution
        }
    }
    return $pdo; // Return the PDO connection (existing or newly created)
}
