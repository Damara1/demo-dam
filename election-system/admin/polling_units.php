<?php
$pageTitle = 'Polling Units';
$activeNav = 'units';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = getDB();

$units = $db->query('SELECT pu.*, w.name AS ward_name, l.name AS lga_name, s.name AS state_name,
    (SELECT COUNT(*) FROM results r WHERE r.polling_unit_id = pu.id) AS has_result
    FROM polling_units pu
    JOIN wards w ON w.id = pu.ward_id
    JOIN lgas l ON l.id = w.lga_id
    JOIN states s ON s.id = l.state_id
    ORDER BY s.name, l.name, pu.name')->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Polling Units</h1>
        <p>Registered units with GPS coordinates for location verification.</p>
    </div>
</div>
<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Location</th>
                    <th>Coordinates</th>
                    <th>Registered Voters</th>
                    <th>Result</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($units as $u): ?>
                <tr>
                    <td><strong><?= e($u['code']) ?></strong></td>
                    <td><?= e($u['name']) ?><br><small><?= e($u['address']) ?></small></td>
                    <td><?= e($u['state_name'] . ' / ' . $u['lga_name'] . ' / ' . $u['ward_name']) ?></td>
                    <td><?= e(($u['latitude'] ?? '—') . ', ' . ($u['longitude'] ?? '—')) ?></td>
                    <td><?= formatNumber($u['registered_voters']) ?></td>
                    <td><?= $u['has_result'] ? statusBadge('submitted') : '<span class="badge badge-muted">Pending</span>' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
