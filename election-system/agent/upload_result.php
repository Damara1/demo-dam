<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_agent();

$db = getDB();
$agentId = (int) $_SESSION['agent_id'];
$election = current_election($db);
if (!$election) {
    flash('error', 'No active election.');
    redirect('dashboard.php');
}

$stmt = $db->prepare('SELECT a.*, pu.name AS pu_name, pu.code, pu.latitude AS pu_lat, pu.longitude AS pu_lng, pu.registered_voters
    FROM agents a JOIN polling_units pu ON pu.id = a.polling_unit_id WHERE a.id = ?');
$stmt->execute([$agentId]);
$agent = $stmt->fetch();
if (!$agent) {
    flash('error', 'You must be assigned to a polling unit before uploading.');
    redirect('dashboard.php');
}

$exists = $db->prepare('SELECT id FROM results WHERE election_id=? AND polling_unit_id=?');
$exists->execute([$election['id'], $agent['polling_unit_id']]);
if ($exists->fetch()) {
    flash('error', 'A result for this polling unit has already been submitted.');
    redirect('dashboard.php');
}

$candStmt = $db->prepare('SELECT c.id, c.full_name, p.acronym, p.color FROM candidates c JOIN parties p ON p.id = c.party_id WHERE c.election_id = ? ORDER BY p.acronym');
$candStmt->execute([$election['id']]);
$candidates = $candStmt->fetchAll();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $accredited = (int) ($_POST['accredited_voters'] ?? 0);
        $cast = (int) ($_POST['total_votes_cast'] ?? 0);
        $rejected = (int) ($_POST['rejected_votes'] ?? 0);
        $lat = $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null;
        $lng = $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null;
        $votes = $_POST['votes'] ?? [];

        if ($accredited < 0 || $cast < 0 || $rejected < 0) {
            throw new RuntimeException('Vote counts cannot be negative.');
        }
        if ($cast > $accredited) {
            throw new RuntimeException('Total votes cast cannot exceed accredited voters.');
        }

        $candidateVotes = [];
        $sumVotes = 0;
        foreach ($candidates as $c) {
            $v = (int) ($votes[$c['id']] ?? 0);
            if ($v < 0) {
                throw new RuntimeException('Invalid candidate votes.');
            }
            $candidateVotes[$c['id']] = $v;
            $sumVotes += $v;
        }
        if ($sumVotes + $rejected !== $cast) {
            throw new RuntimeException("Candidate votes ($sumVotes) + rejected ($rejected) must equal total votes cast ($cast).");
        }

        $sheet = null;
        if (!empty($_FILES['result_sheet']['name'])) {
            $sheet = save_upload($_FILES['result_sheet'], 'result');
        } else {
            throw new RuntimeException('Please upload a photo/scan of the official result sheet.');
        }

        $distance = null;
        $locOk = 0;
        if ($lat !== null && $lng !== null) {
            $distance = haversine_meters((float)$agent['pu_lat'], (float)$agent['pu_lng'], $lat, $lng);
            $locOk = $distance <= LOCATION_TOLERANCE_METERS ? 1 : 0;
        }

        $submittedAt = date('Y-m-d H:i:s');
        $db->beginTransaction();
        $ins = $db->prepare('INSERT INTO results
            (election_id, polling_unit_id, agent_id, accredited_voters, total_votes_cast, rejected_votes,
             result_sheet, latitude, longitude, location_verified, distance_meters, status, submitted_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,\'submitted\',?)');
        $ins->execute([
            $election['id'], $agent['polling_unit_id'], $agentId,
            $accredited, $cast, $rejected, $sheet, $lat, $lng, $locOk, $distance, $submittedAt
        ]);
        $resultId = (int) $db->lastInsertId();
        $insVote = $db->prepare('INSERT INTO result_candidates (result_id, candidate_id, votes) VALUES (?,?,?)');
        foreach ($candidateVotes as $cid => $v) {
            $insVote->execute([$resultId, $cid, $v]);
        }
        $db->commit();

        $msg = 'Result submitted successfully at ' . format_datetime($submittedAt) . '.';
        if ($lat === null) {
            $msg .= ' Warning: GPS coordinates were not captured.';
        } elseif (!$locOk) {
            $msg .= ' Warning: Your location is ' . number_format((float)$distance, 0) . 'm from the polling unit (tolerance ' . LOCATION_TOLERANCE_METERS . 'm).';
        }
        flash('success', $msg);
        redirect('dashboard.php');
    } catch (Throwable $ex) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $error = $ex->getMessage();
    }
}

page_header('Upload Result', 'agent', 'upload');
?>
<div class="page-title">
    <div>
        <h1>Upload Polling Unit Result</h1>
        <p><?= e($agent['code']) ?> · <?= e($agent['pu_name']) ?> · Registered voters: <?= number_format((int)$agent['registered_voters']) ?></p>
    </div>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card" id="result-form">
    <h2>1. Candidate Results</h2>
    <div class="candidate-votes">
        <?php foreach ($candidates as $c): ?>
            <div class="candidate-row">
                <div><span class="party-dot" style="background:<?= e($c['color']) ?>"></span>
                    <strong><?= e($c['full_name']) ?></strong>
                    <span class="muted">(<?= e($c['acronym']) ?>)</span>
                </div>
                <input type="number" name="votes[<?= (int)$c['id'] ?>]" min="0" value="<?= e($_POST['votes'][$c['id']] ?? '0') ?>" required>
            </div>
        <?php endforeach; ?>
    </div>

    <h2 style="margin-top:1.5rem">2. Turnout Figures</h2>
    <div class="form-row">
        <div>
            <label>Accredited Voters</label>
            <input type="number" name="accredited_voters" min="0" required value="<?= e($_POST['accredited_voters'] ?? '') ?>">
        </div>
        <div>
            <label>Total Votes Cast</label>
            <input type="number" name="total_votes_cast" min="0" required value="<?= e($_POST['total_votes_cast'] ?? '') ?>">
        </div>
    </div>
    <label>Rejected / Invalid Votes</label>
    <input type="number" name="rejected_votes" min="0" required value="<?= e($_POST['rejected_votes'] ?? '0') ?>">
    <p class="hint">Validation: sum of candidate votes + rejected votes must equal total votes cast.</p>

    <h2 style="margin-top:1.5rem">3. Official Result Sheet</h2>
    <label>Photo / Scan (JPG, PNG, WEBP or PDF)</label>
    <input type="file" name="result_sheet" accept="image/*,.pdf" required>

    <h2 style="margin-top:1.5rem">4. Location Verification</h2>
    <p class="muted">Your GPS will be captured and checked against the polling unit coordinates (within <?= LOCATION_TOLERANCE_METERS ?> meters).</p>
    <div class="form-row">
        <div><label>Latitude</label><input type="text" name="latitude" id="latitude" readonly placeholder="Detecting…"></div>
        <div><label>Longitude</label><input type="text" name="longitude" id="longitude" readonly placeholder="Detecting…"></div>
    </div>
    <p id="geo-status" class="hint">Requesting device location…</p>
    <button type="button" class="btn btn-secondary btn-sm" id="btn-geo">Retry GPS</button>

    <input type="hidden" name="submitted_client_time" id="submitted_client_time">
    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Submit Result</button>
        <a class="btn btn-secondary" href="dashboard.php">Cancel</a>
    </div>
    <p class="hint">Exact server submission time will be recorded when you submit.</p>
</form>
<?php page_footer(['assets/js/upload.js']); ?>
