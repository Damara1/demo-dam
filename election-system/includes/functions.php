<?php
/**
 * Shared helpers for Election Result Collection & Monitoring System
 */
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function is_agent_logged_in(): bool
{
    return !empty($_SESSION['agent_id']);
}

function require_admin(): void
{
    if (!is_admin_logged_in()) {
        redirect('../admin/login.php');
    }
}

function require_agent(): void
{
    if (!is_agent_logged_in()) {
        redirect('../agent/login.php');
    }
}

function current_election(PDO $db): ?array
{
    $stmt = $db->query("SELECT * FROM elections WHERE status = 'active' ORDER BY id DESC LIMIT 1");
    $row = $stmt->fetch();
    if ($row) {
        return $row;
    }
    $stmt = $db->query("SELECT * FROM elections ORDER BY id DESC LIMIT 1");
    return $stmt->fetch() ?: null;
}

function haversine_meters(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $earth = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
    return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function save_upload(array $file, string $prefix = 'sheet'): ?string
{
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] <= 0) {
        return null;
    }
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg', 'application/pdf'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, $allowed, true)) {
        throw new RuntimeException('Invalid file type. Use JPG, PNG, WEBP or PDF.');
    }
    if ($file['size'] > MAX_UPLOAD_MB * 1024 * 1024) {
        throw new RuntimeException('File too large. Max ' . MAX_UPLOAD_MB . 'MB.');
    }
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0777, true);
    }
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'jpg';
    $name = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        throw new RuntimeException('Failed to save uploaded file.');
    }
    return $name;
}

function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function format_datetime(?string $dt): string
{
    if (!$dt) {
        return '—';
    }
    return date('d M Y, h:i:s A', strtotime($dt));
}

function status_badge(string $status): string
{
    $map = [
        'pending'   => 'badge-warn',
        'approved'  => 'badge-ok',
        'rejected'  => 'badge-danger',
        'suspended' => 'badge-danger',
        'submitted' => 'badge-info',
        'verified'  => 'badge-ok',
        'flagged'   => 'badge-warn',
        'upcoming'  => 'badge-info',
        'active'    => 'badge-ok',
        'closed'    => 'badge-muted',
    ];
    $cls = $map[$status] ?? 'badge-muted';
    return '<span class="badge ' . $cls . '">' . e(ucfirst($status)) . '</span>';
}
