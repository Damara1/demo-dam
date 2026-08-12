<?php
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . appUrl(isAdmin() ? 'admin/index.php' : 'agent/index.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'agent';

    if ($username === '' || $password === '') {
        $error = 'Username and password are required.';
    } else {
        $db = getDB();
        if ($role === 'admin') {
            $stmt = $db->prepare('SELECT * FROM admins WHERE username = ? OR email = ? LIMIT 1');
            $stmt->bind_param('ss', $username, $username);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['user_type'] = 'admin';
                logActivity('admin', (int)$user['id'], 'login', 'Admin logged in');
                header('Location: ' . appUrl('admin/index.php'));
                exit;
            }
            $error = 'Invalid admin credentials.';
        } else {
            $stmt = $db->prepare('SELECT * FROM agents WHERE username = ? OR email = ? LIMIT 1');
            $stmt->bind_param('ss', $username, $username);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] !== 'approved') {
                    $error = 'Your account is ' . $user['status'] . '. Wait for admin approval.';
                } else {
                    $_SESSION['user_id'] = (int)$user['id'];
                    $_SESSION['user_type'] = 'agent';
                    logActivity('agent', (int)$user['id'], 'login', 'Agent logged in');
                    header('Location: ' . appUrl('agent/index.php'));
                    exit;
                }
            } else {
                $error = 'Invalid agent credentials.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login · <?= e(APP_SHORT) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Instrument+Serif&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(appUrl('assets/css/style.css')) ?>">
</head>
<body>
<div class="auth-shell">
    <section class="auth-hero">
        <div class="auth-hero-content">
            <span class="eyebrow"><?= e(APP_SHORT) ?></span>
            <h1>Secure access for admins &amp; field agents</h1>
            <p>Every submission is time-stamped and tied to a polling unit with optional GPS verification.</p>
        </div>
    </section>
    <section class="auth-panel">
        <div class="auth-card">
            <h2>Login</h2>
            <p class="sub">Choose your role and sign in.</p>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="post" autocomplete="off">
                <div class="form-group">
                    <label for="role">Role</label>
                    <select name="role" id="role">
                        <option value="agent" <?= ($_POST['role'] ?? '') === 'admin' ? '' : 'selected' ?>>Field Agent</option>
                        <option value="admin" <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrator</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="username">Username or Email</label>
                    <input type="text" name="username" id="username" required value="<?= e($_POST['username'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" required>
                </div>
                <button class="btn btn-primary btn-block" type="submit">Sign In</button>
            </form>
            <div class="auth-links">
                New agent? <a href="<?= e(appUrl('register.php')) ?>">Register here</a> · <a href="<?= e(appUrl('index.php')) ?>">Home</a>
            </div>
            <div class="demo-box">
                Admin: admin / password<br>
                Agent: agent1 / password
            </div>
        </div>
    </section>
</div>
</body>
</html>
