<?php
$pageTitle = 'Final Collation';
$activeNav = 'collation';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = getDB();

$totals = $db->query('SELECT
    (SELECT COUNT(*) FROM polling_units) AS total_units,
    COUNT(*) AS reported,
    COALESCE(SUM(accredited_voters),0) AS accredited,
    COALESCE(SUM(total_votes_cast),0) AS cast_votes,
    COALESCE(SUM(rejected_votes),0) AS rejected,
    SUM(status IN ("verified","collated")) AS verified_count,
    SUM(status="flagged") AS flagged_count
    FROM results')->fetch_assoc();

$candidates = $db->query('SELECT c.full_name, p.acronym, p.color, COALESCE(SUM(rv.votes),0) AS votes
    FROM candidates c
    JOIN parties p ON p.id = c.party_id
    LEFT JOIN result_votes rv ON rv.candidate_id = c.id
    LEFT JOIN results r ON r.id = rv.result_id AND r.status IN ("submitted","verified","collated")
    GROUP BY c.id
    ORDER BY votes DESC')->fetch_all(MYSQLI_ASSOC);

$byState = $db->query('SELECT s.name AS state_name,
    COUNT(DISTINCT pu.id) AS units,
    COUNT(DISTINCT r.id) AS reported,
    COALESCE(SUM(r.total_votes_cast),0) AS votes
    FROM states s
    JOIN lgas l ON l.state_id = s.id
    JOIN wards w ON w.lga_id = l.id
    JOIN polling_units pu ON pu.ward_id = w.id
    LEFT JOIN results r ON r.polling_unit_id = pu.id
    GROUP BY s.id
    ORDER BY s.name')->fetch_all(MYSQLI_ASSOC);

$summary = $db->query('SELECT * FROM collation_summary ORDER BY id DESC LIMIT 1')->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'close') {
    if ($summary && $summary['status'] === 'open') {
        $adminId = (int)$_SESSION['user_id'];
        $stmt = $db->prepare('UPDATE collation_summary SET
            total_polling_units=?, reported_units=?, total_accredited=?, total_votes_cast=?, total_rejected=?,
            status="closed", closed_at=NOW(), closed_by=? WHERE id=?');
        $tu = (int)$totals['total_units'];
        $rp = (int)$totals['reported'];
        $ac = (int)$totals['accredited'];
        $cv = (int)$totals['cast_votes'];
        $rj = (int)$totals['rejected'];
        $sid = (int)$summary['id'];
        $stmt->bind_param('iiiiiii', $tu, $rp, $ac, $cv, $rj, $adminId, $sid);
        $stmt->execute();
        $db->query('UPDATE results SET status="collated" WHERE status IN ("submitted","verified")');
        logActivity('admin', $adminId, 'collation_closed', 'Final collation closed');
        flash('success', 'Final collation closed. Results locked as collated.');
        header('Location: ' . appUrl('admin/collation.php'));
        exit;
    }
}

$summary = $db->query('SELECT * FROM collation_summary ORDER BY id DESC LIMIT 1')->fetch_assoc();
$maxVotes = max(array_column($candidates, 'votes') ?: [1]);

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Final Collation</h1>
        <p>National tally from all submitted polling unit results. Status: <?= statusBadge($summary['status'] ?? 'open') ?></p>
    </div>
    <?php if (($summary['status'] ?? 'open') === 'open'): ?>
    <form method="post" onsubmit="return confirm('Close final collation? This will mark open results as collated.');">
        <button class="btn btn-accent" name="action" value="close">Close Collation</button>
    </form>
    <?php else: ?>
        <div class="alert alert-info" style="margin:0">Closed at <?= e($summary['closed_at'] ?? '') ?></div>
    <?php endif; ?>
</div>

<div class="grid grid-5" style="margin-bottom:1.25rem">
    <div class="stat-card"><div class="label">Polling Units</div><div class="value"><?= formatNumber($totals['total_units']) ?></div></div>
    <div class="stat-card"><div class="label">Reported</div><div class="value"><?= formatNumber($totals['reported']) ?></div></div>
    <div class="stat-card"><div class="label">Accredited</div><div class="value"><?= formatNumber($totals['accredited']) ?></div></div>
    <div class="stat-card"><div class="label">Votes Cast</div><div class="value"><?= formatNumber($totals['cast_votes']) ?></div></div>
    <div class="stat-card"><div class="label">Rejected</div><div class="value"><?= formatNumber($totals['rejected']) ?></div></div>
</div>

<div class="grid grid-2">
    <div class="panel">
        <h2>National Candidate Collation</h2>
        <div class="chart-bars">
            <?php foreach ($candidates as $c): ?>
                <div class="chart-row">
                    <div>
                        <span class="party-dot" style="background:<?= e($c['color']) ?>"></span>
                        <?= e($c['acronym']) ?><br><small><?= e($c['full_name']) ?></small>
                    </div>
                    <div class="chart-track">
                        <div class="chart-fill" style="width:<?= $maxVotes ? ($c['votes'] / $maxVotes * 100) : 0 ?>%;background:<?= e($c['color']) ?>"></div>
                    </div>
                    <strong><?= formatNumber($c['votes']) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="panel">
        <h2>Collation by State</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>State</th><th>Units</th><th>Reported</th><th>Votes</th></tr></thead>
                <tbody>
                <?php foreach ($byState as $s): ?>
                    <tr>
                        <td><?= e($s['state_name']) ?></td>
                        <td><?= formatNumber($s['units']) ?></td>
                        <td><?= formatNumber($s['reported']) ?></td>
                        <td><?= formatNumber($s['votes']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="hint" style="margin-top:1rem">Verified: <?= (int)$totals['verified_count'] ?> · Flagged: <?= (int)$totals['flagged_count'] ?></p>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
