<?php
/**
 * Database configuration - default XAMPP/WAMP settings
 * Host: localhost | User: root | Password: (empty) | DB: election_system
 */
define('DB_HOST', '127.0.0.1'); // use 127.0.0.1 (TCP) — also works as "localhost" on XAMPP/WAMP
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'election_system');

define('APP_NAME', 'Election Result Collection & Monitoring System');
define('APP_SHORT', 'ERCMS');
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/assets/uploads/results');
define('UPLOAD_URL', 'assets/uploads/results');
define('MAX_LOCATION_DISTANCE_M', 500); // meters for location verification
define('TIMEZONE', 'Africa/Lagos');

date_default_timezone_set(TIMEZONE);

function getDB(): mysqli {
    static $conn = null;
    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            $conn->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $e) {
            die('<div style="font-family:sans-serif;padding:2rem;max-width:640px;margin:2rem auto;border:1px solid #fca5a5;background:#fef2f2;border-radius:8px;">'
                . '<h2>Database Connection Failed</h2>'
                . '<p>Please import <code>database/schema.sql</code> or run <code>install.php</code>.</p>'
                . '<p><small>' . htmlspecialchars($e->getMessage()) . '</small></p></div>');
        }
    }
    return $conn;
}
