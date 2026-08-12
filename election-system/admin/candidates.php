<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_admin();
$db = getDB();
$election = current_election($db);
$electionId = (int) ($election['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $stmt = $db->prepare('INSERT INTO candidates (election_id, party_id, full_name) VALUES (?,?,?)');
    $stmt->execute([$electionId, (int)$_POST['party_id'], trim($_POST['full_name'])]);
    flash('success', 'Candidate added.');
    redirect('candidates.php');
}

$candidates = $db->prepare("SELECT c.*, p.acronym, p.name AS party_name, p.color
    FROM candidates c JOIN parties p ON p.id = c.party_id
    WHERE c.election_id = ? ORDER BY p.acronym");
$candidates->execute([$electionId]);
$rows = $candidates->fetchAll();
$parties = $db->query('SELECT * FROM parties ORDER BY acronym')->fetchAll();

page_header('Candidates', 'admin', 'candidates');
?>
<div class="page-title"><div><h1>Candidates &amp; Parties</h1><p><?= e($election['title'] ?? '') ?></p></div></div>
<div class="grid grid-2">
<div class="card">
    <h2>Candidates</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Party</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $c): ?>
                <tr>
                    <td><strong><?= e($c['full_name']) ?></strong></td>
                    <td><span class="party-dot" style="background:<?= e($c['color']) ?>"></span><?= e($c['acronym']) ?> — <?= e($c['party_name']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="card">
    <h2>Add Candidate</h2>
    <form method="post">
        <input type="hidden" name="action" value="add">
        <label>Full Name</label><input name="full_name" required>
        <label>Party</label>
        <select name="party_id" required>
            <?php foreach ($parties as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['acronym'] . ' — ' . $p['name']) ?></option><?php endforeach; ?>
        </select>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Add</button></div>
    </form>
</div>
</div>
<?php page_footer(); ?>
