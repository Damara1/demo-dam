<?php
$pageTitle = 'Results';
$activeNav = 'results';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['result_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $adminId = (int)$_SESSION['user_id'];
    if ($id && in_array($action, ['verify', 'flag', 'collate'], true)) {
        $status = $action === 'verify' ? 'verified' : ($action === 'flag' ? 'flagged' : 'collated');
        $stmt = $db->prepare('UPDATE results SET status=?, verified_at=NOW(), verified_by=? WHERE id=?');
        $stmt->bind_param('sii', $status, $adminId, $id);
        $stmt->execute();
        logActivity('admin', $adminId, 'result_' . $action, "Result #$id -> $status");
        flash('success', "Result marked as $status.");
        header('Location: ' . appUrl('admin/results.php'));
        exit;
    }
}

$results = $db->query('SELECT r.*, pu.name AS pu_name, pu.code AS pu_code, a.full_name AS agent_name,
    s.name AS state_name, l.name AS lga_name
    FROM results r
    JOIN polling_units pu ON pu.id = r.polling_unit_id
    JOIN agents a ON a.id = r.agent_id
    JOIN wards w ON w.id = pu.ward_id
    JOIN lgas l ON l.id = w.lga_id
    JOIN states s ON s.id = l.state_id
    ORDER BY r.submitted_at DESC')->fetch_all(MYSQLI_ASSOC);

$viewId = (int)($_GET['id'] ?? 0);
$detail = null;
$votes = [];
if ($viewId) {
    foreach ($results as $r) {
        if ((int)$r['id'] === $viewId) { $detail = $r; break; }
    }
    if ($detail) {
        $stmt = $db->prepare('SELECT rv.votes, c.full_name, p.acronym, p.color
            FROM result_votes rv
            JOIN candidates c ON c.id = rv.candidate_id
            JOIN parties p ON p.id = c.party_id
            WHERE rv.result_id = ? ORDER BY rv.votes DESC');
        $stmt->bind_param('i', $viewId);
        $stmt->execute();
        $votes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Submitted Results</h1>
        <p>Review sheets, GPS verification, and candidate tallies.</p>
    </div>
</div>

<?php if ($detail): ?>
<div class="panel" style="margin-bottom:1.25rem">
    <div class="panel-header">
        <h2><?= e($detail['pu_code'] . ' — ' . $detail['pu_name']) ?></h2>
        <a class="btn btn-outline btn-sm" href="<?= e(appUrl('admin/results.php')) ?>">Back</a>
    </div>
    <div class="grid grid-3" style="margin-bottom:1rem">
        <div><strong>Agent</strong><br><?= e($detail['agent_name']) ?></div>
        <div><strong>Location</strong><br><?= e($detail['state_name'] . ' / ' . $detail['lga_name']) ?></div>
        <div><strong>Submitted</strong><br><?= e(date('Y-m-d H:i:s', strtotime($detail['submitted_at']))) ?></div>
        <div><strong>Accredited</strong><br><?= formatNumber($detail['accredited_voters']) ?></div>
        <div><strong>Votes Cast</strong><br><?= formatNumber($detail['total_votes_cast']) ?></div>
        <div><strong>Rejected</strong><br><?= formatNumber($detail['rejected_votes']) ?></div>
        <div><strong>GPS</strong><br>
            <?= $detail['latitude'] ? e($detail['latitude'] . ', ' . $detail['longitude']) : 'N/A' ?>
            <?php if ($detail['location_distance_m'] !== null): ?>
                <br><small><?= e(round((float)$detail['location_distance_m'])) ?>m from unit · <?= $detail['location_verified'] ? 'Verified' : 'Not verified' ?></small>
            <?php endif; ?>
        </div>
        <div><strong>Status</strong><br><?= statusBadge($detail['status']) ?></div>
        <div><strong>Result Sheet</strong><br>
            <?php if ($detail['result_sheet']): ?>
                <a href="<?= e(appUrl(UPLOAD_URL . '/' . $detail['result_sheet'])) ?>" target="_blank">
                    <img class="thumb" src="<?= e(appUrl(UPLOAD_URL . '/' . $detail['result_sheet'])) ?>" alt="Result sheet">
                </a>
            <?php else: ?>—<?php endif; ?>
        </div>
    </div>
    <h3>Candidate Votes</h3>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Candidate</th><th>Party</th><th>Votes</th></tr></thead>
            <tbody>
            <?php foreach ($votes as $v): ?>
                <tr>
                    <td><?= e($v['full_name']) ?></td>
                    <td><span class="party-dot" style="background:<?= e($v['color']) ?>"></span><?= e($v['acronym']) ?></td>
                    <td><strong><?= formatNumber($v['votes']) ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div style="margin-top:1rem;display:flex;gap:.5rem;flex-wrap:wrap">
        <form method="post"><input type="hidden" name="result_id" value="<?= (int)$detail['id'] ?>">
            <button class="btn btn-success" name="action" value="verify">Verify</button></form>
        <form method="post"><input type="hidden" name="result_id" value="<?= (int)$detail['id'] ?>">
            <button class="btn btn-danger" name="action" value="flag">Flag</button></form>
        <form method="post"><input type="hidden" name="result_id" value="<?= (int)$detail['id'] ?>">
            <button class="btn btn-primary" name="action" value="collate">Mark Collated</button></form>
    </div>
</div>
<?php endif; ?>

<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Polling Unit</th>
                    <th>Agent</th>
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
                <tr><td colspan="9" class="empty">No results uploaded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($results as $r): ?>
                <tr>
                    <td><strong><?= e($r['pu_code']) ?></strong><br><small><?= e($r['pu_name']) ?></small></td>
                    <td><?= e($r['agent_name']) ?></td>
                    <td><?= formatNumber($r['accredited_voters']) ?></td>
                    <td><?= formatNumber($r['total_votes_cast']) ?></td>
                    <td><?= formatNumber($r['rejected_votes']) ?></td>
                    <td><?= $r['location_verified'] ? statusBadge('verified') : '<span class="badge badge-warning">Unchecked</span>' ?></td>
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
