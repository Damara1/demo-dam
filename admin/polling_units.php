<?php
require_once __DIR__ . '/../includes/auth.php';
require_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $code = trim($_POST['code'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $wardId = (int) ($_POST['ward_id'] ?? 0);
    $voters = (int) ($_POST['registered_voters'] ?? 0);
    $lat = $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null;
    $lng = $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null;
    $radius = (int) ($_POST['radius_meters'] ?? 250);

    if ($code && $name && $wardId) {
        $stmt = db()->prepare('INSERT INTO polling_units (code, name, ward_id, registered_voters, latitude, longitude, radius_meters) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$code, $name, $wardId, $voters, $lat, $lng, $radius]);
        flash('success', 'Polling unit added.');
    } else {
        flash('error', 'Code, name, and ward are required.');
    }
    redirect('/admin/polling_units.php');
}

$units = db()->query('SELECT pu.*, w.name AS ward_name, l.name AS lga_name, s.name AS state_name,
        (SELECT COUNT(*) FROM results r WHERE r.polling_unit_id = pu.id) AS result_count
    FROM polling_units pu
    JOIN wards w ON w.id = pu.ward_id
    JOIN lgas l ON l.id = w.lga_id
    JOIN states s ON s.id = l.state_id
    ORDER BY pu.code')->fetchAll();

$wards = db()->query('SELECT w.id, w.name, l.name AS lga_name FROM wards w JOIN lgas l ON l.id = w.lga_id ORDER BY l.name, w.name')->fetchAll();

$pageTitle = 'Polling Units';
$navContext = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1 class="page-title">Polling Units</h1>
        <p class="page-sub">Manage units and GPS geofences used for location verification.</p>
    </div>
</div>

<section class="form-card" style="margin-bottom:1rem">
    <h2 class="section-title">Add Polling Unit</h2>
    <form method="post" class="form-grid" style="margin-top:1rem">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-group"><label>Code</label><input type="text" name="code" required placeholder="PU-LA-004"></div>
        <div class="form-group"><label>Name</label><input type="text" name="name" required></div>
        <div class="form-group">
            <label>Ward</label>
            <select name="ward_id" required>
                <option value="">Select ward</option>
                <?php foreach ($wards as $w): ?>
                    <option value="<?= (int)$w['id'] ?>"><?= e($w['lga_name'] . ' / ' . $w['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group"><label>Registered voters</label><input type="number" name="registered_voters" min="0" value="0"></div>
        <div class="form-group"><label>Latitude</label><input type="text" name="latitude" placeholder="6.6018"></div>
        <div class="form-group"><label>Longitude</label><input type="text" name="longitude" placeholder="3.3515"></div>
        <div class="form-group"><label>Radius (meters)</label><input type="number" name="radius_meters" value="250" min="50"></div>
        <div class="form-group" style="align-self:end"><button class="btn btn-primary" type="submit">Add Unit</button></div>
    </form>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Location</th>
                    <th>Voters</th>
                    <th>GPS</th>
                    <th>Results</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($units as $u): ?>
                <tr>
                    <td><strong><?= e($u['code']) ?></strong></td>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['state_name'] . ' / ' . $u['lga_name'] . ' / ' . $u['ward_name']) ?></td>
                    <td><?= format_number($u['registered_voters']) ?></td>
                    <td><?= $u['latitude'] !== null ? e($u['latitude'] . ', ' . $u['longitude']) : '—' ?><br><span class="muted"><?= (int)$u['radius_meters'] ?>m radius</span></td>
                    <td><?= (int)$u['result_count'] ?></td>
                    <td><?= status_badge($u['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
