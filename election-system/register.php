<?php
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . appUrl(isAdmin() ? 'admin/index.php' : 'agent/index.php'));
    exit;
}

$db = getDB();
$units = $db->query('SELECT pu.id, pu.code, pu.name, w.name AS ward_name, l.name AS lga_name
    FROM polling_units pu
    JOIN wards w ON w.id = pu.ward_id
    JOIN lgas l ON l.id = w.lga_id
    ORDER BY l.name, pu.name')->fetch_all(MYSQLI_ASSOC);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $pu_id = (int)($_POST['polling_unit_id'] ?? 0);

    if ($full_name === '' || $email === '' || $phone === '' || $username === '' || $password === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif ($pu_id <= 0) {
        $error = 'Select your assigned polling unit.';
    } else {
        $check = $db->prepare('SELECT id FROM agents WHERE email = ? OR username = ? LIMIT 1');
        $check->bind_param('ss', $email, $username);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $error = 'Email or username already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare('INSERT INTO agents (full_name, email, phone, username, password, polling_unit_id, status) VALUES (?, ?, ?, ?, ?, ?, "pending")');
            $stmt->bind_param('sssssi', $full_name, $email, $phone, $username, $hash, $pu_id);
            $stmt->execute();
            $success = 'Registration submitted. An administrator must approve your account before you can log in.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agent Registration · <?= e(APP_SHORT) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Instrument+Serif&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(appUrl('assets/css/style.css')) ?>">
</head>
<body>
<div class="auth-shell">
    <section class="auth-hero">
        <div class="auth-hero-content">
            <span class="eyebrow">Field Agent Onboarding</span>
            <h1>Register to upload polling unit results</h1>
            <p>Provide your details and assigned unit. Access is granted after admin approval.</p>
        </div>
    </section>
    <section class="auth-panel">
        <div class="auth-card" style="max-width:520px">
            <h2>Agent Registration</h2>
            <p class="sub">Create your field account.</p>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
            <?php if (!$success): ?>
            <form method="post">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" required value="<?= e($_POST['phone'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required value="<?= e($_POST['username'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Assigned Polling Unit</label>
                    <select name="polling_unit_id" required>
                        <option value="">— Select —</option>
                        <?php foreach ($units as $u): ?>
                            <option value="<?= (int)$u['id'] ?>" <?= ((int)($_POST['polling_unit_id'] ?? 0) === (int)$u['id']) ? 'selected' : '' ?>>
                                <?= e($u['code'] . ' — ' . $u['name'] . ' (' . $u['lga_name'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                </div>
                <button class="btn btn-primary btn-block" type="submit">Submit Registration</button>
            </form>
            <?php endif; ?>
            <div class="auth-links">
                Already registered? <a href="<?= e(appUrl('login.php')) ?>">Login</a>
            </div>
        </div>
    </section>
</div>
</body>
</html>
