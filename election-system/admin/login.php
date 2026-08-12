<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';

if (is_admin_logged_in()) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    try {
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM admins WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['full_name'];
            redirect('index.php');
        }
        $error = 'Invalid email or password.';
    } catch (Throwable $e) {
        $error = 'Database error. Please run install.php first.';
    }
}

page_header('Admin Login', 'public');
?>
<div class="auth-wrap card">
    <h1 style="font-family:var(--display);color:var(--forest);margin-top:0">Admin Login</h1>
    <p class="muted">Access the election monitoring dashboard.</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <label>Email</label>
        <input type="email" name="email" required value="<?= e($_POST['email'] ?? 'admin@election.local') ?>">
        <label>Password</label>
        <input type="password" name="password" required placeholder="admin123">
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Sign In</button>
            <a class="btn btn-secondary" href="../index.php">Home</a>
        </div>
    </form>
    <p class="hint">Demo: admin@election.local / admin123</p>
</div>
<?php page_footer(); ?>
