<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = require_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $agentId = (int) ($_POST['agent_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($agentId && in_array($action, ['activate', 'suspend', 'pending'], true)) {
        $status = $action === 'activate' ? 'active' : ($action === 'suspend' ? 'suspended' : 'pending');
        $stmt = db()->prepare('UPDATE users SET status = ? WHERE id = ? AND role = "agent"');
        $stmt->execute([$status, $agentId]);
        log_activity((int)$admin['id'], 'agent_status', "Set agent #$agentId to $status");
        flash('success', 'Agent status updated.');
    }
    redirect('/admin/agents.php');
}

$agents = db()->query('SELECT u.*, pu.code AS pu_code, pu.name AS pu_name
    FROM users u
    LEFT JOIN polling_units pu ON pu.id = u.polling_unit_id
    WHERE u.role = "agent"
    ORDER BY FIELD(u.status,"pending","active","suspended"), u.created_at DESC')->fetchAll();

$pageTitle = 'Agents';
$navContext = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1 class="page-title">Agent Registration</h1>
        <p class="page-sub">Approve, activate, or suspend polling-unit agents.</p>
    </div>
</div>
<section class="panel">
    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Agent</th>
                    <th>Contact</th>
                    <th>Polling Unit</th>
                    <th>Status</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($agents as $a): ?>
                <tr>
                    <td><strong><?= e($a['full_name']) ?></strong></td>
                    <td><?= e($a['email']) ?><br><span class="muted"><?= e($a['phone']) ?></span></td>
                    <td><?= e(($a['pu_code'] ?? '—') . ' ' . ($a['pu_name'] ?? '')) ?></td>
                    <td><?= status_badge($a['status']) ?></td>
                    <td><?= e(date('M j, Y', strtotime($a['created_at']))) ?></td>
                    <td>
                        <form method="post" class="actions">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="agent_id" value="<?= (int)$a['id'] ?>">
                            <?php if ($a['status'] !== 'active'): ?>
                                <button class="btn btn-primary btn-sm" name="action" value="activate">Activate</button>
                            <?php endif; ?>
                            <?php if ($a['status'] !== 'suspended'): ?>
                                <button class="btn btn-danger btn-sm" name="action" value="suspend">Suspend</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$agents): ?>
                <tr><td colspan="6" class="empty">No agents registered.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
