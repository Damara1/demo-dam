<?php
/**
 * Database configuration — default XAMPP/WAMP/Laragon settings
 * Host: localhost (use 127.0.0.1 if socket connection fails on Linux)
 * User: root | Password: (empty) | DB: election_system
 */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'election_system');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'Election Result Collection & Monitoring System');
define('APP_SHORT', 'ERCMS');
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_DIR', BASE_PATH . '/assets/uploads/');
define('UPLOAD_URL', 'assets/uploads/');
define('MAX_UPLOAD_MB', 5);
define('LOCATION_TOLERANCE_METERS', 500);

date_default_timezone_set('Africa/Lagos');

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $hosts = array_unique([DB_HOST, '127.0.0.1', 'localhost']);
        $last = null;
        foreach ($hosts as $host) {
            try {
                $dsn = 'mysql:host=' . $host . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
                $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
                break;
            } catch (PDOException $e) {
                $last = $e;
            }
        }
        if ($pdo === null && $last) {
            throw $last;
        }
    }
    return $pdo;
}
