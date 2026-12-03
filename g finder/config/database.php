<?php
/**
 * Database Configuration & Connection Manager
 * Grocery Finder Supermarket System
 */

// Environment overrides allow isolated tests without changing the local store.
define('DB_HOST', getenv('GF_DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('GF_DB_PORT') ?: '3306');
define('DB_USER', getenv('GF_DB_USER') ?: 'root');
define('DB_PASS', getenv('GF_DB_PASS') !== false ? getenv('GF_DB_PASS') : '');
define('DB_NAME', getenv('GF_DB_NAME') ?: 'grocery_finder');

/**
 * Returns a shared PDO database instance.
 * Catches connection errors without leaking sensitive credentials.
 * 
 * @return PDO
 */
function getDBConnection(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("Database Connection Error: " . $e->getMessage());
            if (PHP_SAPI === 'cli') {
                throw $e;
            }
            http_response_code(503);
            die("<div style='font-family:sans-serif; padding:30px; text-align:center; background:#fee2e2; color:#991b1b; border-radius:12px; margin:50px auto; max-width:600px;'>
                <h2>Database Connection Error</h2>
                <p>Could not connect to the database <strong>grocery_finder</strong>.</p>
                <p><small>Please make sure MySQL is running in XAMPP and the database is imported via <code>database/grocery_finder.sql</code>.</small></p>
            </div>");
        }
    }

    return $pdo;
}
