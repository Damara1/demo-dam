<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_login('admin');

$election = active_election();
$electionId = $election['id'] ?? 0;

$totalUnits = (int) db()->query('SELECT COUNT(*) FROM polling_units')->fetchColumn();
$submittedStmt = db()->prepare('SELECT COUNT(*) FROM results WHERE election_id = ?');
$submittedStmt->execute([$electionId]);
$submittedUnits = (int) $submittedStmt->fetchColumn();

$verifiedStmt = db()->prepare("SELECT COUNT(*) FROM results WHERE election_id = ? AND status IN ('verified','collated')");
$verifiedStmt->execute([$electionId]);
$verified = (int) $verifiedStmt->fetchColumn();

$pendingStmt = db()->prepare("SELECT COUNT(*) FROM results WHERE election_id = ? AND status = 'pending'");
$pendingStmt->execute([$electionId]);
$pending = (int) $pendingStmt->fetchColumn();

$sumStmt = db()->prepare('SELECT COALESCE(SUM(total_votes_cast),0) AS votes, COALESCE(SUM(accredited_voters),0) AS accredited, COALESCE(SUM(rejected_votes),0) AS rejected FROM results WHERE election_id = ? AND status != "rejected"');
$sumStmt->execute([$electionId]);
$sums = $sumStmt->fetch();

$pendingAgents = (int) db()->query("SELECT COUNT(*) FROM users WHERE role='agent' AND status='pending'")->fetchColumn();

$candStmt = db()->prepare('SELECT c.full_name, c.party_abbrev, c.color_hex, COALESCE(SUM(rv.votes),0) AS votes
    FROM candidates c
    LEFT JOIN result_votes rv ON rv.candidate_id = c.id
    LEFT JOIN results r ON r.id = rv.result_id AND r.status != "rejected"
    WHERE c.election_id = ?
    GROUP BY c.id
    ORDER BY votes DESC');
$candStmt->execute([$electionId]);
$candidates = $candStmt->fetchAll();
$maxVotes = max(array_map(fn($c) => (int)$c['votes'], $candidates) ?: [1]);

$recentStmt = db()->prepare('SELECT pu.name AS polling_unit, u.full_name AS agent, r.total_votes_cast, r.status, r.submitted_at, r.location_verified
    FROM results r
    JOIN polling_units pu ON pu.id = r.polling_unit_id
    JOIN users u ON u.id = r.agent_id
    WHERE r.election_id = ?
    ORDER BY r.submitted_at DESC LIMIT 8');
$recentStmt->execute([$electionId]);
$recent = $recentStmt->fetchAll();

$pageTitle = 'Admin Dashboard';
$navContext = 'admin';
$bodyClass = '';
$extraScripts = ['/assets/js/dashboard.js'];
require __DIR__ . '/../includes/header.php';
?>
<script>document.body.dataset.liveDashboard = '1';</script>
<div class="page-head">
    <div>
        <h1 class="page-title">Admin Dashboard</h1>
        <p class="page-sub"><?= e($election['title'] ?? 'No active election') ?> · live monitoring</p>
    </div>
    <div class="actions">
        <a class="btn btn-ghost" href="<?= e(url('/admin/map.php')) ?>">Open Map</a>
        <a class="btn btn-primary" href="<?= e(url('/admin/collation.php')) ?>">Final Collation</a>
    </div>
</div>

<div class="grid grid-4" style="margin-bottom:1rem">
    <div class="stat-card">
        <div class="stat-label">Coverage</div>
        <div class="stat-value" data-stat="coverage_pct"><?= $totalUnits ? round(($submittedUnits / $totalUnits) * 100) : 0 ?>%</div>
        <div class="stat-meta"><span data-stat="submitted_units"><?= $submittedUnits ?></span> / <span data-stat="total_units"><?= $totalUnits ?></span> units</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pending Review</div>
        <div class="stat-value" data-stat="pending_results"><?= $pending ?></div>
        <div class="stat-meta"><?= $pendingAgents ?> agents awaiting approval</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Verified Results</div>
        <div class="stat-value" data-stat="verified_results"><?= $verified ?></div>
        <div class="stat-meta">Ready for collation</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Votes Cast</div>
        <div class="stat-value" data-stat="total_votes"><?= format_number($sums['votes']) ?></div>
        <div class="stat-meta"><span data-stat="accredited_voters"><?= format_number($sums['accredited']) ?></span> accredited</div>
    </div>
</div>

<div class="split">
    <section class="panel">
        <div class="panel-head">
            <h2 class="section-title">Running Totals</h2>
            <span class="muted">Auto-refreshes</span>
        </div>
        <div class="chart-bars" id="candidateBars">
            <?php foreach ($candidates as $c):
                $pct = $maxVotes ? round(((int)$c['votes'] / $maxVotes) * 100) : 0;
            ?>
            <div class="bar-row">
                <div class="bar-meta">
                    <span class="party-chip"><span class="party-dot" style="background:<?= e($c['color_hex']) ?>"></span><?= e($c['party_abbrev']) ?> — <?= e($c['full_name']) ?></span>
                    <strong><?= format_number($c['votes']) ?></strong>
                </div>
                <div class="bar-track"><div class="bar-fill" data-width="<?= $pct ?>" style="background:<?= e($c['color_hex']) ?>"></div></div>
            </div>
            <?php endforeach; ?>
            <?php if (!$candidates): ?><div class="empty">No candidates configured.</div><?php endif; ?>
        </div>
    </section>
    <section class="panel">
        <div class="panel-head">
            <h2 class="section-title">Live Feed</h2>
            <a href="<?= e(url('/admin/results.php')) ?>">View all</a>
        </div>
        <div class="feed-list" id="liveFeed">
            <?php foreach ($recent as $item): ?>
                <div class="feed-item">
                    <strong><?= e($item['polling_unit']) ?></strong>
                    <span class="muted"><?= e($item['agent']) ?> · <?= e(date('M j, H:i', strtotime($item['submitted_at']))) ?></span>
                    <span><?= format_number($item['total_votes_cast']) ?> votes · <?= status_badge($item['status']) ?> <?= $item['location_verified'] ? '<span class="ok">GPS OK</span>' : '<span class="warn">GPS warn</span>' ?></span>
                </div>
            <?php endforeach; ?>
            <?php if (!$recent): ?><div class="empty">No submissions yet.</div><?php endif; ?>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
