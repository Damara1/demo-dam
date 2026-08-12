<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = require_login('admin');

$election = active_election();
$electionId = $election['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $resultId = (int) ($_POST['result_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $notes = trim($_POST['admin_notes'] ?? '');

    if ($resultId && in_array($action, ['verify', 'reject'], true)) {
        $status = $action === 'verify' ? 'verified' : 'rejected';
        $stmt = db()->prepare('UPDATE results SET status = ?, admin_notes = ?, verified_at = NOW(), verified_by = ? WHERE id = ?');
        $stmt->execute([$status, $notes, $admin['id'], $resultId]);
        log_activity((int)$admin['id'], 'result_' . $action, "Result #$resultId marked $status");
        flash('success', "Result marked as $status.");
    }
    redirect('/admin/results.php');
}

$statusFilter = $_GET['status'] ?? '';
$sql = 'SELECT r.*, pu.code AS pu_code, pu.name AS pu_name, u.full_name AS agent_name
    FROM results r
    JOIN polling_units pu ON pu.id = r.polling_unit_id
    JOIN users u ON u.id = r.agent_id
    WHERE r.election_id = ?';
$params = [$electionId];
if (in_array($statusFilter, ['pending', 'verified', 'rejected', 'collated'], true)) {
    $sql .= ' AND r.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY r.submitted_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();

$viewId = (int) ($_GET['id'] ?? 0);
$detail = null;
$detailVotes = [];
if ($viewId) {
    $d = db()->prepare('SELECT r.*, pu.code AS pu_code, pu.name AS pu_name, pu.latitude AS pu_lat, pu.longitude AS pu_lng,
            u.full_name AS agent_name
        FROM results r
        JOIN polling_units pu ON pu.id = r.polling_unit_id
        JOIN users u ON u.id = r.agent_id
        WHERE r.id = ?');
    $d->execute([$viewId]);
    $detail = $d->fetch();
    if ($detail) {
        $v = db()->prepare('SELECT c.full_name, c.party_abbrev, c.color_hex, rv.votes
            FROM result_votes rv JOIN candidates c ON c.id = rv.candidate_id
            WHERE rv.result_id = ? ORDER BY rv.votes DESC');
        $v->execute([$viewId]);
        $detailVotes = $v->fetchAll();
    }
}

$pageTitle = 'Results';
$navContext = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1 class="page-title">Result Review</h1>
        <p class="page-sub">Inspect sheets, GPS checks, and approve or reject submissions.</p>
    </div>
    <div class="actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/results.php')) ?>">All</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/results.php?status=pending')) ?>">Pending</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/results.php?status=verified')) ?>">Verified</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/results.php?status=rejected')) ?>">Rejected</a>
    </div>
</div>

<?php if ($detail): ?>
<section class="panel" style="margin-bottom:1rem">
    <div class="panel-head">
        <h2 class="section-title"><?= e($detail['pu_code'] . ' — ' . $detail['pu_name']) ?></h2>
        <?= status_badge($detail['status']) ?>
    </div>
    <div class="grid grid-2">
        <div>
            <p><strong>Agent:</strong> <?= e($detail['agent_name']) ?></p>
            <p><strong>Submitted:</strong> <?= e(date('Y-m-d H:i:s', strtotime($detail['submitted_at']))) ?></p>
            <p><strong>Accredited:</strong> <?= format_number($detail['accredited_voters']) ?> ·
               <strong>Cast:</strong> <?= format_number($detail['total_votes_cast']) ?> ·
               <strong>Rejected:</strong> <?= format_number($detail['rejected_votes']) ?></p>
            <p><strong>Location:</strong>
                <?php if ($detail['latitude']): ?>
                    <?= e($detail['latitude'] . ', ' . $detail['longitude']) ?>
                    · <?= $detail['location_verified'] ? '<span class="ok">Verified</span>' : '<span class="warn">Outside radius</span>' ?>
                    <?php if ($detail['location_distance_m'] !== null): ?>
                        (<?= e(number_format((float)$detail['location_distance_m'], 0)) ?>m)
                    <?php endif; ?>
                <?php else: ?>
                    <span class="danger">Not captured</span>
                <?php endif; ?>
            </p>
            <?php if ($detail['result_sheet_path']): ?>
                <p><strong>Result sheet:</strong><br>
                    <a href="<?= e(UPLOAD_URL . '/' . $detail['result_sheet_path']) ?>" target="_blank">
                        <img class="thumb" src="<?= e(UPLOAD_URL . '/' . $detail['result_sheet_path']) ?>" alt="Result sheet">
                    </a>
                </p>
            <?php endif; ?>
            <div class="candidate-votes" style="margin-top:1rem">
                <?php foreach ($detailVotes as $dv): ?>
                    <div class="candidate-row">
                        <span class="party-chip"><span class="party-dot" style="background:<?= e($dv['color_hex']) ?>"></span><?= e($dv['party_abbrev'] . ' — ' . $dv['full_name']) ?></span>
                        <strong><?= format_number($dv['votes']) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div>
            <?php if ($detail['status'] === 'pending'): ?>
            <form method="post" class="grid" style="gap:0.85rem">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="result_id" value="<?= (int)$detail['id'] ?>">
                <div class="form-group">
                    <label for="admin_notes">Admin notes</label>
                    <textarea name="admin_notes" id="admin_notes" rows="4"><?= e($detail['admin_notes']) ?></textarea>
                </div>
                <div class="actions">
                    <button class="btn btn-primary" name="action" value="verify">Verify Result</button>
                    <button class="btn btn-danger" name="action" value="reject">Reject</button>
                </div>
            </form>
            <?php else: ?>
                <p class="muted">Notes: <?= e($detail['admin_notes'] ?: '—') ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="panel">
    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Polling Unit</th>
                    <th>Agent</th>
                    <th>Votes</th>
                    <th>GPS</th>
                    <th>Submitted</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($results as $r): ?>
                <tr>
                    <td><strong><?= e($r['pu_code']) ?></strong><br><span class="muted"><?= e($r['pu_name']) ?></span></td>
                    <td><?= e($r['agent_name']) ?></td>
                    <td><?= format_number($r['total_votes_cast']) ?></td>
                    <td><?= $r['location_verified'] ? '<span class="ok">Verified</span>' : '<span class="warn">Check</span>' ?></td>
                    <td><?= e(date('M j, H:i:s', strtotime($r['submitted_at']))) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/results.php?id=' . (int)$r['id'])) ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$results): ?>
                <tr><td colspan="7" class="empty">No results found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
