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

$totalUnits = (int) db()->query('SELECT COUNT(*) FROM polling_units')->fetchColumn();
$submittedStmt = db()->prepare('SELECT COUNT(*) FROM results WHERE election_id = ?');
$submittedStmt->execute([$electionId]);
$submittedUnits = (int) $submittedStmt->fetchColumn();

$verifiedStmt = db()->prepare("SELECT COUNT(*) FROM results WHERE election_id = ? AND status IN ('verified','collated')");
$verifiedStmt->execute([$electionId]);
$verified = (int) $verifiedStmt->fetchColumn();

$pendingStmt = db()->prepare("SELECT COUNT(*) FROM results WHERE election_id = ? AND status = 'pending'");
$pendingStmt->execute([$electionId]);
$pending = (int) $pendingStmt->fetchColumn();

$sumStmt = db()->prepare('SELECT COALESCE(SUM(total_votes_cast),0), COALESCE(SUM(accredited_voters),0) FROM results WHERE election_id = ? AND status != "rejected"');
$sumStmt->execute([$electionId]);
[$totalVotes, $accredited] = $sumStmt->fetch(PDO::FETCH_NUM);

$candStmt = db()->prepare('SELECT c.full_name, c.party_abbrev, c.color_hex, COALESCE(SUM(rv.votes),0) AS votes
    FROM candidates c
    LEFT JOIN result_votes rv ON rv.candidate_id = c.id
    LEFT JOIN results r ON r.id = rv.result_id AND r.status != "rejected"
    WHERE c.election_id = ?
    GROUP BY c.id
    ORDER BY votes DESC, c.full_name');
$candStmt->execute([$electionId]);
$candidates = $candStmt->fetchAll();

$recentStmt = db()->prepare('SELECT pu.name AS polling_unit, u.full_name AS agent, r.total_votes_cast, r.status, r.submitted_at
    FROM results r
    JOIN polling_units pu ON pu.id = r.polling_unit_id
    JOIN users u ON u.id = r.agent_id
    WHERE r.election_id = ?
    ORDER BY r.submitted_at DESC
    LIMIT 8');
$recentStmt->execute([$electionId]);
$recent = $recentStmt->fetchAll();

foreach ($recent as &$row) {
    $row['submitted_at'] = date('M j, H:i', strtotime($row['submitted_at']));
}
unset($row);

echo json_encode([
    'total_units' => $totalUnits,
    'submitted_units' => $submittedUnits,
    'verified_results' => $verified,
    'pending_results' => $pending,
    'total_votes' => format_number($totalVotes),
    'accredited_voters' => format_number($accredited),
    'coverage_pct' => $totalUnits ? round(($submittedUnits / $totalUnits) * 100) . '%' : '0%',
    'candidates' => $candidates,
    'recent' => $recent,
]);
