<?php
require_once __DIR__ . '/includes/auth.php';
$user = current_user();
if ($user) {
    redirect($user['role'] === 'admin' ? '/admin/index.php' : '/agent/index.php');
}

$election = active_election();
$stats = [
    'units' => (int) db()->query('SELECT COUNT(*) FROM polling_units')->fetchColumn(),
    'agents' => (int) db()->query("SELECT COUNT(*) FROM users WHERE role='agent' AND status='active'")->fetchColumn(),
    'submitted' => (int) db()->query('SELECT COUNT(*) FROM results')->fetchColumn(),
];

$pageTitle = 'Home';
$navContext = 'public';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-copy">
        <span class="hero-kicker">National Result Intake</span>
        <h1><?= e(APP_NAME) ?></h1>
        <p class="lead">Collect polling-unit results, verify agent locations, and watch collation unfold in real time.</p>
        <div class="actions">
            <a class="btn btn-primary" href="<?= e(url('/login.php')) ?>">Agent / Admin Login</a>
            <a class="btn btn-ghost" href="<?= e(url('/register.php')) ?>">Register as Field Agent</a>
        </div>
    </div>
    <aside class="hero-panel">
        <h2><?= e($election['title'] ?? 'Election Monitor') ?></h2>
        <p><?= e($election['description'] ?? 'Secure field reporting for accredited polling agents.') ?></p>
        <div class="hero-stats">
            <div class="hero-stat"><span>Polling Units</span><strong><?= format_number($stats['units']) ?></strong></div>
            <div class="hero-stat"><span>Active Agents</span><strong><?= format_number($stats['agents']) ?></strong></div>
            <div class="hero-stat"><span>Results Filed</span><strong><?= format_number($stats['submitted']) ?></strong></div>
        </div>
    </aside>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
