<?php
$pageTitle = 'Agent Dashboard';
$activeNav = 'dashboard';
require_once __DIR__ . '/../includes/functions.php';
requireAgent();

$db = getDB();
$agent = currentUser();
$puId = (int)($agent['polling_unit_id'] ?? 0);

$pu = null;
$result = null;
if ($puId) {
    $stmt = $db->prepare('SELECT pu.*, w.name AS ward_name, l.name AS lga_name, s.name AS state_name
        FROM polling_units pu
        JOIN wards w ON w.id = pu.ward_id
        JOIN lgas l ON l.id = w.lga_id
        JOIN states s ON s.id = l.state_id
        WHERE pu.id = ?');
    $stmt->bind_param('i', $puId);
    $stmt->execute();
    $pu = $stmt->get_result()->fetch_assoc();

    $stmt = $db->prepare('SELECT * FROM results WHERE polling_unit_id = ? LIMIT 1');
    $stmt->bind_param('i', $puId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Welcome, <?= e($agent['full_name']) ?></h1>
        <p>Upload and track results for your assigned polling unit.</p>
    </div>
    <?php if (!$result): ?>
        <a class="btn btn-primary" href="<?= e(appUrl('agent/upload_result.php')) ?>">Upload Result</a>
    <?php endif; ?>
</div>

<div class="grid grid-3" style="margin-bottom:1.25rem">
    <div class="stat-card">
        <div class="label">Assigned Unit</div>
        <div class="value" style="font-size:1.35rem"><?= e($agent['polling_unit_code'] ?? '—') ?></div>
        <div class="hint"><?= e($agent['polling_unit_name'] ?? 'Not assigned') ?></div>
    </div>
    <div class="stat-card">
        <div class="label">Submission Status</div>
        <div class="value" style="font-size:1.35rem"><?= $result ? statusBadge($result['status']) : '<span class="badge badge-warning">Not submitted</span>' ?></div>
        <div class="hint"><?= $result ? 'Submitted ' . e(date('M j, Y H:i:s', strtotime($result['submitted_at']))) : 'Awaiting your upload' ?></div>
    </div>
    <div class="stat-card">
        <div class="label">Registered Voters</div>
        <div class="value"><?= $pu ? formatNumber($pu['registered_voters']) : '—' ?></div>
        <div class="hint"><?= $pu ? e($pu['state_name'] . ' / ' . $pu['lga_name']) : '' ?></div>
    </div>
</div>

<div class="panel">
    <h2>Polling Unit Details</h2>
    <?php if ($pu): ?>
        <div class="grid grid-2">
            <div>
                <p><strong>Name:</strong> <?= e($pu['name']) ?></p>
                <p><strong>Address:</strong> <?= e($pu['address']) ?></p>
                <p><strong>Ward / LGA / State:</strong> <?= e($pu['ward_name'] . ' / ' . $pu['lga_name'] . ' / ' . $pu['state_name']) ?></p>
            </div>
            <div>
                <p><strong>GPS Reference:</strong> <?= e($pu['latitude'] . ', ' . $pu['longitude']) ?></p>
                <p>When you upload, your device GPS is compared to this location (within <?= (int)MAX_LOCATION_DISTANCE_M ?>m).</p>
                <?php if ($result): ?>
                    <p><strong>Your last submission:</strong> Accredited <?= formatNumber($result['accredited_voters']) ?>,
                        Cast <?= formatNumber($result['total_votes_cast']) ?>,
                        Rejected <?= formatNumber($result['rejected_votes']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="empty">No polling unit assigned. Contact an administrator.</div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
