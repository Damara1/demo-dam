<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_login('agent');

$election = active_election();
$electionId = $election['id'] ?? 0;

$pu = null;
if ($user['polling_unit_id']) {
    $stmt = db()->prepare('SELECT pu.*, w.name AS ward_name, l.name AS lga_name, s.name AS state_name
        FROM polling_units pu
        JOIN wards w ON w.id = pu.ward_id
        JOIN lgas l ON l.id = w.lga_id
        JOIN states s ON s.id = l.state_id
        WHERE pu.id = ?');
    $stmt->execute([$user['polling_unit_id']]);
    $pu = $stmt->fetch();
}

$existing = null;
if ($electionId && $user['polling_unit_id']) {
    $stmt = db()->prepare('SELECT * FROM results WHERE election_id = ? AND polling_unit_id = ?');
    $stmt->execute([$electionId, $user['polling_unit_id']]);
    $existing = $stmt->fetch();
}

$myCount = db()->prepare('SELECT COUNT(*) FROM results WHERE agent_id = ?');
$myCount->execute([$user['id']]);
$submissions = (int) $myCount->fetchColumn();

$pageTitle = 'Agent Workspace';
$navContext = 'agent';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1 class="page-title">My Polling Unit</h1>
        <p class="page-sub">Welcome, <?= e($user['full_name']) ?></p>
    </div>
    <?php if (!$existing): ?>
        <a class="btn btn-primary" href="<?= e(url('/agent/upload_result.php')) ?>">Upload Result</a>
    <?php else: ?>
        <a class="btn btn-ghost" href="<?= e(url('/agent/my_results.php')) ?>">View Submission</a>
    <?php endif; ?>
</div>

<div class="grid grid-3" style="margin-bottom:1rem">
    <div class="stat-card">
        <div class="stat-label">Assigned Unit</div>
        <div class="stat-value" style="font-size:1.35rem"><?= e($pu['code'] ?? 'Unassigned') ?></div>
        <div class="stat-meta"><?= e($pu['name'] ?? 'Contact admin for assignment') ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Registered Voters</div>
        <div class="stat-value"><?= format_number($pu['registered_voters'] ?? 0) ?></div>
        <div class="stat-meta"><?= e(($pu['state_name'] ?? '') . ' / ' . ($pu['lga_name'] ?? '') . ' / ' . ($pu['ward_name'] ?? '')) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Submission Status</div>
        <div class="stat-value" style="font-size:1.35rem"><?= $existing ? status_badge($existing['status']) : status_badge('open') ?></div>
        <div class="stat-meta"><?= $submissions ?> filing(s) on record</div>
    </div>
</div>

<section class="panel">
    <div class="panel-head"><h2 class="section-title">Field Checklist</h2></div>
    <ol>
        <li>Capture GPS location at the polling unit before submitting.</li>
        <li>Enter candidate vote totals from the official result sheet.</li>
        <li>Record accredited voters, total votes cast, and rejected/invalid ballots.</li>
        <li>Upload a clear photo or scan of the signed result sheet.</li>
        <li>Submit once — the exact submission timestamp is recorded automatically.</li>
    </ol>
    <?php if ($pu && $pu['latitude']): ?>
        <p class="help">Expected coordinates: <?= e($pu['latitude'] . ', ' . $pu['longitude']) ?> · geofence <?= (int)$pu['radius_meters'] ?>m</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
