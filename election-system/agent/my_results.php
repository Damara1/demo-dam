<?php
$pageTitle = 'My Submissions';
$activeNav = 'myresults';
require_once __DIR__ . '/../includes/functions.php';
requireAgent();

$db = getDB();
$agent = currentUser();
$agentId = (int)$agent['id'];

$stmt = $db->prepare('SELECT r.*, pu.name AS pu_name, pu.code AS pu_code
    FROM results r
    JOIN polling_units pu ON pu.id = r.polling_unit_id
    WHERE r.agent_id = ?
    ORDER BY r.submitted_at DESC');
$stmt->bind_param('i', $agentId);
$stmt->execute();
$results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$viewId = (int)($_GET['id'] ?? 0);
$votes = [];
$detail = null;
if ($viewId) {
    foreach ($results as $r) {
        if ((int)$r['id'] === $viewId) { $detail = $r; break; }
    }
    if ($detail) {
        $v = $db->prepare('SELECT rv.votes, c.full_name, p.acronym, p.color
            FROM result_votes rv
            JOIN candidates c ON c.id = rv.candidate_id
            JOIN parties p ON p.id = c.party_id
            WHERE rv.result_id = ?');
        $v->bind_param('i', $viewId);
        $v->execute();
        $votes = $v->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>My Submissions</h1>
        <p>Exact submission timestamps and verification status for your uploads.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(appUrl('agent/upload_result.php')) ?>">Upload Result</a>
</div>

<?php if ($detail): ?>
<div class="panel" style="margin-bottom:1.25rem">
    <div class="panel-header">
        <h2><?= e($detail['pu_code'] . ' — ' . $detail['pu_name']) ?></h2>
        <a class="btn btn-outline btn-sm" href="<?= e(appUrl('agent/my_results.php')) ?>">Back</a>
    </div>
    <div class="grid grid-3">
        <div><strong>Submitted At</strong><br><?= e(date('Y-m-d H:i:s', strtotime($detail['submitted_at']))) ?></div>
        <div><strong>Status</strong><br><?= statusBadge($detail['status']) ?></div>
        <div><strong>Location</strong><br>
            <?= $detail['location_verified'] ? 'Verified' : 'Not verified' ?>
            <?php if ($detail['location_distance_m'] !== null): ?>
                (<?= e(round((float)$detail['location_distance_m'])) ?>m)
            <?php endif; ?>
        </div>
        <div><strong>Accredited</strong><br><?= formatNumber($detail['accredited_voters']) ?></div>
        <div><strong>Votes Cast</strong><br><?= formatNumber($detail['total_votes_cast']) ?></div>
        <div><strong>Rejected</strong><br><?= formatNumber($detail['rejected_votes']) ?></div>
    </div>
    <?php if ($detail['result_sheet']): ?>
        <p style="margin-top:1rem"><strong>Result Sheet:</strong>
            <a href="<?= e(appUrl(UPLOAD_URL . '/' . $detail['result_sheet'])) ?>" target="_blank">View file</a>
        </p>
    <?php endif; ?>
    <h3 style="margin-top:1rem">Votes</h3>
    <table>
        <thead><tr><th>Candidate</th><th>Party</th><th>Votes</th></tr></thead>
        <tbody>
        <?php foreach ($votes as $v): ?>
            <tr>
                <td><?= e($v['full_name']) ?></td>
                <td><span class="party-dot" style="background:<?= e($v['color']) ?>"></span><?= e($v['acronym']) ?></td>
                <td><?= formatNumber($v['votes']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Polling Unit</th>
                    <th>Accredited</th>
                    <th>Cast</th>
                    <th>Rejected</th>
                    <th>GPS</th>
                    <th>Status</th>
                    <th>Submitted At</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$results): ?>
                <tr><td colspan="8" class="empty">No submissions yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($results as $r): ?>
                <tr>
                    <td><?= e($r['pu_code'] . ' — ' . $r['pu_name']) ?></td>
                    <td><?= formatNumber($r['accredited_voters']) ?></td>
                    <td><?= formatNumber($r['total_votes_cast']) ?></td>
                    <td><?= formatNumber($r['rejected_votes']) ?></td>
                    <td><?= $r['location_verified'] ? 'OK' : '—' ?></td>
                    <td><?= statusBadge($r['status']) ?></td>
                    <td><?= e(date('Y-m-d H:i:s', strtotime($r['submitted_at']))) ?></td>
                    <td><a class="btn btn-outline btn-sm" href="?id=<?= (int)$r['id'] ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
