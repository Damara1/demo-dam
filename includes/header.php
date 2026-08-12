<?php
require_once __DIR__ . '/auth.php';
$user = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$bodyClass = $bodyClass ?? '';
$navContext = $navContext ?? ($user['role'] ?? 'public');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="<?= e($bodyClass) ?>">
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= $user ? ($user['role'] === 'admin' ? '/admin/index.php' : '/agent/index.php') : '/index.php' ?>">
            <span class="brand-mark" aria-hidden="true"></span>
            <span class="brand-text">
                <strong><?= e(APP_NAME) ?></strong>
                <small>Result Monitoring</small>
            </span>
        </a>
        <button class="nav-toggle" type="button" aria-label="Toggle menu" data-nav-toggle>
            <span></span><span></span>
        </button>
        <nav class="site-nav" data-nav>
            <?php if ($navContext === 'admin'): ?>
                <a href="/admin/index.php">Dashboard</a>
                <a href="/admin/agents.php">Agents</a>
                <a href="/admin/results.php">Results</a>
                <a href="/admin/map.php">Map</a>
                <a href="/admin/collation.php">Collation</a>
                <a href="/admin/polling_units.php">Polling Units</a>
            <?php elseif ($navContext === 'agent'): ?>
                <a href="/agent/index.php">My Unit</a>
                <a href="/agent/upload_result.php">Upload Result</a>
                <a href="/agent/my_results.php">My Submissions</a>
            <?php else: ?>
                <a href="/index.php">Home</a>
                <a href="/login.php">Login</a>
                <a href="/register.php">Register as Agent</a>
            <?php endif; ?>
            <?php if ($user): ?>
                <span class="nav-user"><?= e($user['full_name']) ?></span>
                <a class="btn btn-ghost btn-sm" href="/logout.php">Logout</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="site-main">
    <div class="container">
        <?php foreach (get_flashes() as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
