<?php
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();
header('Content-Type: application/json');
header('Cache-Control: no-store');

$db = getDB();
$rows = $db->query('SELECT pu.id, pu.code, pu.name, pu.latitude, pu.longitude,
    r.id AS result_id, r.status, r.total_votes_cast, r.location_verified
    FROM polling_units pu
    LEFT JOIN results r ON r.polling_unit_id = pu.id
    WHERE pu.latitude IS NOT NULL AND pu.longitude IS NOT NULL')->fetch_all(MYSQLI_ASSOC);

echo json_encode(['units' => $rows]);
