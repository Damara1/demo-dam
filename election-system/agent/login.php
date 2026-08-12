<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';

if (is_agent_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    try {
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM agents WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $agent = $stmt->fetch();
        if ($agent && password_verify($password, $agent['password'])) {
            if ($agent['status'] === 'pending') {
                $error = 'Your account is pending admin approval.';
            } elseif ($agent['status'] === 'rejected' || $agent['status'] === 'suspended') {
                $error = 'Your account is ' . $agent['status'] . '. Contact admin.';
            } else {
                $_SESSION['agent_id'] = $agent['id'];
                $_SESSION['agent_name'] = $agent['full_name'];
                redirect('dashboard.php');
            }
        } else {
            $error = 'Invalid email or password.';
        }
    } catch (Throwable $e) {
        $error = 'Database error. Please run install.php first.';
    }
}

page_header('Agent Login', 'public');
?>
<div class="auth-wrap card">
    <h1 style="font-family:var(--display);color:var(--forest);margin-top:0">Agent Login</h1>
    <p class="muted">Sign in to upload polling-unit results.</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <label>Email</label>
        <input type="email" name="email" required value="<?= e($_POST['email'] ?? 'agent@election.local') ?>">
        <label>Password</label>
        <input type="password" name="password" required placeholder="agent123">
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Sign In</button>
            <a class="btn btn-secondary" href="register.php">Register</a>
        </div>
    </form>
    <p class="hint">Demo: agent@election.local / agent123</p>
</div>
<?php page_footer(); ?>
