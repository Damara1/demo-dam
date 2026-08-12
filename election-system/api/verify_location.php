<?php
require_once __DIR__ . '/../includes/functions.php';

if (!is_agent_logged_in()) {
    json_response(['error' => 'Unauthorized'], 401);
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$lat = isset($input['latitude']) ? (float) $input['latitude'] : null;
$lng = isset($input['longitude']) ? (float) $input['longitude'] : null;

if ($lat === null || $lng === null) {
    json_response(['error' => 'Latitude and longitude required'], 400);
}

$db = getDB();
$stmt = $db->prepare('SELECT pu.latitude, pu.longitude, pu.name, pu.code
    FROM agents a JOIN polling_units pu ON pu.id = a.polling_unit_id WHERE a.id = ?');
$stmt->execute([(int) $_SESSION['agent_id']]);
$pu = $stmt->fetch();
if (!$pu) {
    json_response(['error' => 'No polling unit assigned'], 400);
}

$distance = haversine_meters((float)$pu['latitude'], (float)$pu['longitude'], $lat, $lng);
$verified = $distance <= LOCATION_TOLERANCE_METERS;

json_response([
    'verified' => $verified,
    'distance_meters' => round($distance, 2),
    'tolerance' => LOCATION_TOLERANCE_METERS,
    'polling_unit' => ['code' => $pu['code'], 'name' => $pu['name'], 'lat' => $pu['latitude'], 'lng' => $pu['longitude']],
    'your_position' => ['lat' => $lat, 'lng' => $lng],
]);
