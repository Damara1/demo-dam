<?php
require_once __DIR__ . '/../includes/auth.php';
require_login('admin');

$pageTitle = 'Map Monitoring';
$navContext = 'admin';
$extraScripts = ['/assets/js/map.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1 class="page-title">Map Monitoring</h1>
        <p class="page-sub">Live polling-unit status across the map. Green = verified, amber = pending, gray = awaiting.</p>
    </div>
    <p class="muted" id="mapLegendCounts">Loading…</p>
</div>
<section class="panel">
    <div id="map" class="map-frame"></div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
