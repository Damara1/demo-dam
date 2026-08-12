<?php
$pageTitle = 'Upload Result';
$activeNav = 'upload';
require_once __DIR__ . '/../includes/functions.php';
requireAgent();

$db = getDB();
$agent = currentUser();
$agentId = (int)$agent['id'];
$puId = (int)($agent['polling_unit_id'] ?? 0);

if (!$puId) {
    flash('danger', 'No polling unit assigned to your account.');
    header('Location: ' . appUrl('agent/index.php'));
    exit;
}

// Block if collation closed
$summary = $db->query('SELECT status FROM collation_summary ORDER BY id DESC LIMIT 1')->fetch_assoc();
if ($summary && $summary['status'] === 'closed') {
    flash('warning', 'Final collation is closed. New uploads are not accepted.');
    header('Location: ' . appUrl('agent/my_results.php'));
    exit;
}

$check = $db->prepare('SELECT id FROM results WHERE polling_unit_id = ?');
$check->bind_param('i', $puId);
$check->execute();
if ($check->get_result()->fetch_assoc()) {
    flash('info', 'A result for your polling unit was already submitted.');
    header('Location: ' . appUrl('agent/my_results.php'));
    exit;
}

$puStmt = $db->prepare('SELECT * FROM polling_units WHERE id = ?');
$puStmt->bind_param('i', $puId);
$puStmt->execute();
$pu = $puStmt->get_result()->fetch_assoc();

$candidates = $db->query('SELECT c.id, c.full_name, p.acronym, p.color
    FROM candidates c JOIN parties p ON p.id = c.party_id ORDER BY p.acronym')->fetch_all(MYSQLI_ASSOC);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accredited = (int)($_POST['accredited_voters'] ?? 0);
    $totalCast = (int)($_POST['total_votes_cast'] ?? 0);
    $rejected = (int)($_POST['rejected_votes'] ?? 0);
    $lat = $_POST['latitude'] !== '' ? (float)$_POST['latitude'] : null;
    $lng = $_POST['longitude'] !== '' ? (float)$_POST['longitude'] : null;
    $votesIn = $_POST['votes'] ?? [];

    $voteSum = 0;
    foreach ($candidates as $c) {
        $v = (int)($votesIn[$c['id']] ?? 0);
        if ($v < 0) $v = 0;
        $voteSum += $v;
        $votesIn[$c['id']] = $v;
    }

    if ($accredited < 0 || $totalCast < 0 || $rejected < 0) {
        $error = 'Vote counts cannot be negative.';
    } elseif ($totalCast > $accredited) {
        $error = 'Total votes cast cannot exceed accredited voters.';
    } elseif ($voteSum + $rejected !== $totalCast) {
        $error = "Candidate votes ($voteSum) + rejected ($rejected) must equal total votes cast ($totalCast).";
    } elseif (empty($_FILES['result_sheet']['name'])) {
        $error = 'Please upload a photo/scan of the official result sheet.';
    } else {
        $file = $_FILES['result_sheet'];
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'File upload failed.';
        } elseif (!in_array($mime, $allowed, true)) {
            $error = 'Result sheet must be JPG, PNG, WEBP, or PDF.';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $error = 'File too large (max 5MB).';
        } else {
            if (!is_dir(UPLOAD_PATH)) {
                mkdir(UPLOAD_PATH, 0775, true);
            }
            $ext = match ($mime) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'pdf',
            };
            $filename = 'PU' . $puId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = UPLOAD_PATH . '/' . $filename;
            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                $error = 'Could not save uploaded file.';
            } else {
                $distance = null;
                $verified = 0;
                if ($lat !== null && $lng !== null && $pu['latitude'] !== null && $pu['longitude'] !== null) {
                    $distance = haversineDistance((float)$pu['latitude'], (float)$pu['longitude'], $lat, $lng);
                    $verified = $distance <= MAX_LOCATION_DISTANCE_M ? 1 : 0;
                }
                $status = $verified ? 'submitted' : 'submitted';
                // Flag if GPS far away
                if ($distance !== null && $distance > MAX_LOCATION_DISTANCE_M) {
                    $status = 'flagged';
                }

                $db->begin_transaction();
                try {
                    $latSql = $lat !== null ? "'" . $db->real_escape_string((string)$lat) . "'" : 'NULL';
                    $lngSql = $lng !== null ? "'" . $db->real_escape_string((string)$lng) . "'" : 'NULL';
                    $distSql = $distance !== null ? "'" . $db->real_escape_string((string)$distance) . "'" : 'NULL';
                    $sheetEsc = $db->real_escape_string($filename);
                    $statusEsc = $db->real_escape_string($status);
                    $db->query("INSERT INTO results
                        (polling_unit_id, agent_id, accredited_voters, total_votes_cast, rejected_votes,
                         result_sheet, latitude, longitude, location_verified, location_distance_m, status, submitted_at)
                        VALUES ($puId, $agentId, $accredited, $totalCast, $rejected,
                         '$sheetEsc', $latSql, $lngSql, $verified, $distSql, '$statusEsc', NOW())");
                    $resultId = (int)$db->insert_id;

                    $vStmt = $db->prepare('INSERT INTO result_votes (result_id, candidate_id, votes) VALUES (?, ?, ?)');
                    foreach ($votesIn as $cid => $votes) {
                        $cid = (int)$cid;
                        $votes = (int)$votes;
                        $vStmt->bind_param('iii', $resultId, $cid, $votes);
                        $vStmt->execute();
                    }

                    logActivity('agent', $agentId, 'result_upload', "Result #$resultId for PU #$puId");
                    $db->commit();
                    flash('success', 'Result submitted at ' . date('Y-m-d H:i:s') . ($verified ? ' · Location verified.' : ($distance !== null ? ' · Location outside range (flagged).' : ' · No GPS captured.')));
                    header('Location: ' . appUrl('agent/my_results.php'));
                    exit;
                } catch (Throwable $ex) {
                    $db->rollback();
                    @unlink($dest);
                    $error = 'Save failed: ' . $ex->getMessage();
                }
            }
        }
    }
}

$extraScripts = ['assets/js/upload.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Upload Polling Unit Result</h1>
        <p><?= e($pu['code'] . ' — ' . $pu['name']) ?> · Submission time recorded automatically.</p>
    </div>
</div>

<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="panel">
    <form method="post" enctype="multipart/form-data" id="result-form">
        <div id="location-status" class="location-box">Preparing location verification…</div>
        <input type="hidden" name="latitude" id="latitude" value="">
        <input type="hidden" name="longitude" id="longitude" value="">
        <button type="button" class="btn btn-outline btn-sm" id="btn-capture-location" style="margin-bottom:1rem">Recapture GPS</button>

        <div class="form-row">
            <div class="form-group">
                <label for="accredited_voters">Accredited Voters</label>
                <input type="number" min="0" name="accredited_voters" id="accredited_voters" required value="<?= e($_POST['accredited_voters'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="total_votes_cast">Total Votes Cast</label>
                <input type="number" min="0" name="total_votes_cast" id="total_votes_cast" required value="<?= e($_POST['total_votes_cast'] ?? '') ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="rejected_votes">Rejected / Invalid Votes</label>
            <input type="number" min="0" name="rejected_votes" id="rejected_votes" required value="<?= e($_POST['rejected_votes'] ?? '0') ?>">
        </div>

        <h3>Candidate Results</h3>
        <div class="candidate-votes">
            <?php foreach ($candidates as $c): ?>
                <div class="candidate-vote-row">
                    <div>
                        <span class="party-dot" style="background:<?= e($c['color']) ?>"></span>
                        <strong><?= e($c['acronym']) ?></strong> — <?= e($c['full_name']) ?>
                    </div>
                    <input class="cand-votes" type="number" min="0" name="votes[<?= (int)$c['id'] ?>]" required
                           value="<?= e($_POST['votes'][$c['id']] ?? '0') ?>">
                </div>
            <?php endforeach; ?>
        </div>
        <p class="hint" id="votes-check" style="margin:1rem 0"></p>

        <div class="form-group">
            <label for="result_sheet">Official Result Sheet (photo/scan)</label>
            <input type="file" name="result_sheet" id="result_sheet" accept="image/*,application/pdf" required>
            <div class="hint">JPG, PNG, WEBP or PDF · max 5MB</div>
        </div>

        <button class="btn btn-primary" type="submit">Submit Result</button>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
