<?php
require_once __DIR__ . '/../includes/functions.php';

if (!is_admin_logged_in()) {
    json_response(['error' => 'Unauthorized'], 401);
}

$db = getDB();
$election = current_election($db);
$electionId = (int) ($election['id'] ?? 0);

$totalUnits = (int) $db->query('SELECT COUNT(*) FROM polling_units')->fetchColumn();

$st = $db->prepare('SELECT COUNT(*) FROM results WHERE election_id = ?');
$st->execute([$electionId]);
$reported = (int) $st->fetchColumn();

$st = $db->prepare("SELECT COUNT(*) FROM results WHERE election_id = ? AND status = 'verified'");
$st->execute([$electionId]);
$verified = (int) $st->fetchColumn();

$st = $db->prepare("SELECT COUNT(*) FROM results WHERE election_id = ? AND location_verified = 1");
$st->execute([$electionId]);
$locOk = (int) $st->fetchColumn();

$totals = $db->prepare("SELECT c.full_name, p.acronym, p.color, COALESCE(SUM(rc.votes),0) AS votes
    FROM candidates c
    JOIN parties p ON p.id = c.party_id
    LEFT JOIN result_candidates rc ON rc.candidate_id = c.id
    LEFT JOIN results r ON r.id = rc.result_id AND r.election_id = ? AND r.status IN ('submitted','verified')
    WHERE c.election_id = ?
    GROUP BY c.id ORDER BY votes DESC");
$totals->execute([$electionId, $electionId]);
$candidates = $totals->fetchAll();

$recent = $db->prepare("SELECT r.submitted_at, r.status, r.location_verified, pu.name AS pu_name, pu.code, a.full_name AS agent_name
    FROM results r
    JOIN polling_units pu ON pu.id = r.polling_unit_id
    JOIN agents a ON a.id = r.agent_id
    WHERE r.election_id = ?
    ORDER BY r.submitted_at DESC LIMIT 8");
$recent->execute([$electionId]);
$recentRows = $recent->fetchAll();

json_response([
    'server_time' => date('c'),
    'total_units' => $totalUnits,
    'reported' => $reported,
    'verified' => $verified,
    'location_ok' => $locOk,
    'percent' => $totalUnits > 0 ? round(($reported / $totalUnits) * 100, 1) : 0,
    'candidates' => $candidates,
    'recent' => array_map(function ($r) {
        $r['submitted_at_fmt'] = format_datetime($r['submitted_at']);
        return $r;
    }, $recentRows),
]);
