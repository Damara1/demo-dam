<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('/agent/index.php');
}

$units = db()->query("SELECT pu.id, pu.code, pu.name, w.name AS ward
    FROM polling_units pu
    JOIN wards w ON w.id = pu.ward_id
    WHERE pu.id NOT IN (SELECT polling_unit_id FROM users WHERE role='agent' AND polling_unit_id IS NOT NULL AND status IN ('active','pending'))
    ORDER BY pu.code")->fetchAll();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';
    $puId = (int) ($_POST['polling_unit_id'] ?? 0);

    if ($fullName === '') $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if ($puId <= 0) $errors[] = 'Select a polling unit.';

    if (!$errors) {
        $check = db()->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'Email is already registered.';
        }
    }

    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO users (full_name, email, phone, password_hash, role, status, polling_unit_id) VALUES (?, ?, ?, ?, "agent", "pending", ?)');
        $stmt->execute([$fullName, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $puId]);
        log_activity((int) db()->lastInsertId(), 'register', 'Agent registration submitted');
        flash('success', 'Registration submitted. An administrator will activate your account.');
        redirect('/login.php');
    }
}

$pageTitle = 'Agent Registration';
$navContext = 'public';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="auth-card" style="width:min(640px,100%)">
        <h1>Agent Registration</h1>
        <p class="muted">Register as a field agent assigned to one polling unit. Accounts require admin approval.</p>
        <?php foreach ($errors as $err): ?>
            <div class="alert alert-error"><?= e($err) ?></div>
        <?php endforeach; ?>
        <form method="post" class="form-grid" style="margin-top:1rem">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="form-group">
                <label for="full_name">Full name</label>
                <input type="text" name="full_name" id="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="tel" name="phone" id="phone" value="<?= e($_POST['phone'] ?? '') ?>">
            </div>
            <div class="form-group full">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" required value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" required>
            </div>
            <div class="form-group">
                <label for="password_confirm">Confirm password</label>
                <input type="password" name="password_confirm" id="password_confirm" required>
            </div>
            <div class="form-group full">
                <label for="polling_unit_id">Polling unit</label>
                <select name="polling_unit_id" id="polling_unit_id" required>
                    <option value="">Select unit</option>
                    <?php foreach ($units as $u): ?>
                        <option value="<?= (int)$u['id'] ?>" <?= ((int)($_POST['polling_unit_id'] ?? 0) === (int)$u['id']) ? 'selected' : '' ?>>
                            <?= e($u['code'] . ' — ' . $u['name'] . ' (' . $u['ward'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!$units): ?><p class="help">All polling units currently have pending or active agents.</p><?php endif; ?>
            </div>
            <div class="form-group full">
                <button class="btn btn-primary" type="submit" <?= $units ? '' : 'disabled' ?>>Submit Registration</button>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
