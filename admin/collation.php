<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = require_login('admin');

$election = active_election();
$electionId = $election['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'finalize') {
        db()->prepare("UPDATE results SET status = 'collated' WHERE election_id = ? AND status = 'verified'")->execute([$electionId]);
        db()->prepare("UPDATE elections SET status = 'collated' WHERE id = ?")->execute([$electionId]);
        log_activity((int)$admin['id'], 'finalize_collation', 'Election collation finalized');
        flash('success', 'Final collation locked for verified results.');
        redirect('/admin/collation.php');
    }
}

$totalUnits = (int) db()->query('SELECT COUNT(*) FROM polling_units')->fetchColumn();
$counts = db()->prepare("SELECT
    SUM(status IN ('verified','collated')) AS verified_count,
    SUM(status = 'pending') AS pending_count,
    SUM(status = 'rejected') AS rejected_count,
    COUNT(*) AS submitted_count,
    COALESCE(SUM(CASE WHEN status != 'rejected' THEN accredited_voters END),0) AS accredited,
    COALESCE(SUM(CASE WHEN status != 'rejected' THEN total_votes_cast END),0) AS cast_votes,
    COALESCE(SUM(CASE WHEN status != 'rejected' THEN rejected_votes END),0) AS invalid_votes
    FROM results WHERE election_id = ?");
$counts->execute([$electionId]);
$c = $counts->fetch();

$byLga = db()->prepare("SELECT s.name AS state_name, l.name AS lga_name,
        COUNT(DISTINCT pu.id) AS units,
        COUNT(r.id) AS submitted,
        SUM(r.status IN ('verified','collated')) AS verified,
        COALESCE(SUM(CASE WHEN r.status != 'rejected' THEN r.total_votes_cast END),0) AS votes
    FROM polling_units pu
    JOIN wards w ON w.id = pu.ward_id
    JOIN lgas l ON l.id = w.lga_id
    JOIN states s ON s.id = l.state_id
    LEFT JOIN results r ON r.polling_unit_id = pu.id AND r.election_id = ?
    GROUP BY l.id
    ORDER BY s.name, l.name");
$byLga->execute([$electionId]);
$lgaRows = $byLga->fetchAll();

$candStmt = db()->prepare('SELECT c.full_name, c.party_name, c.party_abbrev, c.color_hex,
        COALESCE(SUM(CASE WHEN r.status IN ("verified","collated") THEN rv.votes END),0) AS verified_votes,
        COALESCE(SUM(CASE WHEN r.status != "rejected" THEN rv.votes END),0) AS all_votes
    FROM candidates c
    LEFT JOIN result_votes rv ON rv.candidate_id = c.id
    LEFT JOIN results r ON r.id = rv.result_id
    WHERE c.election_id = ?
    GROUP BY c.id
    ORDER BY verified_votes DESC, all_votes DESC');
$candStmt->execute([$electionId]);
$candidates = $candStmt->fetchAll();
$max = max(array_map(fn($x) => (int)$x['verified_votes'], $candidates) ?: [1]);

$pageTitle = 'Final Collation';
$navContext = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1 class="page-title">Final Collation</h1>
        <p class="page-sub"><?= e($election['title'] ?? '') ?> · <?= status_badge($election['status'] ?? 'closed') ?></p>
    </div>
    <?php if (($election['status'] ?? '') !== 'collated'): ?>
    <form method="post" onsubmit="return confirm('Finalize collation for all verified results? This locks the tally.');">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="finalize">
        <button class="btn btn-accent" type="submit" <?= ((int)$c['pending_count'] > 0) ? 'disabled title="Resolve pending results first"' : '' ?>>
            Finalize Collation
        </button>
    </form>
    <?php endif; ?>
</div>

<div class="grid grid-4" style="margin-bottom:1rem">
    <div class="stat-card"><div class="stat-label">Units Reported</div><div class="stat-value"><?= (int)$c['submitted_count'] ?>/<?= $totalUnits ?></div></div>
    <div class="stat-card"><div class="stat-label">Verified</div><div class="stat-value"><?= (int)$c['verified_count'] ?></div></div>
    <div class="stat-card"><div class="stat-label">Accredited Voters</div><div class="stat-value"><?= format_number($c['accredited']) ?></div></div>
    <div class="stat-card"><div class="stat-label">Valid Votes Cast</div><div class="stat-value"><?= format_number($c['cast_votes']) ?></div><div class="stat-meta"><?= format_number($c['invalid_votes']) ?> rejected ballots</div></div>
</div>

<div class="split">
    <section class="panel">
        <div class="panel-head"><h2 class="section-title">Official Candidate Totals (Verified)</h2></div>
        <div class="chart-bars">
            <?php foreach ($candidates as $cand):
                $pct = $max ? round(((int)$cand['verified_votes'] / $max) * 100) : 0;
            ?>
            <div class="bar-row">
                <div class="bar-meta">
                    <span class="party-chip"><span class="party-dot" style="background:<?= e($cand['color_hex']) ?>"></span><?= e($cand['party_abbrev']) ?> — <?= e($cand['full_name']) ?></span>
                    <strong><?= format_number($cand['verified_votes']) ?></strong>
                </div>
                <div class="bar-track"><div class="bar-fill" data-width="<?= $pct ?>" style="background:<?= e($cand['color_hex']) ?>"></div></div>
                <div class="help">Including pending/unverified: <?= format_number($cand['all_votes']) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="panel">
        <div class="panel-head"><h2 class="section-title">Collation by LGA</h2></div>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr><th>State / LGA</th><th>Units</th><th>Submitted</th><th>Verified</th><th>Votes</th></tr>
                </thead>
                <tbody>
                <?php foreach ($lgaRows as $row): ?>
                    <tr>
                        <td><strong><?= e($row['lga_name']) ?></strong><br><span class="muted"><?= e($row['state_name']) ?></span></td>
                        <td><?= (int)$row['units'] ?></td>
                        <td><?= (int)$row['submitted'] ?></td>
                        <td><?= (int)$row['verified'] ?></td>
                        <td><?= format_number($row['votes']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
