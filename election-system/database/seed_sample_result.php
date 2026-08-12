<?php
/**
 * Seed a sample submitted result for demo / testing
 */
require_once __DIR__ . '/../config/database.php';

$db = getDB();
$electionId = (int) $db->query("SELECT id FROM elections WHERE status='active' ORDER BY id DESC LIMIT 1")->fetchColumn();
$agent = $db->query("SELECT id, polling_unit_id FROM agents WHERE email='agent@election.local'")->fetch();

$check = $db->prepare('SELECT id FROM results WHERE election_id=? AND polling_unit_id=?');
$check->execute([$electionId, $agent['polling_unit_id']]);
if ($check->fetch()) {
    echo "Sample result already exists.\n";
    exit(0);
}

// Create a tiny placeholder image
$img = imagecreatetruecolor(640, 400);
$bg = imagecolorallocate($img, 245, 248, 245);
$fg = imagecolorallocate($img, 27, 67, 50);
imagefilledrectangle($img, 0, 0, 640, 400, $bg);
imagestring($img, 5, 180, 180, 'SAMPLE RESULT SHEET', $fg);
$path = __DIR__ . '/../assets/uploads/result_sample_demo.jpg';
imagejpeg($img, $path, 85);
imagedestroy($img);

$pu = $db->prepare('SELECT latitude, longitude FROM polling_units WHERE id=?');
$pu->execute([$agent['polling_unit_id']]);
$coords = $pu->fetch();

$db->beginTransaction();
$ins = $db->prepare("INSERT INTO results
 (election_id, polling_unit_id, agent_id, accredited_voters, total_votes_cast, rejected_votes,
  result_sheet, latitude, longitude, location_verified, distance_meters, status, submitted_at)
 VALUES (?,?,?,?,?,?,?,?,?,1,12.5,'submitted',NOW())");
$ins->execute([
    $electionId, $agent['polling_unit_id'], $agent['id'],
    620, 598, 12, 'result_sample_demo.jpg',
    $coords['latitude'], $coords['longitude']
]);
$rid = (int) $db->lastInsertId();
$cands = $db->query("SELECT id FROM candidates WHERE election_id=$electionId ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
$votes = [210, 185, 140, 51]; // sum 586 + 12 rejected = 598
$iv = $db->prepare('INSERT INTO result_candidates (result_id, candidate_id, votes) VALUES (?,?,?)');
foreach ($cands as $i => $cid) {
    $iv->execute([$rid, $cid, $votes[$i] ?? 0]);
}
$db->commit();
echo "Sample result inserted (id=$rid).\n";
