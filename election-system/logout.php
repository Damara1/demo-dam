<?php
require_once __DIR__ . '/includes/functions.php';
if (isLoggedIn()) {
    logActivity($_SESSION['user_type'], (int)$_SESSION['user_id'], 'logout', 'User logged out');
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
header('Location: ' . appUrl('login.php'));
exit;
