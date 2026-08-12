<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_admin();
$db = getDB();
$election = current_election($db);
$electionId = (int) ($election['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['result_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    $map = ['verify' => 'verified', 'flag' => 'flagged', 'reject' => 'rejected'];
    if (isset($map[$action])) {
        $stmt = $db->prepare('UPDATE results SET status=?, notes=?, verified_at=NOW(), verified_by=? WHERE id=?');
        $stmt->execute([$map[$action], $notes ?: null, $_SESSION['admin_id'], $id]);
        flash('success', 'Result updated to ' . $map[$action] . '.');
    }
    redirect('results.php');
}

$status = $_GET['status'] ?? '';
$sql = "SELECT r.*, pu.name AS pu_name, pu.code, a.full_name AS agent_name,
        s.name AS state_name, l.name AS lga_name
    FROM results r
    JOIN polling_units pu ON pu.id = r.polling_unit_id
    JOIN wards w ON w.id = pu.ward_id
    JOIN lgas l ON l.id = w.lga_id
    JOIN states s ON s.id = l.state_id
    JOIN agents a ON a.id = r.agent_id
    WHERE r.election_id = ?";
$params = [$electionId];
if ($status !== '') {
    $sql .= ' AND r.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY r.submitted_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$voteStmt = $db->prepare("SELECT c.full_name, p.acronym, rc.votes
    FROM result_candidates rc
    JOIN candidates c ON c.id = rc.candidate_id
    JOIN parties p ON p.id = c.party_id
    WHERE rc.result_id = ? ORDER BY rc.votes DESC");

page_header('Results', 'admin', 'results');
?>
<div class="page-title">
    <div><h1>Submitted Results</h1><p>Review uploads, location checks, and result-sheet scans.</p></div>
    <div class="actions">
        <a class="btn btn-sm <?= $status===''?'btn-primary':'btn-secondary' ?>" href="results.php">All</a>
        <a class="btn btn-sm btn-secondary" href="results.php?status=submitted">Submitted</a>
        <a class="btn btn-sm btn-secondary" href="results.php?status=verified">Verified</a>
        <a class="btn btn-sm btn-secondary" href="results.php?status=flagged">Flagged</a>
    </div>
</div>

<?php foreach ($rows as $r):
    $voteStmt->execute([$r['id']]);
    $votes = $voteStmt->fetchAll();
?>
<div class="card" style="margin-bottom:1rem">
    <div class="grid grid-2">
        <div>
            <h3 style="margin:0"><?= e($r['code']) ?> · <?= e($r['pu_name']) ?></h3>
            <p class="muted"><?= e($r['state_name']) ?> / <?= e($r['lga_name']) ?> · Agent: <?= e($r['agent_name']) ?></p>
            <p>
                <?= status_badge($r['status']) ?>
                <?= $r['location_verified'] ? '<span class="badge badge-ok">Location OK</span>' : '<span class="badge badge-warn">Location Issue</span>' ?>
            </p>
            <p class="mono">Submitted: <?= e(format_datetime($r['submitted_at'])) ?></p>
            <p>
                Accredited: <strong><?= (int) $r['accredited_voters'] ?></strong> ·
                Votes cast: <strong><?= (int) $r['total_votes_cast'] ?></strong> ·
                Rejected: <strong><?= (int) $r['rejected_votes'] ?></strong>
            </p>
            <?php if ($r['latitude']): ?>
                <p class="muted">GPS: <?= e($r['latitude']) ?>, <?= e($r['longitude']) ?>
                    (<?= $r['distance_meters'] !== null ? number_format((float)$r['distance_meters'], 1) . ' m from PU' : 'n/a' ?>)</p>
            <?php endif; ?>
            <div class="candidate-votes" style="margin-top:.8rem">
                <?php foreach ($votes as $v): ?>
                    <div class="candidate-row">
                        <div><?= e($v['full_name']) ?> <span class="muted">(<?= e($v['acronym']) ?>)</span></div>
                        <strong><?= number_format((int)$v['votes']) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div>
            <?php if ($r['result_sheet']): ?>
                <?php $ext = strtolower(pathinfo($r['result_sheet'], PATHINFO_EXTENSION)); ?>
                <?php if ($ext === 'pdf'): ?>
                    <p><a class="btn btn-secondary" target="_blank" href="../assets/uploads/<?= e($r['result_sheet']) ?>">View Result Sheet (PDF)</a></p>
                <?php else: ?>
                    <a target="_blank" href="../assets/uploads/<?= e($r['result_sheet']) ?>">
                        <img src="../assets/uploads/<?= e($r['result_sheet']) ?>" alt="Result sheet" style="max-width:100%;border-radius:12px;border:1px solid var(--line)">
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <p class="muted">No result sheet uploaded.</p>
            <?php endif; ?>
            <form method="post" style="margin-top:1rem">
                <input type="hidden" name="result_id" value="<?= (int)$r['id'] ?>">
                <label>Notes</label>
                <textarea name="notes" rows="2"><?= e($r['notes'] ?? '') ?></textarea>
                <div class="form-actions">
                    <button class="btn btn-primary btn-sm" name="action" value="verify">Verify</button>
                    <button class="btn btn-secondary btn-sm" name="action" value="flag">Flag</button>
                    <button class="btn btn-danger btn-sm" name="action" value="reject">Reject</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php if (!$rows): ?><div class="card"><p class="muted">No results found.</p></div><?php endif; ?>
<?php page_footer(); ?>
