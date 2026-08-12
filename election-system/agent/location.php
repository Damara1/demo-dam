<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_agent();

$db = getDB();
$agentId = (int) $_SESSION['agent_id'];
$stmt = $db->prepare('SELECT a.full_name, pu.* FROM agents a
    LEFT JOIN polling_units pu ON pu.id = a.polling_unit_id WHERE a.id = ?');
$stmt->execute([$agentId]);
$agent = $stmt->fetch();

page_header('Location Verification', 'agent', 'location');
?>
<div class="page-title">
    <div>
        <h1>Location Verification</h1>
        <p>Confirm you are at your assigned polling unit before uploading results.</p>
    </div>
</div>

<?php if (!$agent['id'] || !$agent['code']): ?>
    <div class="alert alert-warning">No polling unit assigned.</div>
<?php else: ?>
<div class="grid grid-2">
    <div class="card">
        <h2><?= e($agent['code']) ?> · <?= e($agent['name']) ?></h2>
        <p class="mono">Target GPS: <?= e($agent['latitude']) ?>, <?= e($agent['longitude']) ?></p>
        <p>Tolerance: <?= LOCATION_TOLERANCE_METERS ?> meters</p>
        <div id="verify-panel">
            <p id="loc-status" class="hint">Waiting for GPS…</p>
            <p>Your position: <span class="mono" id="my-coords">—</span></p>
            <p>Distance: <strong id="my-distance">—</strong></p>
            <div id="verify-badge"></div>
            <div class="form-actions">
                <button type="button" class="btn btn-primary" id="btn-check-location">Check Location Now</button>
            </div>
        </div>
    </div>
    <div class="card" style="padding:0;overflow:hidden">
        <div id="agent-map" class="map-box"
             data-pu-lat="<?= e($agent['latitude']) ?>"
             data-pu-lng="<?= e($agent['longitude']) ?>"
             data-pu-name="<?= e($agent['name']) ?>"
             data-tolerance="<?= LOCATION_TOLERANCE_METERS ?>"></div>
    </div>
</div>
<?php endif; ?>
<?php page_footer(['assets/js/location.js']); ?>
