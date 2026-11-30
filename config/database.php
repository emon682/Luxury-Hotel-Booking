<?php
/**
 * Database & application configuration.
 * Change these values if your XAMPP MySQL setup is different.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'hotel_management_system');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default: empty password
define('DB_CHARSET', 'utf8mb4');

// Folder name of the project inside htdocs (no trailing slash).
// If you put the project directly in htdocs root, set this to ''.
define('BASE_URL', '/hotel_management_system');

define('HOTEL_NAME', 'Grand Crest Hotel');
define('CURRENCY', '$');

date_default_timezone_set('Asia/Dhaka');

/**
 * Returns a shared PDO connection (prepared statements, exceptions enabled).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $ex) {
            http_response_code(500);
            die('<h3>Database connection failed</h3><p>Start MySQL in XAMPP, import '
                . '<code>database/hotel_management_system.sql</code> and check '
                . '<code>config/database.php</code>.</p>');
        }
    }
    return $pdo;
}
