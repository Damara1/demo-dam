<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_admin();
page_header('Map Monitoring', 'admin', 'map');
?>
<div class="page-title">
    <div>
        <h1>Map Monitoring</h1>
        <p>Polling units colored by submission status. Click a marker for details.</p>
    </div>
    <div>
        <span class="badge badge-muted">No result</span>
        <span class="badge badge-info">Submitted</span>
        <span class="badge badge-ok">Verified</span>
        <span class="badge badge-warn">Flagged / GPS fail</span>
        <span class="badge badge-danger">Rejected</span>
    </div>
</div>
<div class="card" style="padding:0;overflow:hidden">
    <div id="map" class="map-box" data-endpoint="../api/map_data.php"></div>
</div>
<div class="card" style="margin-top:1rem" id="map-legend-stats">
    <p class="muted" style="margin:0">Loading live unit statuses…</p>
</div>
<?php page_footer(['assets/js/map.js']); ?>
