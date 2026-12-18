<?php
require_once __DIR__ . '/admin/db_connect.php';

$cfg       = $db->getConfigSummary();
$driver    = $db->getDriver();
$connected = $db->isConnected();
$sqlPath   = __DIR__ . '/database/attendance.sql';

$importLogs   = array();
$importErrors = array();
$importDone   = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import') {
    if (!$connected || !$conn) {
        $importErrors[] = 'Cannot import: No active database connection.';
    } elseif ($driver === 'd1' && $conn instanceof CloudflareD1Mysqli) {
        $freshReset = !empty($_POST['fresh_reset']);
        if ($conn->seedIfEmpty($freshReset)) {
            $importLogs[] = $freshReset
                ? 'Dropped and re-seeded Cloudflare D1 tables (ears_attendance, ears_employee, ears_users) from database/attendance.d1.sql.'
                : 'Verified and seeded Cloudflare D1 tables (ears_attendance, ears_employee, ears_users) from database/attendance.d1.sql.';
            $importDone = true;
        } else {
            $importErrors[] = 'Cloudflare D1 import failed: ' . ($conn->error ?: 'Unknown error');
        }
    } elseif ($driver === 'sqlite' && $conn instanceof CompatMysqli) {
        $freshReset = !empty($_POST['fresh_reset']);
        $conn->seedIfEmpty($freshReset);
        $importLogs[] = $freshReset
            ? 'Dropped and re-seeded built-in SQLite tables (ears_attendance, ears_employee, ears_users).'
            : 'Verified and seeded built-in SQLite tables (ears_attendance, ears_employee, ears_users).';
        $importDone = true;
    } elseif (!file_exists($sqlPath)) {
        $importErrors[] = 'SQL dump file not found at database/attendance.sql.';
    } else {
        $rawSql     = file_get_contents($sqlPath);
        $statements = Database::splitSql($rawSql);
        $freshReset = !empty($_POST['fresh_reset']);

        $conn->query("SET FOREIGN_KEY_CHECKS = 0");
        $importLogs[] = 'SET FOREIGN_KEY_CHECKS = 0 enabled.';

        if ($freshReset) {
            foreach (array('ears_attendance', 'ears_employee', 'ears_users') as $tbl) {
                if ($conn->query("DROP TABLE IF EXISTS `{$tbl}`")) {
                    $importLogs[] = "Dropped existing table `{$tbl}`.";
                } else {
                    $importErrors[] = "Failed dropping `{$tbl}`: " . $conn->error;
                }
            }
        }

        $executed = 0;
        foreach ($statements as $stmt) {
            $upper = strtoupper(ltrim($stmt));

            if ($upper === 'START TRANSACTION' || $upper === 'COMMIT') {
                continue;
            }

            if (!$freshReset) {
                if (preg_match('/^CREATE\s+TABLE\s+(?!IF\s+NOT\s+EXISTS)/i', $stmt)) {
                    $stmt = preg_replace('/^CREATE\s+TABLE\s+/i', 'CREATE TABLE IF NOT EXISTS ', $stmt, 1);
                } elseif (preg_match('/^INSERT\s+INTO\s+/i', $stmt)) {
                    $stmt = preg_replace('/^INSERT\s+INTO\s+/i', 'INSERT IGNORE INTO ', $stmt, 1);
                }
            }

            $ok = $conn->query($stmt);
            if ($ok) {
                $executed++;
            } else {
                if (!$freshReset && $conn->errno === 1068) {
                    $importLogs[] = 'Skipped duplicate PRIMARY KEY definition (already exists).';
                    continue;
                }
                $importErrors[] = 'SQL Error (' . $conn->errno . '): ' . $conn->error . ' | Query: ' . substr($stmt, 0, 120);
            }
        }

        $conn->query("SET FOREIGN_KEY_CHECKS = 1");
        $importLogs[] = "Executed {$executed} SQL statement(s) and restored FOREIGN_KEY_CHECKS = 1.";
        $importDone   = empty($importErrors);
    }
}

$sslCipher     = ($driver === 'd1') ? 'HTTPS TLS (Cloudflare API)' : (($driver === 'sqlite') ? 'N/A (Local Built-in SQLite)' : 'Not Active');
$dbVersion     = 'N/A';
$tablesFound   = array();
$tableCounts   = array();
$adminVerified = false;
$adminUserInfo = null;

if ($connected && $conn) {
    $verRes = $conn->query("SELECT VERSION() AS ver");
    if ($verRes && ears_is_result($verRes)) {
        $verRow    = $verRes->fetch_assoc();
        $dbVersion = $verRow['ver'] ?? 'Unknown';
    }

    if ($driver === 'mysql') {
        $sslRes = $conn->query("SHOW STATUS LIKE 'Ssl_cipher'");
        if ($sslRes && ears_is_result($sslRes)) {
            $sslRow = $sslRes->fetch_assoc();
            if (!empty($sslRow['Value'])) {
                $sslCipher = $sslRow['Value'];
            }
        }
    }

    $tblRes = $conn->query("SHOW TABLES");
    if ($tblRes && ears_is_result($tblRes)) {
        while ($row = $tblRes->fetch_row()) {
            $tablesFound[] = $row[0];
        }
    }

    foreach (array('ears_users', 'ears_employee', 'ears_attendance') as $expectedTable) {
        if (in_array($expectedTable, $tablesFound, true)) {
            $cntRes = $conn->query("SELECT COUNT(*) AS cnt FROM `{$expectedTable}`");
            if ($cntRes && ears_is_result($cntRes)) {
                $cntRow                     = $cntRes->fetch_assoc();
                $tableCounts[$expectedTable] = (int) ($cntRow['cnt'] ?? 0);
            }
        }
    }

    if (in_array('ears_users', $tablesFound, true)) {
        $admRes = $conn->query("SELECT `id`, `username`, `firstname`, `lastname` FROM `ears_users` WHERE `username` = 'admin' LIMIT 1");
        if ($admRes && ears_is_result($admRes) && $admRes->num_rows > 0) {
            $adminVerified = true;
            $adminUserInfo = $admRes->fetch_assoc();
        }
    }
}

$allTablesReady = in_array('ears_users', $tablesFound, true)
    && in_array('ears_employee', $tablesFound, true)
    && in_array('ears_attendance', $tablesFound, true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Database Setup &amp; Health Check | Employee Attendance System</title>
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css" />
    <style>
        body { background: #f4f7fb; padding: 30px 15px; }
        .setup-card { max-width: 860px; margin: 0 auto; box-shadow: 0 8px 24px rgba(0,0,0,0.08); border: 0; border-radius: 10px; }
        .badge-lg { font-size: 0.9rem; padding: 6px 12px; }
        .mono { font-family: Consolas, Monaco, monospace; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="card setup-card">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">Database Setup &amp; Cloudflare D1 Importer</h4>
                <small class="text-light">Employee Attendance Record System (PHP <?php echo htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8'); ?>)</small>
            </div>
            <span class="badge <?php echo $connected ? 'badge-success' : 'badge-danger'; ?> badge-lg">
                <?php
                    if (!$connected) {
                        echo 'DB DISCONNECTED';
                    } elseif ($driver === 'd1') {
                        echo 'CLOUDFLARE D1 CONNECTED';
                    } elseif ($driver === 'sqlite') {
                        echo 'SQLITE READY';
                    } else {
                        echo 'MYSQL CONNECTED';
                    }
                ?>
            </span>
        </div>

        <div class="card-body">
            <?php if ($driver === 'sqlite'): ?>
                <div class="alert alert-info">
                    <strong>Zero-Config Built-in Database Active:</strong> Because no external <code>CF_D1_DATABASE_ID</code> or <code>DB_SERVER</code> environment variable is set, the app is running on its built-in SQLite database (<code>database/attendance.sqlite</code>). To switch to <strong>Cloudflare D1</strong>, add <code>CF_ACCOUNT_ID</code>, <code>CF_D1_DATABASE_ID</code>, and <code>CF_API_TOKEN</code> in Render Environment Variables.
                </div>
            <?php endif; ?>

            <?php if ($importDone): ?>
                <div class="alert alert-success">
                    <strong>Import Successful!</strong> Database schema and seed data have been initialized cleanly.
                </div>
            <?php endif; ?>

            <?php if (!empty($importErrors)): ?>
                <div class="alert alert-danger">
                    <strong>Import Encountered Errors:</strong>
                    <ul class="mb-0 mt-1">
                        <?php foreach ($importErrors as $err): ?>
                            <li class="mono"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <h5 class="mb-3">1. Connection &amp; SSL Health Check</h5>
            <table class="table table-bordered table-sm">
                <tbody>
                    <tr>
                        <th style="width: 30%;">Active DB Engine</th>
                        <td class="mono"><?php echo $driver === 'd1' ? 'Cloudflare D1 (Serverless SQLite)' : ($driver === 'sqlite' ? 'Built-in SQLite (Fallback)' : 'MySQL'); ?></td>
                    </tr>
                    <tr>
                        <th>DB Host / Endpoint</th>
                        <td class="mono"><?php echo htmlspecialchars($cfg['host'], ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>DB Port</th>
                        <td class="mono"><?php echo $driver === 'sqlite' ? 'N/A (File DB)' : (int) $cfg['port']; ?></td>
                    </tr>
                    <tr>
                        <th>Database ID / Name</th>
                        <td class="mono"><?php echo htmlspecialchars($cfg['database'], ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Transport Security</th>
                        <td>
                            <span class="badge <?php echo $cfg['ssl'] ? 'badge-info' : 'badge-secondary'; ?>">
                                <?php echo $cfg['ssl'] ? ($driver === 'd1' ? 'ENABLED (HTTPS TLS)' : 'ENABLED (MYSQLI_CLIENT_SSL)') : ($driver === 'sqlite' ? 'LOCAL FILE DB' : 'DISABLED'); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th>Active SSL Cipher</th>
                        <td class="mono"><?php echo htmlspecialchars($sslCipher, ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Database Version</th>
                        <td class="mono"><?php echo htmlspecialchars($dbVersion, ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <?php if (!$connected): ?>
                    <tr>
                        <th>Connection Error</th>
                        <td class="text-danger mono"><?php echo htmlspecialchars($db->getLastError(), ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <h5 class="mt-4 mb-3">2. Tables &amp; Admin User Verification</h5>
            <div class="row mb-3">
                <?php foreach (array('ears_users', 'ears_employee', 'ears_attendance') as $t): ?>
                    <?php $exists = in_array($t, $tablesFound, true); ?>
                    <div class="col-md-4 mb-2">
                        <div class="border rounded p-3 bg-white">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="mono"><?php echo $t; ?></strong>
                                <span class="badge <?php echo $exists ? 'badge-success' : 'badge-warning'; ?>">
                                    <?php echo $exists ? 'READY' : 'MISSING'; ?>
                                </span>
                            </div>
                            <div class="text-muted small mt-1">
                                Rows: <?php echo $exists ? (int) ($tableCounts[$t] ?? 0) : 0; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="alert <?php echo $adminVerified ? 'alert-info' : 'alert-warning'; ?>">
                <?php if ($adminVerified): ?>
                    <strong>Admin Account Verified:</strong>
                    Username <code><?php echo htmlspecialchars($adminUserInfo['username'], ENT_QUOTES, 'UTF-8'); ?></code>
                    (<?php echo htmlspecialchars(($adminUserInfo['firstname'] ?? '') . ' ' . ($adminUserInfo['lastname'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>) is present in <code>users</code> table.
                <?php else: ?>
                    <strong>Admin Account Not Found Yet:</strong> Run the 1-Click SQL Importer below to create tables and seed the default <code>admin</code> user.
                <?php endif; ?>
            </div>

            <?php if (!empty($importLogs)): ?>
                <div class="card bg-light mb-3">
                    <div class="card-body py-2">
                        <strong>Execution Log:</strong>
                        <ul class="mb-0 mt-1 small mono">
                            <?php foreach ($importLogs as $log): ?>
                                <li><?php echo htmlspecialchars($log, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <h5 class="mt-4 mb-3">3. 1-Click Database Importer / Reset</h5>
            <form method="POST" action="db_setup.php" class="border rounded p-3 bg-light">
                <input type="hidden" name="action" value="import" />
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="fresh_reset" name="fresh_reset" value="1">
                    <label class="form-check-label" for="fresh_reset">
                        Drop existing EARS tables and perform a clean fresh re-import (<code>ears_attendance</code>, <code>ears_employee</code>, <code>ears_users</code>)
                    </label>
                </div>
                <button type="submit" class="btn btn-primary" <?php echo $connected ? '' : 'disabled'; ?>>
                    Import <?php echo $driver === 'd1' ? '<code>database/attendance.d1.sql</code>' : '<code>database/attendance.sql</code>'; ?> Now
                </button>
            </form>
        </div>

        <div class="card-footer d-flex justify-content-between align-items-center bg-white">
            <a href="index.php" class="btn btn-outline-secondary">Open Attendance Kiosk</a>
            <?php if ($allTablesReady && $adminVerified): ?>
                <a href="admin/index.php" class="btn btn-success">Go to Admin Login &rarr;</a>
            <?php else: ?>
                <a href="admin/index.php" class="btn btn-outline-primary">Admin Login</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
