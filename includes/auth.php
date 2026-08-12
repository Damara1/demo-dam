<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = null;
    if ($user === null) {
        $stmt = db()->prepare('SELECT u.*, pu.name AS polling_unit_name, pu.code AS polling_unit_code
            FROM users u
            LEFT JOIN polling_units pu ON pu.id = u.polling_unit_id
            WHERE u.id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
        if (!$user) {
            logout_user();
        }
    }
    return $user;
}

function require_login(string $role = ''): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Please log in to continue.');
        redirect('/login.php');
    }
    if ($user['status'] !== 'active') {
        logout_user();
        flash('error', 'Your account is not active. Contact an administrator.');
        redirect('/login.php');
    }
    if ($role && $user['role'] !== $role) {
        flash('error', 'Access denied.');
        redirect($user['role'] === 'admin' ? '/admin/index.php' : '/agent/index.php');
    }
    return $user;
}

function login_user(string $email, string $password): bool
{
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([strtolower(trim($email))]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }
    if ($user['status'] === 'suspended') {
        flash('error', 'Your account has been suspended.');
        return false;
    }
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role'] = $user['role'];
    log_activity((int) $user['id'], 'login', 'User logged in');
    return true;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function redirect(string $path): never
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function log_activity(?int $userId, string $action, string $details = ''): void
{
    $stmt = db()->prepare('INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $action, $details, $_SERVER['REMOTE_ADDR'] ?? null]);
}

function haversine_m(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $R = 6371000;
    $phi1 = deg2rad($lat1);
    $phi2 = deg2rad($lat2);
    $dPhi = deg2rad($lat2 - $lat1);
    $dLambda = deg2rad($lon2 - $lon1);
    $a = sin($dPhi / 2) ** 2 + cos($phi1) * cos($phi2) * sin($dLambda / 2) ** 2;
    return 2 * $R * atan2(sqrt($a), sqrt(1 - $a));
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Invalid security token. Please go back and try again.');
    }
}

function active_election(): ?array
{
    $stmt = db()->query("SELECT * FROM elections WHERE status IN ('ongoing','upcoming') ORDER BY FIELD(status,'ongoing','upcoming'), election_date DESC LIMIT 1");
    return $stmt->fetch() ?: null;
}

function format_number($n): string
{
    return number_format((int) $n);
}

function status_badge(string $status): string
{
    $map = [
        'pending' => 'badge-warn',
        'verified' => 'badge-ok',
        'rejected' => 'badge-danger',
        'collated' => 'badge-info',
        'active' => 'badge-ok',
        'suspended' => 'badge-danger',
        'ongoing' => 'badge-ok',
        'closed' => 'badge-muted',
        'open' => 'badge-info',
        'submitted' => 'badge-ok',
    ];
    $class = $map[$status] ?? 'badge-muted';
    return '<span class="badge ' . $class . '">' . e(ucfirst($status)) . '</span>';
}
