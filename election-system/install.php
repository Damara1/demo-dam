<?php
/**
 * One-click installer using default MySQL settings
 * host=localhost, user=root, password=(empty)
 */
$host = '127.0.0.1';
$user = 'root';
$pass = '';
$dbName = 'election_system';
$schemaFile = __DIR__ . '/database/schema.sql';
$messages = [];
$ok = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['run'])) {
    try {
        $mysqli = new mysqli($host, $user, $pass);
        if ($mysqli->connect_error) {
            throw new Exception('Cannot connect to MySQL: ' . $mysqli->connect_error);
        }
        $sql = file_get_contents($schemaFile);
        if ($sql === false) {
            throw new Exception('Could not read schema.sql');
        }
        if (!$mysqli->multi_query($sql)) {
            throw new Exception('Schema import failed: ' . $mysqli->error);
        }
        do {
            if ($result = $mysqli->store_result()) {
                $result->free();
            }
        } while ($mysqli->more_results() && $mysqli->next_result());

        // Ensure upload directory
        $uploadDir = __DIR__ . '/assets/uploads/results';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        file_put_contents($uploadDir . '/.htaccess', "Options -Indexes\n");
        file_put_contents($uploadDir . '/index.html', '');

        $messages[] = 'Database <strong>election_system</strong> created and seeded successfully.';
        $messages[] = 'Default admin: <code>admin</code> / <code>password</code>';
        $messages[] = 'Default agent: <code>agent1</code> / <code>password</code>';
        $ok = true;
        $mysqli->close();
    } catch (Throwable $e) {
        $messages[] = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install · ERCMS</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600&family=Instrument+Serif&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="main full" style="padding-top:3rem">
    <div class="panel" style="max-width:640px;margin:0 auto">
        <h2>Install Election System</h2>
        <p>This will create the MySQL database using default settings:</p>
        <ul>
            <li>Host: <code>127.0.0.1</code> (or <code>localhost</code>)</li>
            <li>User: <code>root</code></li>
            <li>Password: <em>(empty)</em></li>
            <li>Database: <code>election_system</code></li>
        </ul>
        <?php foreach ($messages as $m): ?>
            <div class="alert alert-<?= $ok ? 'success' : 'danger' ?>"><?= $m ?></div>
        <?php endforeach; ?>
        <?php if (!$ok): ?>
            <form method="post">
                <button class="btn btn-primary" type="submit">Run Installation</button>
            </form>
        <?php else: ?>
            <a class="btn btn-primary" href="index.php">Go to Home</a>
            <a class="btn btn-outline" href="login.php">Login</a>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
