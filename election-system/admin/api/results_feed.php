<?php
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();
header('Content-Type: application/json');
header('Cache-Control: no-store');

$db = getDB();
$rows = $db->query('SELECT r.id, r.total_votes_cast, r.status, r.location_verified, r.submitted_at,
    pu.name AS polling_unit, pu.code, a.full_name AS agent
    FROM results r
    JOIN polling_units pu ON pu.id = r.polling_unit_id
    JOIN agents a ON a.id = r.agent_id
    ORDER BY r.submitted_at DESC
    LIMIT 15')->fetch_all(MYSQLI_ASSOC);

$items = array_map(function ($r) {
    return [
        'id' => (int)$r['id'],
        'polling_unit' => $r['code'] . ' — ' . $r['polling_unit'],
        'agent' => $r['agent'],
        'total_votes_cast' => (int)$r['total_votes_cast'],
        'status' => $r['status'],
        'location_verified' => (int)$r['location_verified'],
        'submitted_at' => date('M j, H:i:s', strtotime($r['submitted_at'])),
    ];
}, $rows);

echo json_encode(['items' => $items]);
