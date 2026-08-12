<?php
/**
 * Database & app configuration
 *
 * XAMPP tip: if MySQL user/pass differ, change DB_USER / DB_PASS below.
 * Common XAMPP defaults: DB_USER = 'root', DB_PASS = ''
 */
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'election_monitor');
define('DB_USER', 'root');      // change if needed (e.g. 'election')
define('DB_PASS', '');          // change if needed (e.g. 'election_pass')
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'ElectMonitor');
define('APP_TAGLINE', 'Election Result Collection & Monitoring');
define('BASE_PATH', dirname(__DIR__));

/**
 * Optional manual base path if auto-detect fails.
 * Example for http://localhost/ElectMonitor/ → '/ElectMonitor'
 * Leave empty to auto-detect.
 */
define('BASE_URL_OVERRIDE', '');

define('MAX_UPLOAD_MB', 5);
define('LOCATION_TOLERANCE_M', 500);

date_default_timezone_set('Africa/Lagos');

/**
 * Detect app base URL when installed in a subfolder (e.g. /ElectMonitor).
 * Fixes CSS/JS/links not loading on XAMPP/WAMP/Laragon.
 */
function detect_base_url(): string
{
    if (BASE_URL_OVERRIDE !== '') {
        return rtrim(str_replace('\\', '/', BASE_URL_OVERRIDE), '/');
    }

    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = str_replace('\\', '/', dirname($script));

    // Pages under /admin, /agent, /api → project root is one level up
    if (preg_match('#/(admin|agent|api)$#', $dir)) {
        $dir = dirname($dir);
    }

    if ($dir === '/' || $dir === '\\' || $dir === '.' || $dir === '') {
        return '';
    }

    return rtrim($dir, '/');
}

if (!defined('BASE_URL')) {
    define('BASE_URL', detect_base_url());
}

define('UPLOAD_PATH', BASE_PATH . '/assets/uploads');
define('UPLOAD_URL', BASE_URL . '/assets/uploads');

function url(string $path = "/"): string
{
    $path = "/" . ltrim($path, "/");
    return BASE_URL . ($path === "//" ? "/" : $path);
}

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
