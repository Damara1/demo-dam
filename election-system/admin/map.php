<?php
$pageTitle = 'Map Monitoring';
$activeNav = 'map';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$extraScripts = ['assets/js/map.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Map Monitoring</h1>
        <p>Live polling unit status across the map. <span id="map-legend-counts"></span></p>
    </div>
</div>
<div class="panel">
    <div class="panel-header">
        <h2>Polling Units</h2>
        <div style="display:flex;gap:1rem;font-size:.85rem;color:var(--ink-soft)">
            <span><span class="party-dot" style="background:#166534"></span>Verified</span>
            <span><span class="party-dot" style="background:#1e40af"></span>Submitted</span>
            <span><span class="party-dot" style="background:#991b1b"></span>Flagged</span>
            <span><span class="party-dot" style="background:#9ca3af"></span>Awaiting</span>
        </div>
    </div>
    <div id="map" class="map-frame"></div>
</div>
<script>
document.body.dataset.mapUrl = <?= json_encode(appUrl('admin/api/map_data.php')) ?>;
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
