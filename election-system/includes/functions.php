<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function isLoggedIn(): bool {
    return isset($_SESSION['user_id'], $_SESSION['user_type']);
}

function isAdmin(): bool {
    return isLoggedIn() && $_SESSION['user_type'] === 'admin';
}

function isAgent(): bool {
    return isLoggedIn() && $_SESSION['user_type'] === 'agent';
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . appUrl('login.php'));
        exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . appUrl('login.php'));
        exit;
    }
}

function requireAgent(): void {
    requireLogin();
    if (!isAgent()) {
        header('Location: ' . appUrl('login.php'));
        exit;
    }
}

function appUrl(string $path = ''): string {
    // Detect base URL relative to project root
    static $base = null;
    if ($base === null) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        // Find election-system root from common entry points
        if (preg_match('#^(.*?/election-system)(?:/|$)#', $script, $m)) {
            $base = $m[1];
        } else {
            $dir = dirname($script);
            $parent = dirname($dir);
            $grand = dirname($parent);
            if (basename($dir) === 'api' && basename($parent) === 'admin') {
                $base = $grand;
            } elseif (in_array(basename($dir), ['admin', 'agent'], true)) {
                $base = $parent;
            } else {
                $base = $dir;
            }
        }
        $base = rtrim(str_replace('\\', '/', (string)$base), '/');
        if ($base === '.' || $base === '/') {
            $base = '';
        }
    }
    $path = ltrim($path, '/');
    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $path;
}

function currentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    $db = getDB();
    $id = (int)$_SESSION['user_id'];
    if (isAdmin()) {
        $stmt = $db->prepare('SELECT id, full_name, email, username FROM admins WHERE id = ?');
    } else {
        $stmt = $db->prepare('SELECT a.*, pu.name AS polling_unit_name, pu.code AS polling_unit_code
            FROM agents a LEFT JOIN polling_units pu ON pu.id = a.polling_unit_id WHERE a.id = ?');
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result ?: null;
}

function logActivity(string $userType, int $userId, string $action, string $details = ''): void {
    $db = getDB();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $stmt = $db->prepare('INSERT INTO activity_logs (user_type, user_id, action, details, ip_address) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('sisss', $userType, $userId, $action, $details, $ip);
    $stmt->execute();
}

function flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function e(?string $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float {
    $earth = 6371000; // meters
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
    return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function formatNumber($n): string {
    return number_format((float)$n);
}

function statusBadge(string $status): string {
    $map = [
        'pending' => 'badge-warning',
        'approved' => 'badge-success',
        'rejected' => 'badge-danger',
        'suspended' => 'badge-danger',
        'submitted' => 'badge-info',
        'verified' => 'badge-success',
        'flagged' => 'badge-danger',
        'collated' => 'badge-primary',
        'open' => 'badge-success',
        'closed' => 'badge-muted',
    ];
    $cls = $map[$status] ?? 'badge-muted';
    return '<span class="badge ' . $cls . '">' . e(ucfirst($status)) . '</span>';
}
