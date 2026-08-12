<?php
// Router for PHP built-in server: serve existing files, else fall through to PHP scripts.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;
if ($path !== '/' && is_file($file)) {
    return false;
}
if ($path === '/' || $path === '') {
    require __DIR__ . '/index.php';
    return true;
}
http_response_code(404);
echo 'Not Found';
return true;
