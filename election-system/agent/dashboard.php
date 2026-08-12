<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_agent();

$db = getDB();
$agentId = (int) $_SESSION['agent_id'];
$election = current_election($db);

$stmt = $db->prepare("SELECT a.*, pu.name AS pu_name, pu.code, pu.latitude, pu.longitude, pu.address,
    w.name AS ward_name, l.name AS lga_name, s.name AS state_name
    FROM agents a
    LEFT JOIN polling_units pu ON pu.id = a.polling_unit_id
    LEFT JOIN wards w ON w.id = pu.ward_id
    LEFT JOIN lgas l ON l.id = w.lga_id
    LEFT JOIN states s ON s.id = l.state_id
    WHERE a.id = ?");
$stmt->execute([$agentId]);
$agent = $stmt->fetch();

$result = null;
if ($agent['polling_unit_id'] && $election) {
    $rs = $db->prepare('SELECT * FROM results WHERE agent_id = ? AND election_id = ? AND polling_unit_id = ?');
    $rs->execute([$agentId, $election['id'], $agent['polling_unit_id']]);
    $result = $rs->fetch() ?: null;
}

page_header('Agent Dashboard', 'agent', 'dashboard');
?>
<div class="page-title">
    <div>
        <h1>Welcome, <?= e($agent['full_name']) ?></h1>
        <p><?= e($election['title'] ?? 'Election') ?> · Status: <?= status_badge($agent['status']) ?></p>
    </div>
    <?php if ($agent['polling_unit_id'] && !$result): ?>
        <a class="btn btn-primary" href="upload_result.php">Upload Result</a>
    <?php endif; ?>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>Assigned Polling Unit</h2>
        <?php if ($agent['polling_unit_id']): ?>
            <p><strong class="mono"><?= e($agent['code']) ?></strong> — <?= e($agent['pu_name']) ?></p>
            <p class="muted"><?= e($agent['state_name']) ?> / <?= e($agent['lga_name']) ?> / <?= e($agent['ward_name']) ?></p>
            <p><?= e($agent['address'] ?? '') ?></p>
            <p class="mono">Registered GPS: <?= e($agent['latitude']) ?>, <?= e($agent['longitude']) ?></p>
            <div class="form-actions">
                <a class="btn btn-secondary" href="location.php">Verify My Location</a>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">No polling unit assigned yet. Contact an administrator.</div>
        <?php endif; ?>
    </div>
    <div class="card">
        <h2>My Result Submission</h2>
        <?php if ($result): ?>
            <p><?= status_badge($result['status']) ?>
                <?= $result['location_verified'] ? status_badge('verified') : '<span class="badge badge-warn">Location not verified</span>' ?>
            </p>
            <p class="mono">Submitted at: <strong><?= e(format_datetime($result['submitted_at'])) ?></strong></p>
            <p>Accredited: <?= (int)$result['accredited_voters'] ?> · Cast: <?= (int)$result['total_votes_cast'] ?> · Rejected: <?= (int)$result['rejected_votes'] ?></p>
            <?php if ($result['result_sheet']): ?>
                <p><a target="_blank" href="../assets/uploads/<?= e($result['result_sheet']) ?>">View uploaded result sheet</a></p>
            <?php endif; ?>
            <?php if ($result['notes']): ?><p class="muted">Admin notes: <?= e($result['notes']) ?></p><?php endif; ?>
        <?php else: ?>
            <p class="muted">You have not submitted a result for this election yet.</p>
            <?php if ($agent['polling_unit_id']): ?>
                <a class="btn btn-primary" href="upload_result.php">Enter &amp; Submit Result</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<?php page_footer(); ?>
