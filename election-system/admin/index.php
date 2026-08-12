<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_admin();

$db = getDB();
$election = current_election($db);
$electionId = (int) ($election['id'] ?? 0);

$totalUnits = (int) $db->query('SELECT COUNT(*) FROM polling_units')->fetchColumn();
$st = $db->prepare('SELECT COUNT(*) FROM results WHERE election_id = ?');
$st->execute([$electionId]);
$reported = (int) $st->fetchColumn();

$st = $db->prepare("SELECT COUNT(*) FROM results WHERE election_id = ? AND status = 'verified'");
$st->execute([$electionId]);
$verified = (int) $st->fetchColumn();

$st = $db->prepare("SELECT COUNT(*) FROM results WHERE election_id = ? AND location_verified = 1");
$st->execute([$electionId]);
$locOk = (int) $st->fetchColumn();

$pendingAgents = (int) $db->query("SELECT COUNT(*) FROM agents WHERE status='pending'")->fetchColumn();

$pct = $totalUnits > 0 ? round(($reported / $totalUnits) * 100, 1) : 0;

$recent = $db->prepare("SELECT r.*, pu.name AS pu_name, pu.code, a.full_name AS agent_name
    FROM results r
    JOIN polling_units pu ON pu.id = r.polling_unit_id
    JOIN agents a ON a.id = r.agent_id
    WHERE r.election_id = ?
    ORDER BY r.submitted_at DESC LIMIT 8");
$recent->execute([$electionId]);
$recentRows = $recent->fetchAll();

$totals = $db->prepare("SELECT c.full_name, p.acronym, p.color, COALESCE(SUM(rc.votes),0) AS votes
    FROM candidates c
    JOIN parties p ON p.id = c.party_id
    LEFT JOIN result_candidates rc ON rc.candidate_id = c.id
    LEFT JOIN results r ON r.id = rc.result_id AND r.election_id = ? AND r.status IN ('submitted','verified')
    WHERE c.election_id = ?
    GROUP BY c.id
    ORDER BY votes DESC");
$totals->execute([$electionId, $electionId]);
$candidateTotals = $totals->fetchAll();
$maxVotes = max(1, (int) ($candidateTotals[0]['votes'] ?? 1));

page_header('Admin Dashboard', 'admin', 'dashboard');
?>
<div class="page-title">
    <div>
        <h1><span class="live-dot"></span>Real-Time Dashboard</h1>
        <p><?= e($election['title'] ?? 'No active election') ?> · Auto-refreshes every 20s</p>
    </div>
    <a class="btn btn-secondary" href="map.php">Open Map Monitor</a>
</div>

<div class="grid grid-4" style="margin-bottom:1rem">
    <div class="card stat-card"><strong id="stat-reported"><?= $reported ?></strong><span>Results Submitted / <?= $totalUnits ?> PUs</span>
        <div class="progress-bar"><span style="width:<?= $pct ?>%"></span></div>
    </div>
    <div class="card stat-card"><strong id="stat-verified"><?= $verified ?></strong><span>Verified Results</span></div>
    <div class="card stat-card"><strong id="stat-location"><?= $locOk ?></strong><span>Location Verified</span></div>
    <div class="card stat-card"><strong><?= $pendingAgents ?></strong><span>Pending Agents</span></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>Live Candidate Totals</h2>
        <div class="bar-chart" id="candidate-bars">
            <?php foreach ($candidateTotals as $c):
                $w = round(((int) $c['votes'] / $maxVotes) * 100, 1); ?>
                <div class="bar-item">
                    <label>
                        <span><span class="party-dot" style="background:<?= e($c['color']) ?>"></span><?= e($c['full_name']) ?> (<?= e($c['acronym']) ?>)</span>
                        <span><?= number_format((int) $c['votes']) ?></span>
                    </label>
                    <div class="bar-track"><div class="bar-fill" style="width:<?= $w ?>%;background:<?= e($c['color']) ?>"></div></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="card">
        <h2>Latest Submissions</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Time</th><th>Polling Unit</th><th>Agent</th><th>Status</th></tr></thead>
                <tbody id="recent-body">
                <?php foreach ($recentRows as $r): ?>
                    <tr>
                        <td class="mono"><?= e(format_datetime($r['submitted_at'])) ?></td>
                        <td><?= e($r['code']) ?><br><small class="muted"><?= e($r['pu_name']) ?></small></td>
                        <td><?= e($r['agent_name']) ?></td>
                        <td><?= status_badge($r['status']) ?> <?= $r['location_verified'] ? status_badge('verified') : '<span class="badge badge-warn">GPS?</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$recentRows): ?><tr><td colspan="4" class="muted">No results yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php page_footer(['assets/js/dashboard.js']); ?>
