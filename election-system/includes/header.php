<?php
require_once __DIR__ . '/functions.php';
$user = currentUser();
$flash = getFlash();
$pageTitle = $pageTitle ?? APP_SHORT;
$activeNav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · <?= e(APP_SHORT) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="<?= e(appUrl('assets/css/style.css')) ?>">
</head>
<body class="<?= isAdmin() ? 'role-admin' : (isAgent() ? 'role-agent' : 'role-guest') ?>">
<?php if (isLoggedIn()): ?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <span class="brand-mark">ER</span>
        <div>
            <strong><?= e(APP_SHORT) ?></strong>
            <small><?= isAdmin() ? 'Admin Console' : 'Agent Portal' ?></small>
        </div>
    </div>
    <nav class="sidebar-nav">
        <?php if (isAdmin()): ?>
            <a href="<?= e(appUrl('admin/index.php')) ?>" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
            <a href="<?= e(appUrl('admin/agents.php')) ?>" class="<?= $activeNav === 'agents' ? 'active' : '' ?>">Agents</a>
            <a href="<?= e(appUrl('admin/results.php')) ?>" class="<?= $activeNav === 'results' ? 'active' : '' ?>">Results</a>
            <a href="<?= e(appUrl('admin/map.php')) ?>" class="<?= $activeNav === 'map' ? 'active' : '' ?>">Map Monitoring</a>
            <a href="<?= e(appUrl('admin/collation.php')) ?>" class="<?= $activeNav === 'collation' ? 'active' : '' ?>">Final Collation</a>
            <a href="<?= e(appUrl('admin/candidates.php')) ?>" class="<?= $activeNav === 'candidates' ? 'active' : '' ?>">Candidates</a>
            <a href="<?= e(appUrl('admin/polling_units.php')) ?>" class="<?= $activeNav === 'units' ? 'active' : '' ?>">Polling Units</a>
        <?php else: ?>
            <a href="<?= e(appUrl('agent/index.php')) ?>" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">My Dashboard</a>
            <a href="<?= e(appUrl('agent/upload_result.php')) ?>" class="<?= $activeNav === 'upload' ? 'active' : '' ?>">Upload Result</a>
            <a href="<?= e(appUrl('agent/my_results.php')) ?>" class="<?= $activeNav === 'myresults' ? 'active' : '' ?>">My Submissions</a>
        <?php endif; ?>
    </nav>
    <div class="sidebar-user">
        <div>
            <strong><?= e($user['full_name'] ?? 'User') ?></strong>
            <small>@<?= e($user['username'] ?? '') ?></small>
        </div>
        <a class="btn btn-ghost btn-sm" href="<?= e(appUrl('logout.php')) ?>">Logout</a>
    </div>
</aside>
<?php endif; ?>
<main class="main <?= isLoggedIn() ? 'with-sidebar' : 'full' ?>">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
