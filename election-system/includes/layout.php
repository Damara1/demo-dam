<?php
/**
 * Page layout helpers
 */
function page_header(string $title, string $role = 'public', string $active = ''): void
{
    $app = APP_SHORT;
    $home = $role === 'admin' ? '../admin/index.php' : ($role === 'agent' ? '../agent/dashboard.php' : '../index.php');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> · <?= e(APP_SHORT) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Libre+Franklin:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
</head>
<body class="role-<?= e($role) ?>">
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="<?= e($home) ?>">
            <span class="brand-mark">E</span>
            <span class="brand-text">
                <strong><?= e($app) ?></strong>
                <small>Election Result Collection &amp; Monitoring</small>
            </span>
        </a>
        <button class="nav-toggle" type="button" aria-label="Menu" onclick="document.body.classList.toggle('nav-open')">☰</button>
        <nav class="main-nav">
            <?php if ($role === 'admin'): ?>
                <a class="<?= $active === 'dashboard' ? 'active' : '' ?>" href="../admin/index.php">Dashboard</a>
                <a class="<?= $active === 'agents' ? 'active' : '' ?>" href="../admin/agents.php">Agents</a>
                <a class="<?= $active === 'results' ? 'active' : '' ?>" href="../admin/results.php">Results</a>
                <a class="<?= $active === 'map' ? 'active' : '' ?>" href="../admin/map.php">Map</a>
                <a class="<?= $active === 'collation' ? 'active' : '' ?>" href="../admin/collation.php">Collation</a>
                <a class="<?= $active === 'polling' ? 'active' : '' ?>" href="../admin/polling_units.php">Polling Units</a>
                <a class="<?= $active === 'candidates' ? 'active' : '' ?>" href="../admin/candidates.php">Candidates</a>
                <a href="../admin/logout.php">Logout</a>
            <?php elseif ($role === 'agent'): ?>
                <a class="<?= $active === 'dashboard' ? 'active' : '' ?>" href="../agent/dashboard.php">My Dashboard</a>
                <a class="<?= $active === 'upload' ? 'active' : '' ?>" href="../agent/upload_result.php">Upload Result</a>
                <a class="<?= $active === 'location' ? 'active' : '' ?>" href="../agent/location.php">Location</a>
                <a href="../agent/logout.php">Logout</a>
            <?php else: ?>
                <a href="admin/login.php">Admin Login</a>
                <a href="agent/login.php">Agent Login</a>
                <a class="btn btn-sm btn-primary" href="agent/register.php">Register as Agent</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="page">
    <div class="container">
        <?php
        $flash = get_flash();
        if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif;
}

function page_footer(array $scripts = []): void
{
    ?>
    </div>
</main>
<footer class="site-footer">
    <div class="container">
        <p>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Secure election result collection.</p>
    </div>
</footer>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= asset_url('assets/js/app.js') ?>"></script>
<?php foreach ($scripts as $src): ?>
<script src="<?= asset_url($src) ?>"></script>
<?php endforeach; ?>
</body>
</html>
    <?php
}

function asset_url(string $path): string
{
    // Resolve relative to current script depth (admin/ or agent/ or root)
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    if (str_contains($script, '/admin/') || str_contains($script, '/agent/') || str_contains($script, '/api/')) {
        return '../' . ltrim($path, '/');
    }
    return $path;
}
