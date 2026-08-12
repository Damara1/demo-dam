<?php
$pageTitle = 'Agents';
$activeNav = 'agents';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['agent_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($id && in_array($action, ['approve', 'reject', 'suspend'], true)) {
        $status = $action === 'approve' ? 'approved' : ($action === 'reject' ? 'rejected' : 'suspended');
        if ($action === 'approve') {
            $stmt = $db->prepare('UPDATE agents SET status=?, approved_at=NOW() WHERE id=?');
        } else {
            $stmt = $db->prepare('UPDATE agents SET status=? WHERE id=?');
        }
        $stmt->bind_param('si', $status, $id);
        $stmt->execute();
        logActivity('admin', (int)$_SESSION['user_id'], 'agent_' . $action, "Agent #$id -> $status");
        flash('success', "Agent marked as $status.");
        header('Location: ' . appUrl('admin/agents.php'));
        exit;
    }
}

$agents = $db->query('SELECT a.*, pu.name AS pu_name, pu.code AS pu_code
    FROM agents a
    LEFT JOIN polling_units pu ON pu.id = a.polling_unit_id
    ORDER BY FIELD(a.status,"pending","approved","suspended","rejected"), a.created_at DESC')->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Agent Registration &amp; Management</h1>
        <p>Approve field agents before they can upload results.</p>
    </div>
</div>
<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Polling Unit</th>
                    <th>Status</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$agents): ?>
                <tr><td colspan="6" class="empty">No agents yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($agents as $a): ?>
                <tr>
                    <td>
                        <strong><?= e($a['full_name']) ?></strong><br>
                        <small>@<?= e($a['username']) ?></small>
                    </td>
                    <td><?= e($a['email']) ?><br><small><?= e($a['phone']) ?></small></td>
                    <td><?= e(($a['pu_code'] ?? '') . ' ' . ($a['pu_name'] ?? '—')) ?></td>
                    <td><?= statusBadge($a['status']) ?></td>
                    <td><?= e(date('M j, Y H:i', strtotime($a['created_at']))) ?></td>
                    <td>
                        <?php if ($a['status'] !== 'approved'): ?>
                        <form method="post" style="display:inline">
                            <input type="hidden" name="agent_id" value="<?= (int)$a['id'] ?>">
                            <button class="btn btn-success btn-sm" name="action" value="approve">Approve</button>
                        </form>
                        <?php endif; ?>
                        <?php if ($a['status'] === 'pending'): ?>
                        <form method="post" style="display:inline">
                            <input type="hidden" name="agent_id" value="<?= (int)$a['id'] ?>">
                            <button class="btn btn-danger btn-sm" name="action" value="reject">Reject</button>
                        </form>
                        <?php endif; ?>
                        <?php if ($a['status'] === 'approved'): ?>
                        <form method="post" style="display:inline">
                            <input type="hidden" name="agent_id" value="<?= (int)$a['id'] ?>">
                            <button class="btn btn-outline btn-sm" name="action" value="suspend">Suspend</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
