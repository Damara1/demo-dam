<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_login('agent');

$election = active_election();
if (!$election || $election['status'] !== 'ongoing') {
    flash('error', 'Result upload is only available during an ongoing election.');
    redirect('/agent/index.php');
}

if (!$user['polling_unit_id']) {
    flash('error', 'You are not assigned to a polling unit.');
    redirect('/agent/index.php');
}

$puStmt = db()->prepare('SELECT * FROM polling_units WHERE id = ?');
$puStmt->execute([$user['polling_unit_id']]);
$pu = $puStmt->fetch();

$dup = db()->prepare('SELECT id FROM results WHERE election_id = ? AND polling_unit_id = ?');
$dup->execute([$election['id'], $pu['id']]);
if ($dup->fetch()) {
    flash('error', 'A result has already been submitted for this polling unit.');
    redirect('/agent/my_results.php');
}

$candStmt = db()->prepare('SELECT * FROM candidates WHERE election_id = ? ORDER BY party_abbrev');
$candStmt->execute([$election['id']]);
$candidates = $candStmt->fetchAll();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $accredited = (int) ($_POST['accredited_voters'] ?? 0);
    $totalCast = (int) ($_POST['total_votes_cast'] ?? 0);
    $rejected = (int) ($_POST['rejected_votes'] ?? 0);
    $lat = $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null;
    $lng = $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null;
    $accuracy = $_POST['accuracy_m'] !== '' ? (float) $_POST['accuracy_m'] : null;
    $votes = $_POST['votes'] ?? [];

    if ($accredited < 0 || $totalCast < 0 || $rejected < 0) {
        $errors[] = 'Vote figures cannot be negative.';
    }
    if ($totalCast > $accredited && $accredited > 0) {
        $errors[] = 'Total votes cast cannot exceed accredited voters.';
    }
    if ($rejected > $totalCast && $totalCast > 0) {
        $errors[] = 'Rejected votes cannot exceed total votes cast.';
    }

    $candidateVotes = [];
    $sumCandidate = 0;
    foreach ($candidates as $c) {
        $v = (int) ($votes[$c['id']] ?? 0);
        if ($v < 0) {
            $errors[] = 'Candidate votes cannot be negative.';
            break;
        }
        $candidateVotes[(int)$c['id']] = $v;
        $sumCandidate += $v;
    }

    if ($sumCandidate + $rejected !== $totalCast && !$errors) {
        $errors[] = "Candidate votes ($sumCandidate) + rejected ($rejected) must equal total votes cast ($totalCast).";
    }

    if ($lat === null || $lng === null) {
        $errors[] = 'Location verification is required. Capture GPS before submitting.';
    }

    $sheetPath = null;
    if (empty($_FILES['result_sheet']['name'])) {
        $errors[] = 'Upload a photo/scan of the official result sheet.';
    } else {
        $file = $_FILES['result_sheet'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'File upload failed.';
        } else {
            $maxBytes = MAX_UPLOAD_MB * 1024 * 1024;
            if ($file['size'] > $maxBytes) {
                $errors[] = 'File exceeds ' . MAX_UPLOAD_MB . 'MB limit.';
            }
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'application/pdf' => 'pdf',
            ];
            if (!isset($allowed[$mime])) {
                $errors[] = 'Result sheet must be JPG, PNG, WEBP, or PDF.';
            } else {
                if (!is_dir(UPLOAD_PATH)) {
                    mkdir(UPLOAD_PATH, 0755, true);
                }
                $sheetPath = 'sheet_' . $pu['code'] . '_' . time() . '.' . $allowed[$mime];
                if (!move_uploaded_file($file['tmp_name'], UPLOAD_PATH . '/' . $sheetPath)) {
                    $errors[] = 'Could not save uploaded file.';
                    $sheetPath = null;
                }
            }
        }
    }

    $distance = null;
    $verified = 0;
    if ($lat !== null && $lng !== null && $pu['latitude'] !== null && $pu['longitude'] !== null) {
        $distance = haversine_m((float)$pu['latitude'], (float)$pu['longitude'], $lat, $lng);
        $verified = $distance <= (float)$pu['radius_meters'] ? 1 : 0;
    }

    if (!$errors) {
        $submittedAt = date('Y-m-d H:i:s');
        try {
            db()->beginTransaction();
            $ins = db()->prepare('INSERT INTO results
                (election_id, polling_unit_id, agent_id, accredited_voters, total_votes_cast, rejected_votes,
                 result_sheet_path, latitude, longitude, location_verified, location_distance_m, status, submitted_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending", ?)');
            $ins->execute([
                $election['id'], $pu['id'], $user['id'], $accredited, $totalCast, $rejected,
                $sheetPath, $lat, $lng, $verified, $distance, $submittedAt,
            ]);
            $resultId = (int) db()->lastInsertId();

            $voteIns = db()->prepare('INSERT INTO result_votes (result_id, candidate_id, votes) VALUES (?, ?, ?)');
            foreach ($candidateVotes as $cid => $v) {
                $voteIns->execute([$resultId, $cid, $v]);
            }

            $loc = db()->prepare('INSERT INTO location_logs (user_id, result_id, latitude, longitude, accuracy_m, action) VALUES (?, ?, ?, ?, ?, "result_submit")');
            $loc->execute([$user['id'], $resultId, $lat, $lng, $accuracy]);

            db()->prepare('UPDATE polling_units SET status = "submitted" WHERE id = ?')->execute([$pu['id']]);
            log_activity((int)$user['id'], 'result_submit', "Submitted result #$resultId at $submittedAt");
            db()->commit();

            flash('success', 'Result submitted at ' . $submittedAt . ($verified ? ' · Location verified.' : ' · Location outside geofence — flagged for review.'));
            redirect('/agent/my_results.php');
        } catch (Throwable $e) {
            db()->rollBack();
            if ($sheetPath && is_file(UPLOAD_PATH . '/' . $sheetPath)) {
                unlink(UPLOAD_PATH . '/' . $sheetPath);
            }
            $errors[] = 'Submission failed: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Upload Result';
$navContext = 'agent';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1 class="page-title">Upload Polling Unit Result</h1>
        <p class="page-sub"><?= e($pu['code'] . ' — ' . $pu['name']) ?></p>
    </div>
</div>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="grid" style="gap:1rem">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="latitude" id="latitude" value="<?= e($_POST['latitude'] ?? '') ?>">
    <input type="hidden" name="longitude" id="longitude" value="<?= e($_POST['longitude'] ?? '') ?>">
    <input type="hidden" name="accuracy_m" id="accuracy_m" value="<?= e($_POST['accuracy_m'] ?? '') ?>">
    <input type="hidden" name="location_distance_m" id="location_distance_m" value="<?= e($_POST['location_distance_m'] ?? '') ?>">

    <section class="form-card">
        <h2 class="section-title">1. Location Verification</h2>
        <div class="location-box" style="margin-top:0.85rem">
            <p class="muted">Stand at the polling unit and capture your GPS coordinates. Distance is checked against the unit geofence (<?= (int)$pu['radius_meters'] ?>m).</p>
            <button type="button" class="btn btn-accent" onclick="captureLocation(<?= $pu['latitude'] !== null ? (float)$pu['latitude'] : 'null' ?>, <?= $pu['longitude'] !== null ? (float)$pu['longitude'] : 'null' ?>, <?= (int)$pu['radius_meters'] ?>)">
                Capture GPS Location
            </button>
            <div id="locationStatus" class="location-status"><?= !empty($_POST['latitude']) ? 'Location already captured — re-capture if you moved.' : 'Waiting for location…' ?></div>
        </div>
    </section>

    <section class="form-card">
        <h2 class="section-title">2. Candidate Results</h2>
        <div class="candidate-votes" style="margin-top:0.85rem">
            <?php foreach ($candidates as $c): ?>
                <div class="candidate-row">
                    <label class="party-chip" for="votes_<?= (int)$c['id'] ?>">
                        <span class="party-dot" style="background:<?= e($c['color_hex']) ?>"></span>
                        <?= e($c['party_abbrev'] . ' — ' . $c['full_name']) ?>
                    </label>
                    <input type="number" min="0" name="votes[<?= (int)$c['id'] ?>]" id="votes_<?= (int)$c['id'] ?>" required
                           value="<?= e($_POST['votes'][$c['id']] ?? '0') ?>">
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="form-card">
        <h2 class="section-title">3. Turnout Figures</h2>
        <div class="form-grid" style="margin-top:0.85rem">
            <div class="form-group">
                <label for="accredited_voters">Accredited voters</label>
                <input type="number" min="0" name="accredited_voters" id="accredited_voters" required value="<?= e($_POST['accredited_voters'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="total_votes_cast">Total votes cast</label>
                <input type="number" min="0" name="total_votes_cast" id="total_votes_cast" required value="<?= e($_POST['total_votes_cast'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="rejected_votes">Rejected / invalid votes</label>
                <input type="number" min="0" name="rejected_votes" id="rejected_votes" required value="<?= e($_POST['rejected_votes'] ?? '0') ?>">
            </div>
            <div class="form-group">
                <label for="result_sheet">Official result sheet (photo/scan)</label>
                <input type="file" name="result_sheet" id="result_sheet" accept="image/*,.pdf" required>
                <p class="help">JPG, PNG, WEBP, or PDF · max <?= MAX_UPLOAD_MB ?>MB</p>
            </div>
        </div>
    </section>

    <div class="actions">
        <button class="btn btn-primary" type="submit">Submit Result</button>
        <a class="btn btn-ghost" href="<?= e(url('/agent/index.php')) ?>">Cancel</a>
    </div>
    <p class="help">Exact submission time will be recorded on the server when you submit.</p>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
