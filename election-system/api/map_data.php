<?php
require_once __DIR__ . '/../includes/functions.php';

if (!is_admin_logged_in()) {
    json_response(['error' => 'Unauthorized'], 401);
}

$db = getDB();
$election = current_election($db);
$electionId = (int) ($election['id'] ?? 0);

$sql = "SELECT pu.id, pu.code, pu.name, pu.latitude, pu.longitude, pu.registered_voters,
        s.name AS state_name, l.name AS lga_name,
        r.id AS result_id, r.status, r.location_verified, r.submitted_at, r.accredited_voters, r.total_votes_cast
    FROM polling_units pu
    JOIN wards w ON w.id = pu.ward_id
    JOIN lgas l ON l.id = w.lga_id
    JOIN states s ON s.id = l.state_id
    LEFT JOIN results r ON r.polling_unit_id = pu.id AND r.election_id = ?
    ORDER BY pu.code";
$stmt = $db->prepare($sql);
$stmt->execute([$electionId]);
$units = $stmt->fetchAll();

$counts = ['none' => 0, 'submitted' => 0, 'verified' => 0, 'flagged' => 0, 'rejected' => 0];
foreach ($units as &$u) {
    if (!$u['result_id']) {
        $u['map_status'] = 'none';
        $counts['none']++;
    } else {
        $status = $u['status'];
        if (!$u['location_verified'] && $status === 'submitted') {
            $u['map_status'] = 'flagged';
        } else {
            $u['map_status'] = $status;
        }
        $counts[$u['map_status']] = ($counts[$u['map_status']] ?? 0) + 1;
    }
    $u['submitted_at_fmt'] = $u['submitted_at'] ? format_datetime($u['submitted_at']) : null;
}
unset($u);

json_response([
    'units' => $units,
    'counts' => $counts,
    'center' => ['lat' => 9.0820, 'lng' => 8.6753],
    'zoom' => 6,
]);
