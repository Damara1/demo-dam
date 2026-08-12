<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    $u = current_user();
    redirect($u['role'] === 'admin' ? '/admin/index.php' : '/agent/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($email === '' || $password === '') {
        $error = 'Email and password are required.';
    } elseif (login_user($email, $password)) {
        $u = current_user();
        if ($u['status'] === 'pending') {
            logout_user();
            $error = 'Your registration is pending admin approval.';
        } else {
            redirect($u['role'] === 'admin' ? '/admin/index.php' : '/agent/index.php');
        }
    } else {
        $error = 'Invalid email or password.';
    }
}

$pageTitle = 'Login';
$navContext = 'public';
$bodyClass = 'auth-page';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="auth-card">
        <h1>Sign in</h1>
        <p class="muted">Access the admin dashboard or your polling-unit workspace.</p>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="grid" style="gap:1rem;margin-top:1rem">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Login</button>
        </form>
        <p class="muted" style="margin-top:1rem">Demo: <code>admin@election.gov</code> / <code>amina@agent.gov</code> · password <code>password123</code></p>
        <p><a href="<?= e(url('/register.php')) ?>">Need an agent account?</a></p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
