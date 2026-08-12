<?php
require_once __DIR__ . '/includes/functions.php';
if (isAdmin()) {
    header('Location: ' . appUrl('admin/index.php'));
    exit;
}
if (isAgent()) {
    header('Location: ' . appUrl('agent/index.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Instrument+Serif&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(appUrl('assets/css/style.css')) ?>">
</head>
<body>
<div class="auth-shell">
    <section class="auth-hero">
        <div class="auth-hero-content">
            <span class="eyebrow">National Election Operations</span>
            <h1><?= e(APP_NAME) ?></h1>
            <p>Secure field result capture, GPS-verified polling unit submissions, live dashboards, map monitoring, and final collation — in one system.</p>
        </div>
    </section>
    <section class="auth-panel">
        <div class="auth-card">
            <h2>Enter the system</h2>
            <p class="sub">Administrators monitor and collate. Agents upload from the field.</p>
            <a class="btn btn-primary btn-block" href="<?= e(appUrl('login.php')) ?>">Login</a>
            <a class="btn btn-outline btn-block" style="margin-top:.75rem" href="<?= e(appUrl('register.php')) ?>">Agent Registration</a>
            <div class="demo-box">
                <strong>Demo accounts</strong><br>
                Admin: <code>admin</code> / <code>password</code><br>
                Agent: <code>agent1</code> / <code>password</code>
            </div>
            <div class="auth-links">
                First time? Run <a href="<?= e(appUrl('install.php')) ?>">install.php</a> to create the database.
            </div>
        </div>
    </section>
</div>
</body>
</html>
