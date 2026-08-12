<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_admin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['agent_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $pu = $_POST['polling_unit_id'] !== '' ? (int) $_POST['polling_unit_id'] : null;

    if ($action === 'approve') {
        $stmt = $db->prepare("UPDATE agents SET status='approved', polling_unit_id = COALESCE(?, polling_unit_id) WHERE id=?");
        $stmt->execute([$pu, $id]);
        flash('success', 'Agent approved.');
    } elseif ($action === 'reject') {
        $db->prepare("UPDATE agents SET status='rejected' WHERE id=?")->execute([$id]);
        flash('success', 'Agent rejected.');
    } elseif ($action === 'suspend') {
        $db->prepare("UPDATE agents SET status='suspended' WHERE id=?")->execute([$id]);
        flash('success', 'Agent suspended.');
    } elseif ($action === 'assign') {
        $db->prepare('UPDATE agents SET polling_unit_id=? WHERE id=?')->execute([$pu, $id]);
        flash('success', 'Polling unit assigned.');
    }
    redirect('agents.php');
}

$agents = $db->query("SELECT a.*, pu.name AS pu_name, pu.code
    FROM agents a
    LEFT JOIN polling_units pu ON pu.id = a.polling_unit_id
    ORDER BY FIELD(a.status,'pending','approved','suspended','rejected'), a.created_at DESC")->fetchAll();
$units = $db->query('SELECT id, code, name FROM polling_units ORDER BY code')->fetchAll();

page_header('Agents', 'admin', 'agents');
?>
<div class="page-title">
    <div><h1>Agent Registration &amp; Management</h1><p>Approve, assign polling units, or suspend field agents.</p></div>
</div>
<div class="card">
<div class="table-wrap">
<table>
<thead><tr><th>Name</th><th>Contact</th><th>ID</th><th>Polling Unit</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($agents as $a): ?>
<tr>
    <td><strong><?= e($a['full_name']) ?></strong><br><small class="muted"><?= e(format_datetime($a['created_at'])) ?></small></td>
    <td><?= e($a['email']) ?><br><?= e($a['phone']) ?></td>
    <td class="mono"><?= e($a['id_number'] ?: '—') ?></td>
    <td><?= $a['pu_name'] ? e($a['code'] . ' · ' . $a['pu_name']) : '<span class="muted">Unassigned</span>' ?></td>
    <td><?= status_badge($a['status']) ?></td>
    <td>
        <form method="post" class="actions" style="align-items:center">
            <input type="hidden" name="agent_id" value="<?= (int) $a['id'] ?>">
            <select name="polling_unit_id" style="min-width:160px">
                <option value="">Keep / none</option>
                <?php foreach ($units as $u): ?>
                    <option value="<?= (int) $u['id'] ?>" <?= (int) $a['polling_unit_id'] === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['code']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($a['status'] === 'pending'): ?>
                <button class="btn btn-sm btn-primary" name="action" value="approve">Approve</button>
                <button class="btn btn-sm btn-danger" name="action" value="reject">Reject</button>
            <?php else: ?>
                <button class="btn btn-sm btn-secondary" name="action" value="assign">Assign</button>
                <?php if ($a['status'] === 'approved'): ?>
                    <button class="btn btn-sm btn-danger" name="action" value="suspend">Suspend</button>
                <?php elseif ($a['status'] === 'suspended'): ?>
                    <button class="btn btn-sm btn-primary" name="action" value="approve">Re-approve</button>
                <?php endif; ?>
            <?php endif; ?>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
<?php page_footer(); ?>
