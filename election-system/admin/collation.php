<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_admin();
$db = getDB();
$election = current_election($db);
$electionId = (int) ($election['id'] ?? 0);

$national = $db->prepare("SELECT c.id, c.full_name, p.acronym, p.color, COALESCE(SUM(rc.votes),0) AS votes
    FROM candidates c
    JOIN parties p ON p.id = c.party_id
    LEFT JOIN result_candidates rc ON rc.candidate_id = c.id
    LEFT JOIN results r ON r.id = rc.result_id AND r.election_id = ? AND r.status = 'verified'
    WHERE c.election_id = ?
    GROUP BY c.id ORDER BY votes DESC");
$national->execute([$electionId, $electionId]);
$natRows = $national->fetchAll();
$natTotal = array_sum(array_map(fn($r) => (int)$r['votes'], $natRows)) ?: 1;

$byLga = $db->prepare("SELECT s.name AS state_name, l.name AS lga_name,
        COUNT(DISTINCT pu.id) AS total_pus,
        COUNT(DISTINCT r.id) AS reported,
        SUM(CASE WHEN r.status='verified' THEN 1 ELSE 0 END) AS verified_count,
        COALESCE(SUM(r.accredited_voters),0) AS accredited,
        COALESCE(SUM(r.total_votes_cast),0) AS cast_votes,
        COALESCE(SUM(r.rejected_votes),0) AS rejected
    FROM lgas l
    JOIN states s ON s.id = l.state_id
    JOIN wards w ON w.lga_id = l.id
    JOIN polling_units pu ON pu.ward_id = w.id
    LEFT JOIN results r ON r.polling_unit_id = pu.id AND r.election_id = ?
    GROUP BY l.id
    ORDER BY s.name, l.name");
$byLga->execute([$electionId]);
$lgaRows = $byLga->fetchAll();

$summary = $db->prepare("SELECT
    COUNT(*) AS total_results,
    SUM(CASE WHEN status='verified' THEN 1 ELSE 0 END) AS verified,
    COALESCE(SUM(accredited_voters),0) AS accredited,
    COALESCE(SUM(total_votes_cast),0) AS cast_votes,
    COALESCE(SUM(rejected_votes),0) AS rejected
    FROM results WHERE election_id = ?");
$summary->execute([$electionId]);
$sum = $summary->fetch();

page_header('Final Collation', 'admin', 'collation');
?>
<div class="page-title">
    <div>
        <h1>Final Collation</h1>
        <p>Aggregated from <strong>verified</strong> polling-unit results only · <?= e($election['title'] ?? '') ?></p>
    </div>
    <button class="btn btn-secondary" onclick="window.print()">Print / Export</button>
</div>

<div class="grid grid-4" style="margin-bottom:1rem">
    <div class="card stat-card"><strong><?= (int)$sum['verified'] ?></strong><span>Verified PUs</span></div>
    <div class="card stat-card"><strong><?= number_format((int)$sum['accredited']) ?></strong><span>Accredited Voters</span></div>
    <div class="card stat-card"><strong><?= number_format((int)$sum['cast_votes']) ?></strong><span>Total Votes Cast</span></div>
    <div class="card stat-card"><strong><?= number_format((int)$sum['rejected']) ?></strong><span>Rejected / Invalid</span></div>
</div>

<div class="card" style="margin-bottom:1rem">
    <h2>National Candidate Collation</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Candidate</th><th>Party</th><th>Votes</th><th>%</th></tr></thead>
            <tbody>
            <?php foreach ($natRows as $i => $c):
                $pct = round(((int)$c['votes'] / $natTotal) * 100, 2); ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><strong><?= e($c['full_name']) ?></strong></td>
                    <td><span class="party-dot" style="background:<?= e($c['color']) ?>"></span><?= e($c['acronym']) ?></td>
                    <td><?= number_format((int)$c['votes']) ?></td>
                    <td><?= $pct ?>%</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2>Collation by LGA</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>State</th><th>LGA</th><th>PUs</th><th>Reported</th><th>Verified</th><th>Accredited</th><th>Cast</th><th>Rejected</th></tr></thead>
            <tbody>
            <?php foreach ($lgaRows as $row): ?>
                <tr>
                    <td><?= e($row['state_name']) ?></td>
                    <td><?= e($row['lga_name']) ?></td>
                    <td><?= (int)$row['total_pus'] ?></td>
                    <td><?= (int)$row['reported'] ?></td>
                    <td><?= (int)$row['verified_count'] ?></td>
                    <td><?= number_format((int)$row['accredited']) ?></td>
                    <td><?= number_format((int)$row['cast_votes']) ?></td>
                    <td><?= number_format((int)$row['rejected']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php page_footer(); ?>
