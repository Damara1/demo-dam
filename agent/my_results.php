<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_login('agent');

$stmt = db()->prepare('SELECT r.*, pu.code AS pu_code, pu.name AS pu_name, e.title AS election_title
    FROM results r
    JOIN polling_units pu ON pu.id = r.polling_unit_id
    JOIN elections e ON e.id = r.election_id
    WHERE r.agent_id = ?
    ORDER BY r.submitted_at DESC');
$stmt->execute([$user['id']]);
$results = $stmt->fetchAll();

$pageTitle = 'My Submissions';
$navContext = 'agent';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1 class="page-title">My Submissions</h1>
        <p class="page-sub">History of results you have filed, with exact submission timestamps.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('/agent/upload_result.php')) ?>">New Upload</a>
</div>

<?php if (!$results): ?>
    <section class="panel"><div class="empty">No submissions yet.</div></section>
<?php endif; ?>

<?php foreach ($results as $r):
    $votesStmt = db()->prepare('SELECT c.full_name, c.party_abbrev, c.color_hex, rv.votes
        FROM result_votes rv JOIN candidates c ON c.id = rv.candidate_id
        WHERE rv.result_id = ? ORDER BY rv.votes DESC');
    $votesStmt->execute([$r['id']]);
    $votes = $votesStmt->fetchAll();
?>
<section class="panel" style="margin-bottom:1rem">
    <div class="panel-head">
        <div>
            <h2 class="section-title"><?= e($r['pu_code'] . ' — ' . $r['pu_name']) ?></h2>
            <p class="muted"><?= e($r['election_title']) ?> · Submitted <?= e(date('Y-m-d H:i:s', strtotime($r['submitted_at']))) ?></p>
        </div>
        <?= status_badge($r['status']) ?>
    </div>
    <div class="grid grid-2">
        <div>
            <p><strong>Accredited:</strong> <?= format_number($r['accredited_voters']) ?></p>
            <p><strong>Votes cast:</strong> <?= format_number($r['total_votes_cast']) ?></p>
            <p><strong>Rejected:</strong> <?= format_number($r['rejected_votes']) ?></p>
            <p><strong>Location:</strong>
                <?php if ($r['latitude']): ?>
                    <?= e($r['latitude'] . ', ' . $r['longitude']) ?>
                    · <?= $r['location_verified'] ? '<span class="ok">Verified</span>' : '<span class="warn">Outside geofence</span>' ?>
                    <?php if ($r['location_distance_m'] !== null): ?>
                        (<?= e(number_format((float)$r['location_distance_m'], 0)) ?>m)
                    <?php endif; ?>
                <?php else: ?>—
                <?php endif; ?>
            </p>
            <?php if ($r['result_sheet_path']): ?>
                <p><a href="<?= e(UPLOAD_URL . '/' . $r['result_sheet_path']) ?>" target="_blank">View result sheet</a></p>
            <?php endif; ?>
            <?php if ($r['admin_notes']): ?>
                <p class="help">Admin notes: <?= e($r['admin_notes']) ?></p>
            <?php endif; ?>
        </div>
        <div class="candidate-votes">
            <?php foreach ($votes as $v): ?>
                <div class="candidate-row">
                    <span class="party-chip"><span class="party-dot" style="background:<?= e($v['color_hex']) ?>"></span><?= e($v['party_abbrev'] . ' — ' . $v['full_name']) ?></span>
                    <strong><?= format_number($v['votes']) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
