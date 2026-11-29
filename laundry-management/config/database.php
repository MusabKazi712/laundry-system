<?php
/**
 * Database Configuration & Connection Handler
 * Laundry Management System
 * 
 * Provides a centralized, reusable PDO connection with prepared statements.
 */

// Define database credentials if not already defined
if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', 'laundry_management');
}
if (!defined('DB_USER')) {
    define('DB_USER', 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', '');
}
if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}

/**
 * Returns a shared PDO database connection instance.
 * Implements a singleton-like static pattern to avoid redundant open connections.
 * 
 * @return PDO
 */
function getDBConnection(): PDO {
    static $pdoInstance = null;

    if ($pdoInstance === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on errors
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Return associative arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                  // Use real prepared statements
        ];

        try {
            $pdoInstance = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log full technical error securely on the server
            error_log("Database Connection Error: " . $e->getMessage());

            // Display a user-friendly error without exposing sensitive credentials
            die(
                '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 25px; border: 1px solid #f87171; border-radius: 8px; background: #fef2f2; color: #991b1b;">' .
                '<h2 style="margin-top: 0; color: #b91c1c;">Database Connection Failed</h2>' .
                '<p>Unable to connect to the database. Please verify that:</p>' .
                '<ul>' .
                '<li>The MySQL server is running in the XAMPP Control Panel.</li>' .
                '<li>The database <strong>' . htmlspecialchars(DB_NAME) . '</strong> has been imported using <code>database/laundry.sql</code>.</li>' .
                '<li>Credentials in <code>config/database.php</code> match your local environment.</li>' .
                '</ul>' .
                '</div>'
            );
        }
    }

    return $pdoInstance;
}
