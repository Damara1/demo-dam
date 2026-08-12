<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';

if (is_agent_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
$db = null;
$units = [];
try {
    $db = getDB();
    $units = $db->query('SELECT id, code, name FROM polling_units ORDER BY code')->fetchAll();
} catch (Throwable $e) {
    $error = 'Database not ready. Run install.php first.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $idNumber = trim($_POST['id_number'] ?? '');
    $pu = $_POST['polling_unit_id'] !== '' ? (int) $_POST['polling_unit_id'] : null;
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        try {
            $stmt = $db->prepare('INSERT INTO agents (full_name, email, phone, password, polling_unit_id, id_number, status) VALUES (?,?,?,?,?,?,\'pending\')');
            $stmt->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $pu, $idNumber ?: null]);
            flash('success', 'Registration submitted. Wait for admin approval before login.');
            redirect('login.php');
        } catch (PDOException $ex) {
            $error = str_contains($ex->getMessage(), 'Duplicate') ? 'Email already registered.' : 'Registration failed.';
        }
    }
}

page_header('Agent Registration', 'public');
?>
<div class="auth-wrap wide card">
    <h1 style="font-family:var(--display);color:var(--forest);margin-top:0">Agent Registration</h1>
    <p class="muted">Register as a field agent. An admin must approve your account.</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <div class="form-row">
            <div><label>Full Name</label><input name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>"></div>
            <div><label>Phone</label><input name="phone" required value="<?= e($_POST['phone'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
            <div><label>Email</label><input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
            <div><label>Agent / Staff ID</label><input name="id_number" value="<?= e($_POST['id_number'] ?? '') ?>"></div>
        </div>
        <label>Preferred Polling Unit</label>
        <select name="polling_unit_id">
            <option value="">Select later / unassigned</option>
            <?php foreach ($units as $u): ?>
                <option value="<?= (int)$u['id'] ?>"><?= e($u['code'] . ' — ' . $u['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="form-row">
            <div><label>Password</label><input type="password" name="password" required></div>
            <div><label>Confirm Password</label><input type="password" name="confirm_password" required></div>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Register</button>
            <a class="btn btn-secondary" href="login.php">Already have an account?</a>
        </div>
    </form>
</div>
<?php page_footer(); ?>
