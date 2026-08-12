<?php
/**
 * Database configuration
 */
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'election_monitor');
define('DB_USER', 'election');
define('DB_PASS', 'election_pass');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'ElectMonitor');
define('APP_TAGLINE', 'Election Result Collection & Monitoring');
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/assets/uploads');
define('UPLOAD_URL', '/assets/uploads');
define('MAX_UPLOAD_MB', 5);
define('LOCATION_TOLERANCE_M', 500); // soft warning beyond PU radius

date_default_timezone_set('Africa/Lagos');

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
