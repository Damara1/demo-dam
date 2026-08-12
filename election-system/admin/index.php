<?php
$pageTitle = 'Admin Dashboard';
$activeNav = 'dashboard';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();
$totalUnits = (int)$db->query('SELECT COUNT(*) c FROM polling_units')->fetch_assoc()['c'];
$reported = (int)$db->query('SELECT COUNT(*) c FROM results')->fetch_assoc()['c'];
$pendingAgents = (int)$db->query("SELECT COUNT(*) c FROM agents WHERE status='pending'")->fetch_assoc()['c'];
$flagged = (int)$db->query("SELECT COUNT(*) c FROM results WHERE status='flagged'")->fetch_assoc()['c'];

$extraScripts = ['assets/js/dashboard.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Real-Time Dashboard</h1>
        <p><span class="live-dot"></span>Live updates · last refresh <span id="live-time">—</span></p>
    </div>
    <div>
        <a class="btn btn-outline" href="<?= e(appUrl('admin/map.php')) ?>">Open Map</a>
        <a class="btn btn-accent" href="<?= e(appUrl('admin/collation.php')) ?>">Final Collation</a>
    </div>
</div>

<div class="grid grid-4" style="margin-bottom:1.25rem">
    <div class="stat-card">
        <div class="label">Reported Units</div>
        <div class="value" id="stat-reported"><?= $reported ?></div>
        <div class="hint">of <?= formatNumber($totalUnits) ?> polling units</div>
    </div>
    <div class="stat-card">
        <div class="label">Accredited Voters</div>
        <div class="value" id="stat-accredited">0</div>
        <div class="hint">from submitted results</div>
    </div>
    <div class="stat-card">
        <div class="label">Votes Cast</div>
        <div class="value" id="stat-cast">0</div>
        <div class="hint">including valid + rejected</div>
    </div>
    <div class="stat-card">
        <div class="label">Rejected / Invalid</div>
        <div class="value" id="stat-rejected">0</div>
        <div class="hint">Pending agents: <?= $pendingAgents ?> · Flagged: <?= $flagged ?></div>
    </div>
</div>

<div class="panel" style="margin-bottom:1.25rem">
    <div class="panel-header">
        <h2>Reporting Coverage</h2>
        <strong id="stat-coverage">0%</strong>
    </div>
    <div class="progress-bar"><span id="coverage-bar" style="width:0%"></span></div>
</div>

<div class="grid grid-2">
    <div class="panel">
        <h2>Candidate Totals</h2>
        <div class="chart-bars" id="candidate-chart">
            <div class="empty">Loading…</div>
        </div>
    </div>
    <div class="panel">
        <h2>Live Submission Feed</h2>
        <div id="live-feed"><div class="empty">Loading…</div></div>
    </div>
</div>

<script>
document.body.dataset.statsUrl = <?= json_encode(appUrl('admin/api/stats.php')) ?>;
document.body.dataset.feedUrl = <?= json_encode(appUrl('admin/api/results_feed.php')) ?>;
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
