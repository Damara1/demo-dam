<?php
$pageTitle = 'Candidates';
$activeNav = 'candidates';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $party_id = (int)($_POST['party_id'] ?? 0);
    $position = trim($_POST['position'] ?? 'Presidential');
    if ($name && $party_id) {
        $stmt = $db->prepare('INSERT INTO candidates (party_id, full_name, position) VALUES (?, ?, ?)');
        $stmt->bind_param('iss', $party_id, $name, $position);
        $stmt->execute();
        flash('success', 'Candidate added.');
        header('Location: ' . appUrl('admin/candidates.php'));
        exit;
    }
    flash('danger', 'Name and party are required.');
}

$parties = $db->query('SELECT * FROM parties ORDER BY acronym')->fetch_all(MYSQLI_ASSOC);
$candidates = $db->query('SELECT c.*, p.acronym, p.color, p.name AS party_name
    FROM candidates c JOIN parties p ON p.id = c.party_id ORDER BY c.id')->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Candidates &amp; Parties</h1>
        <p>Manage candidates appearing on result forms.</p>
    </div>
</div>
<div class="grid grid-2">
    <div class="panel">
        <h2>Candidates</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Name</th><th>Party</th><th>Position</th></tr></thead>
                <tbody>
                <?php foreach ($candidates as $c): ?>
                    <tr>
                        <td><?= e($c['full_name']) ?></td>
                        <td><span class="party-dot" style="background:<?= e($c['color']) ?>"></span><?= e($c['acronym']) ?></td>
                        <td><?= e($c['position']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="panel">
        <h2>Add Candidate</h2>
        <form method="post">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" required>
            </div>
            <div class="form-group">
                <label>Party</label>
                <select name="party_id" required>
                    <?php foreach ($parties as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"><?= e($p['acronym'] . ' — ' . $p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Position</label>
                <input type="text" name="position" value="Presidential">
            </div>
            <button class="btn btn-primary" type="submit">Add Candidate</button>
        </form>
        <h3 style="margin-top:2rem">Parties</h3>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Acronym</th><th>Name</th><th>Color</th></tr></thead>
                <tbody>
                <?php foreach ($parties as $p): ?>
                    <tr>
                        <td><?= e($p['acronym']) ?></td>
                        <td><?= e($p['name']) ?></td>
                        <td><span class="party-dot" style="background:<?= e($p['color']) ?>"></span><?= e($p['color']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
