<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

$user = current_user();
if (!$user || $user['role'] !== 'admin' || $user['status'] !== 'active') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$election = active_election();
$electionId = $election['id'] ?? 0;

$stmt = db()->prepare('SELECT pu.id, pu.code, pu.name, pu.latitude, pu.longitude, pu.radius_meters,
        r.status AS result_status, r.total_votes_cast, r.location_verified, r.latitude AS result_lat, r.longitude AS result_lng
    FROM polling_units pu
    LEFT JOIN results r ON r.polling_unit_id = pu.id AND r.election_id = ?
    ORDER BY pu.code');
$stmt->execute([$electionId]);
$units = $stmt->fetchAll();

$summary = ['submitted' => 0, 'verified' => 0, 'pending' => 0, 'awaiting' => 0];
foreach ($units as $u) {
    if (!$u['result_status']) {
        $summary['awaiting']++;
    } else {
        $summary['submitted']++;
        if (in_array($u['result_status'], ['verified', 'collated'], true)) $summary['verified']++;
        if ($u['result_status'] === 'pending') $summary['pending']++;
    }
}

echo json_encode(['units' => $units, 'summary' => $summary]);
