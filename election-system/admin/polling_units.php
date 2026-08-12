<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_admin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $stmt = $db->prepare('INSERT INTO polling_units (ward_id, code, name, address, latitude, longitude, registered_voters) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute([
        (int) $_POST['ward_id'],
        trim($_POST['code']),
        trim($_POST['name']),
        trim($_POST['address'] ?? ''),
        (float) $_POST['latitude'],
        (float) $_POST['longitude'],
        (int) ($_POST['registered_voters'] ?? 0),
    ]);
    flash('success', 'Polling unit added.');
    redirect('polling_units.php');
}

$units = $db->query("SELECT pu.*, w.name AS ward_name, l.name AS lga_name, s.name AS state_name
    FROM polling_units pu
    JOIN wards w ON w.id = pu.ward_id
    JOIN lgas l ON l.id = w.lga_id
    JOIN states s ON s.id = l.state_id
    ORDER BY s.name, l.name, pu.code")->fetchAll();
$wards = $db->query("SELECT w.id, CONCAT(s.name, ' / ', l.name, ' / ', w.name) AS label
    FROM wards w JOIN lgas l ON l.id = w.lga_id JOIN states s ON s.id = l.state_id ORDER BY label")->fetchAll();

page_header('Polling Units', 'admin', 'polling');
?>
<div class="page-title"><div><h1>Polling Units</h1><p>Registered units with GPS coordinates for location verification.</p></div></div>

<div class="grid grid-2">
<div class="card">
    <h2>All Units (<?= count($units) ?>)</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Code</th><th>Name</th><th>Location</th><th>GPS</th><th>Voters</th></tr></thead>
            <tbody>
            <?php foreach ($units as $u): ?>
                <tr>
                    <td class="mono"><?= e($u['code']) ?></td>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['state_name']) ?> / <?= e($u['lga_name']) ?><br><small class="muted"><?= e($u['ward_name']) ?></small></td>
                    <td class="mono"><?= e($u['latitude']) ?>, <?= e($u['longitude']) ?></td>
                    <td><?= number_format((int)$u['registered_voters']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="card">
    <h2>Add Polling Unit</h2>
    <form method="post">
        <input type="hidden" name="action" value="add">
        <label>Ward</label>
        <select name="ward_id" required>
            <?php foreach ($wards as $w): ?><option value="<?= (int)$w['id'] ?>"><?= e($w['label']) ?></option><?php endforeach; ?>
        </select>
        <label>Code</label><input name="code" required placeholder="LA/IK/01/003">
        <label>Name</label><input name="name" required>
        <label>Address</label><input name="address">
        <div class="form-row">
            <div><label>Latitude</label><input name="latitude" required step="any" placeholder="6.6018"></div>
            <div><label>Longitude</label><input name="longitude" required step="any" placeholder="3.3515"></div>
        </div>
        <label>Registered Voters</label><input type="number" name="registered_voters" min="0" value="0">
        <div class="form-actions"><button class="btn btn-primary" type="submit">Save Unit</button></div>
    </form>
</div>
</div>
<?php page_footer(); ?>
