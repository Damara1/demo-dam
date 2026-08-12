<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

$installed = is_file(__DIR__ . '/config/installed.lock');
$dbOk = false;
$stats = ['units' => 0, 'agents' => 0, 'results' => 0, 'verified' => 0];

if ($installed) {
    try {
        $db = getDB();
        $dbOk = true;
        $stats['units'] = (int) $db->query('SELECT COUNT(*) FROM polling_units')->fetchColumn();
        $stats['agents'] = (int) $db->query("SELECT COUNT(*) FROM agents WHERE status='approved'")->fetchColumn();
        $stats['results'] = (int) $db->query('SELECT COUNT(*) FROM results')->fetchColumn();
        $stats['verified'] = (int) $db->query("SELECT COUNT(*) FROM results WHERE status='verified'")->fetchColumn();
    } catch (Throwable $e) {
        $dbOk = false;
    }
}

page_header('Home', 'public');
?>
<section class="hero">
    <div class="hero-copy">
        <h1>Election Result Collection &amp; Monitoring</h1>
        <p>Secure polling-unit result upload, GPS location verification, live dashboards, map monitoring, and final collation — all in one system.</p>
        <div class="form-actions">
            <?php if (!$installed || !$dbOk): ?>
                <a class="btn btn-primary" href="install.php">Run Installer</a>
            <?php else: ?>
                <a class="btn btn-primary" href="agent/login.php">Agent Portal</a>
                <a class="btn btn-secondary" href="admin/login.php">Admin Dashboard</a>
            <?php endif; ?>
        </div>
        <ul class="feature-list">
            <li><strong>Result Upload</strong> — candidate votes, result-sheet photo, accredited voters, votes cast &amp; rejected ballots with exact submission time.</li>
            <li><strong>Location Verification</strong> — GPS check against registered polling-unit coordinates.</li>
            <li><strong>Real-Time Dashboard &amp; Map</strong> — live submission feed and interactive map of all units.</li>
            <li><strong>Final Collation</strong> — aggregate verified results by candidate, LGA and state.</li>
        </ul>
    </div>
    <div class="hero-panel">
        <h2 style="margin:0 0 .4rem;font-family:var(--display)">Live Snapshot</h2>
        <p style="opacity:.8;margin:0">National election monitoring overview</p>
        <div class="hero-stats">
            <div><strong><?= (int) $stats['units'] ?></strong><span>Polling Units</span></div>
            <div><strong><?= (int) $stats['agents'] ?></strong><span>Approved Agents</span></div>
            <div><strong><?= (int) $stats['results'] ?></strong><span>Results In</span></div>
            <div><strong><?= (int) $stats['verified'] ?></strong><span>Verified</span></div>
        </div>
    </div>
</section>
<?php page_footer(); ?>
