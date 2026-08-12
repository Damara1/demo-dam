<?php
/**
 * One-click installer — creates DB with default MySQL settings (root / empty password)
 */
$error = '';
$success = false;
$log = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = trim($_POST['db_host'] ?? 'localhost');
    $user = trim($_POST['db_user'] ?? 'root');
    $pass = (string) ($_POST['db_pass'] ?? '');
    $name = trim($_POST['db_name'] ?? 'election_system');

    try {
        $pdo = new PDO("mysql:host={$host};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $log[] = 'Connected to MySQL successfully.';

        $sqlFile = __DIR__ . '/database/schema.sql';
        if (!is_readable($sqlFile)) {
            throw new RuntimeException('schema.sql not found.');
        }
        $sql = file_get_contents($sqlFile);
        // Replace DB name if customized
        if ($name !== 'election_system') {
            $sql = str_replace('election_system', $name, $sql);
        }

        // Execute statement by statement
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$name}`");
        $log[] = "Database `{$name}` ready.";

        // Split on semicolons carefully for multi-statements
        $statements = array_filter(array_map('trim', preg_split('/;\s*\n/', $sql)));
        foreach ($statements as $stmt) {
            if ($stmt === '' || str_starts_with($stmt, '--')) {
                continue;
            }
            // Skip CREATE DATABASE / USE already handled
            if (preg_match('/^(CREATE DATABASE|USE)\b/i', $stmt)) {
                continue;
            }
            $pdo->exec($stmt);
        }
        $log[] = 'Tables created and seed data loaded.';

        // Write config
        $config = "<?php\n"
            . "define('DB_HOST', " . var_export($host, true) . ");\n"
            . "define('DB_USER', " . var_export($user, true) . ");\n"
            . "define('DB_PASS', " . var_export($pass, true) . ");\n"
            . "define('DB_NAME', " . var_export($name, true) . ");\n"
            . "define('DB_CHARSET', 'utf8mb4');\n"
            . "define('APP_NAME', 'Election Result Collection & Monitoring System');\n"
            . "define('APP_SHORT', 'ERCMS');\n"
            . "define('BASE_PATH', dirname(__DIR__));\n"
            . "define('UPLOAD_DIR', BASE_PATH . '/assets/uploads/');\n"
            . "define('UPLOAD_URL', 'assets/uploads/');\n"
            . "define('MAX_UPLOAD_MB', 5);\n"
            . "define('LOCATION_TOLERANCE_METERS', 500);\n"
            . "date_default_timezone_set('Africa/Lagos');\n\n"
            . "function getDB(): PDO\n{\n"
            . "    static \$pdo = null;\n"
            . "    if (\$pdo === null) {\n"
            . "        \$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;\n"
            . "        \$pdo = new PDO(\$dsn, DB_USER, DB_PASS, [\n"
            . "            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,\n"
            . "            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,\n"
            . "            PDO::ATTR_EMULATE_PREPARES   => false,\n"
            . "        ]);\n"
            . "    }\n"
            . "    return \$pdo;\n"
            . "}\n";

        if (!is_dir(__DIR__ . '/config')) {
            mkdir(__DIR__ . '/config', 0777, true);
        }
        file_put_contents(__DIR__ . '/config/database.php', $config);
        $log[] = 'Config saved to config/database.php.';

        if (!is_dir(__DIR__ . '/assets/uploads')) {
            mkdir(__DIR__ . '/assets/uploads', 0777, true);
        }
        file_put_contents(__DIR__ . '/assets/uploads/.htaccess', "Options -Indexes\n");
        $log[] = 'Upload folder ready.';

        // Mark installed
        file_put_contents(__DIR__ . '/config/installed.lock', date('c'));
        $success = true;
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install · ERCMS</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&family=Libre+Franklin:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar"><div class="container topbar-inner">
    <a class="brand" href="index.php"><span class="brand-mark">E</span><span class="brand-text"><strong>ERCMS</strong><small>Installer</small></span></a>
</div></header>
<main class="page"><div class="container">
    <div class="auth-wrap wide card">
        <h1 style="font-family:var(--display);color:var(--forest);margin-top:0">Install Election System</h1>
        <p class="muted">Uses default MySQL settings (host <code>localhost</code>, user <code>root</code>, empty password). Change only if your server differs.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">Installation complete!</div>
            <ul>
                <?php foreach ($log as $line): ?><li><?= htmlspecialchars($line) ?></li><?php endforeach; ?>
            </ul>
            <p><strong>Admin:</strong> admin@election.local / admin123<br>
               <strong>Agent:</strong> agent@election.local / agent123</p>
            <div class="form-actions">
                <a class="btn btn-primary" href="index.php">Open Home</a>
                <a class="btn btn-secondary" href="admin/login.php">Admin Login</a>
            </div>
        <?php else: ?>
            <form method="post">
                <div class="form-row">
                    <div><label>DB Host</label><input name="db_host" value="localhost" required><p class="hint">Use 127.0.0.1 if localhost fails on Linux.</p></div>
                    <div><label>DB Name</label><input name="db_name" value="election_system" required></div>
                </div>
                <div class="form-row">
                    <div><label>DB User</label><input name="db_user" value="root" required></div>
                    <div><label>DB Password</label><input name="db_pass" type="password" value="" placeholder="(empty for default)"></div>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">Create Database &amp; Install</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div></main>
</body>
</html>
