<?php
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();
header('Content-Type: application/json');
header('Cache-Control: no-store');

$db = getDB();
$totalUnits = (int)$db->query('SELECT COUNT(*) c FROM polling_units')->fetch_assoc()['c'];
$agg = $db->query('SELECT COUNT(*) reported_units,
    COALESCE(SUM(accredited_voters),0) total_accredited,
    COALESCE(SUM(total_votes_cast),0) total_votes_cast,
    COALESCE(SUM(rejected_votes),0) total_rejected
    FROM results')->fetch_assoc();

$candidates = $db->query('SELECT c.full_name, p.acronym, p.color, COALESCE(SUM(rv.votes),0) AS votes
    FROM candidates c
    JOIN parties p ON p.id = c.party_id
    LEFT JOIN result_votes rv ON rv.candidate_id = c.id
    GROUP BY c.id
    ORDER BY votes DESC')->fetch_all(MYSQLI_ASSOC);

$coverage = $totalUnits > 0 ? round(((int)$agg['reported_units'] / $totalUnits) * 100, 1) : 0;

echo json_encode([
    'total_units' => $totalUnits,
    'reported_units' => (int)$agg['reported_units'],
    'total_accredited' => (int)$agg['total_accredited'],
    'total_votes_cast' => (int)$agg['total_votes_cast'],
    'total_rejected' => (int)$agg['total_rejected'],
    'coverage_pct' => $coverage,
    'candidates' => array_map(function ($c) {
        return [
            'full_name' => $c['full_name'],
            'acronym' => $c['acronym'],
            'color' => $c['color'],
            'votes' => (int)$c['votes'],
        ];
    }, $candidates),
    'server_time' => date('c'),
]);
