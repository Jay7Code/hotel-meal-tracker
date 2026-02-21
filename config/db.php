<?php
// ============================================================
// Database Connection (PDO)
// ============================================================
date_default_timezone_set('Asia/Manila'); // Philippine Standard Time (UTC+8)

define('DB_HOST', 'localhost');
define('DB_NAME', 'hotel_meals');
define('DB_USER', 'root'); // Change to your MySQL username
define('DB_PASS', ''); // Change to your MySQL password
define('DB_CHAR', 'utf8mb4');

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHAR;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        }
        catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['status' => 'error', 'reason' => 'db_connection_failed']));
        }
    }
    return $pdo;
}
