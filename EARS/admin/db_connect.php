<?php
/**
 * Database Connection & Environment Configuration
 * - Primary: Cloudflare D1 (Serverless SQLite over HTTPS REST API)
 * - Optional: MySQL / Aiven Cloud MySQL (when DB_SERVER is configured and D1 is not)
 * - Fallback: Built-in Zero-Config SQLite (database/attendance.sqlite) when no cloud DB is configured
 * - PHP 8.2+ compatible
 */

if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_OFF);
}

class CompatMysqliResult
{
    private $rows = array();
    private $index = 0;
    public $num_rows = 0;

    public function __construct(array $rows)
    {
        $this->rows     = array_values($rows);
        $this->num_rows = count($this->rows);
    }

    public function fetch_assoc()
    {
        if ($this->index >= $this->num_rows) {
            return null;
        }
        return $this->rows[$this->index++];
    }

    public function fetch_row()
    {
        $row = $this->fetch_assoc();
        return $row !== null ? array_values($row) : null;
    }

    public function fetch_array($mode = MYSQLI_BOTH)
    {
        $assoc = $this->fetch_assoc();
        if ($assoc === null) {
            return null;
        }
        if ($mode === MYSQLI_ASSOC) {
            return $assoc;
        }
        if ($mode === MYSQLI_NUM) {
            return array_values($assoc);
        }
        return array_merge(array_values($assoc), $assoc);
    }
}

class CompatMysqliStmt
{
    private $pdoStmt;
    private $params = array();
    private $executed = false;
    public $error = '';
    public $errno = 0;

    public function __construct(PDOStatement $pdoStmt)
    {
        $this->pdoStmt = $pdoStmt;
    }

    public function bind_param($types, &...$vars)
    {
        $this->params = array();
        foreach ($vars as $val) {
            $this->params[] = $val;
        }
        return true;
    }

    public function execute()
    {
        try {
            $this->executed = $this->pdoStmt->execute($this->params);
            return $this->executed;
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            $this->errno = (int) $e->getCode();
            return false;
        }
    }

    public function get_result()
    {
        if (!$this->executed) {
            return false;
        }
        $rows = $this->pdoStmt->fetchAll(PDO::FETCH_ASSOC);
        return new CompatMysqliResult(is_array($rows) ? $rows : array());
    }

    public function close()
    {
        $this->pdoStmt = null;
        return true;
    }
}

class CompatMysqli
{
    private $pdo;
    public $connect_errno = 0;
    public $connect_error = '';
    public $error = '';
    public $errno = 0;

    public function __construct($sqlitePath)
    {
        $dir = dirname($sqlitePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $this->pdo = new PDO('sqlite:' . $sqlitePath);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('PRAGMA busy_timeout = 5000');

        // Register MySQL-compatible scalar UDFs
        $this->pdo->sqliteCreateFunction('CONCAT', function () {
            $parts = array();
            foreach (func_get_args() as $arg) {
                $parts[] = ($arg === null) ? '' : (string) $arg;
            }
            return implode('', $parts);
        });

        $this->pdo->sqliteCreateFunction('VERSION', function () {
            return 'SQLite ' . (class_exists('SQLite3') ? SQLite3::version()['versionString'] : '3');
        });

        $this->seedIfEmpty();
    }

    public function seedIfEmpty($forceReset = false)
    {
        if ($forceReset) {
            $this->pdo->exec('DROP TABLE IF EXISTS ears_attendance');
            $this->pdo->exec('DROP TABLE IF EXISTS ears_employee');
            $this->pdo->exec('DROP TABLE IF EXISTS ears_users');
        }

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS ears_employee (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                employee_no TEXT NOT NULL UNIQUE,
                firstname TEXT NOT NULL,
                middlename TEXT NOT NULL DEFAULT "",
                lastname TEXT NOT NULL,
                department TEXT NOT NULL,
                position TEXT NOT NULL
            )'
        );

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS ears_attendance (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                employee_id INTEGER NOT NULL,
                log_type INTEGER NOT NULL,
                datetime_log DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                date_updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS ears_users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                firstname TEXT NOT NULL,
                lastname TEXT NOT NULL
            )'
        );

        $empCount = (int) $this->pdo->query('SELECT COUNT(*) FROM ears_employee')->fetchColumn();
        if ($empCount === 0) {
            $this->pdo->exec(
                "INSERT OR IGNORE INTO ears_employee (id, employee_no, firstname, middlename, lastname, department, position) VALUES
                (2, '2020-3438', 'Mario', '', 'Speedwagon', 'IT', 'Programmer'),
                (3, '2020-5819', 'John', '', 'Smith', 'IT', 'Programmer'),
                (5, '2020-2677', 'Paige', '', 'Turner', 'IT', 'Admin'),
                (6, '2020-3002', 'Bob', '', 'Frapples', 'HR', 'Staff')"
            );
        }

        $attCount = (int) $this->pdo->query('SELECT COUNT(*) FROM ears_attendance')->fetchColumn();
        if ($attCount === 0 && $empCount === 0) {
            $this->pdo->exec(
                "INSERT OR IGNORE INTO ears_attendance (id, employee_id, log_type, datetime_log, date_updated) VALUES
                (1, 2, 1, '2026-12-01 09:00:00', '2026-12-01 09:00:00'),
                (2, 2, 2, '2026-12-01 12:00:00', '2026-12-01 12:00:00'),
                (3, 3, 1, '2026-12-01 09:05:00', '2026-12-01 09:05:00')"
            );
        }

        $usrCount = (int) $this->pdo->query('SELECT COUNT(*) FROM ears_users')->fetchColumn();
        if ($usrCount === 0) {
            $this->pdo->exec(
                "INSERT OR IGNORE INTO ears_users (id, username, password, firstname, lastname) VALUES
                (1, 'admin', 'admin123', 'Admin', 'Administrator'),
                (2, 'Sample', 'sample123', 'Sample', 'Sample')"
            );
        }
    }

    public function query($sql)
    {
        $this->error = '';
        $this->errno = 0;
        $trimmed = trim($sql);
        $upper   = strtoupper($trimmed);

        if (preg_match('/^SHOW\s+TABLES/i', $trimmed)) {
            $stmt = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
            return new CompatMysqliResult($stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array());
        }

        if (preg_match('/^SHOW\s+STATUS/i', $trimmed)) {
            return new CompatMysqliResult(array());
        }

        if (preg_match('/^SET\s+FOREIGN_KEY_CHECKS\s*=\s*([01])/i', $trimmed, $m)) {
            $this->pdo->exec($m[1] === '0' ? 'PRAGMA foreign_keys = OFF' : 'PRAGMA foreign_keys = ON');
            return true;
        }

        if (strpos($upper, 'SET ') === 0) {
            return true;
        }

        $execSql = preg_replace('/^INSERT\s+IGNORE\s+INTO\s+/i', 'INSERT OR IGNORE INTO ', $trimmed);

        try {
            if (preg_match('/^(SELECT|PRAGMA|WITH)\b/i', $execSql)) {
                $stmt = $this->pdo->query($execSql);
                $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
                return new CompatMysqliResult(is_array($rows) ? $rows : array());
            }

            $this->pdo->exec($execSql);
            return true;
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            $this->errno = (int) $e->getCode();
            return false;
        }
    }

    public function prepare($sql)
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt ? new CompatMysqliStmt($stmt) : false;
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            $this->errno = (int) $e->getCode();
            return false;
        }
    }

    public function real_escape_string($str)
    {
        $quoted = $this->pdo->quote((string) $str);
        if (strlen($quoted) >= 2 && $quoted[0] === "'" && substr($quoted, -1) === "'") {
            return substr($quoted, 1, -1);
        }
        return str_replace("'", "''", (string) $str);
    }

    public function ping()
    {
        return true;
    }

    public function set_charset($charset)
    {
        return true;
    }

    public function close()
    {
        $this->pdo = null;
        return true;
    }
}

class CloudflareD1Stmt
{
    private $d1;
    private $sql;
    private $params = array();
    private $rows = null;
    public $error = '';
    public $errno = 0;

    public function __construct(CloudflareD1Mysqli $d1, $sql)
    {
        $this->d1  = $d1;
        $this->sql = $sql;
    }

    public function bind_param($types, &...$vars)
    {
        $this->params = array();
        foreach ($vars as $val) {
            $this->params[] = $val;
        }
        return true;
    }

    public function execute()
    {
        $res = $this->d1->executeD1($this->sql, $this->params);
        if ($res === false) {
            $this->error = $this->d1->error;
            $this->errno = $this->d1->errno;
            $this->rows  = null;
            return false;
        }
        $this->rows = $res;
        return true;
    }

    public function get_result()
    {
        if ($this->rows === null) {
            return false;
        }
        return new CompatMysqliResult($this->rows);
    }

    public function close()
    {
        $this->rows = null;
        return true;
    }
}

class CloudflareD1Mysqli
{
    private $accountId;
    private $databaseId;
    private $apiToken;
    private $endpoint;
    public $connect_errno = 0;
    public $connect_error = '';
    public $error = '';
    public $errno = 0;
    public $affected_rows = 0;
    public $insert_id = 0;

    public function __construct($accountId, $databaseId, $apiToken)
    {
        $this->accountId  = trim((string) $accountId);
        $this->databaseId = trim((string) $databaseId);
        $this->apiToken   = trim((string) $apiToken);
        $this->endpoint   = 'https://api.cloudflare.com/client/v4/accounts/'
            . rawurlencode($this->accountId)
            . '/d1/database/'
            . rawurlencode($this->databaseId)
            . '/query';
    }

    public function executeD1($sql, array $params = array())
    {
        $this->error = '';
        $this->errno = 0;

        $payloadArr = array('sql' => (string) $sql);
        if (!empty($params)) {
            $payloadArr['params'] = array_values($params);
        }

        $payload = json_encode($payloadArr);
        if ($payload === false) {
            $this->error = 'Failed to encode SQL payload as JSON.';
            $this->errno = 2000;
            return false;
        }

        $rawResponse = false;
        $httpCode    = 0;
        $transportErr = '';

        if (function_exists('curl_init')) {
            $ch = curl_init($this->endpoint);
            curl_setopt_array($ch, array(
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => 25,
                CURLOPT_HTTPHEADER     => array(
                    'Authorization: Bearer ' . $this->apiToken,
                    'Content-Type: application/json',
                ),
            ));
            $rawResponse = curl_exec($ch);
            if ($rawResponse === false) {
                $transportErr = curl_error($ch);
            }
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        } else {
            $context = stream_context_create(array(
                'http' => array(
                    'method'        => 'POST',
                    'header'        => "Authorization: Bearer {$this->apiToken}\r\nContent-Type: application/json\r\n",
                    'content'       => $payload,
                    'timeout'       => 25,
                    'ignore_errors' => true,
                ),
            ));
            $rawResponse = @file_get_contents($this->endpoint, false, $context);
            if ($rawResponse === false) {
                $transportErr = 'HTTP request to Cloudflare D1 API failed.';
            }
            if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
                $httpCode = (int) $m[1];
            }
        }

        if ($rawResponse === false) {
            $this->error = $transportErr !== '' ? $transportErr : 'Unable to reach Cloudflare D1 API.';
            $this->errno = 2002;
            return false;
        }

        $decoded = json_decode($rawResponse, true);
        if (!is_array($decoded)) {
            $this->error = 'Invalid JSON response from Cloudflare D1 (HTTP ' . $httpCode . ').';
            $this->errno = 2003;
            return false;
        }

        if (empty($decoded['success'])) {
            $errMsg  = 'Cloudflare D1 query failed (HTTP ' . $httpCode . ').';
            $errCode = $httpCode > 0 ? $httpCode : 1;
            if (!empty($decoded['errors'][0])) {
                $errMsg  = (string) ($decoded['errors'][0]['message'] ?? $errMsg);
                $errCode = (int) ($decoded['errors'][0]['code'] ?? $errCode);
            }
            $this->error = $errMsg;
            $this->errno = $errCode;
            return false;
        }

        $first = $decoded['result'][0] ?? array();
        if (isset($first['success']) && !$first['success']) {
            $this->error = (string) ($first['error'] ?? 'Cloudflare D1 statement failed.');
            $this->errno = 1;
            return false;
        }

        $meta = $first['meta'] ?? array();
        $this->affected_rows = (int) ($meta['changes'] ?? 0);
        $this->insert_id     = (int) ($meta['last_row_id'] ?? 0);

        $rows = $first['results'] ?? array();
        return is_array($rows) ? $rows : array();
    }

    public function seedIfEmpty($forceReset = false)
    {
        if ($forceReset) {
            foreach (array('ears_attendance', 'ears_employee', 'ears_users') as $tbl) {
                if ($this->query("DROP TABLE IF EXISTS `{$tbl}`") === false) {
                    return false;
                }
            }
        } else {
            $tblRes = $this->query('SHOW TABLES');
            if ($tblRes === false) {
                return false;
            }
            $existing = array();
            while ($row = $tblRes->fetch_row()) {
                $existing[] = $row[0];
            }
            $hasAll = in_array('ears_users', $existing, true)
                && in_array('ears_employee', $existing, true)
                && in_array('ears_attendance', $existing, true);
            if ($hasAll) {
                return true;
            }
        }

        $d1SqlPath = dirname(__DIR__) . '/database/attendance.d1.sql';
        if (file_exists($d1SqlPath)) {
            $rawSql = file_get_contents($d1SqlPath);
            if ($rawSql !== false) {
                foreach (Database::splitSql($rawSql) as $stmt) {
                    if ($this->query($stmt) === false) {
                        return false;
                    }
                }
                return true;
            }
        }

        $fallbackStmts = array(
            "CREATE TABLE IF NOT EXISTS `ears_employee` (
                `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                `employee_no` TEXT NOT NULL UNIQUE,
                `firstname` TEXT NOT NULL,
                `middlename` TEXT NOT NULL DEFAULT '',
                `lastname` TEXT NOT NULL,
                `department` TEXT NOT NULL,
                `position` TEXT NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS `ears_attendance` (
                `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                `employee_id` INTEGER NOT NULL,
                `log_type` INTEGER NOT NULL,
                `datetime_log` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `date_updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE INDEX IF NOT EXISTS `idx_ears_attendance_employee` ON `ears_attendance` (`employee_id`)",
            "CREATE TABLE IF NOT EXISTS `ears_users` (
                `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                `username` TEXT NOT NULL UNIQUE,
                `password` TEXT NOT NULL,
                `firstname` TEXT NOT NULL,
                `lastname` TEXT NOT NULL
            )",
            "INSERT OR IGNORE INTO `ears_users` (`id`, `username`, `password`, `firstname`, `lastname`) VALUES
            (1, 'admin', 'admin123', 'Admin', 'Administrator'),
            (2, 'Sample', 'sample123', 'Sample', 'Sample')",
        );

        foreach ($fallbackStmts as $stmt) {
            if ($this->query($stmt) === false) {
                return false;
            }
        }
        return true;
    }

    public function query($sql)
    {
        $this->error         = '';
        $this->errno         = 0;
        $this->affected_rows = 0;

        $trimmed = trim((string) $sql);
        $upper   = strtoupper($trimmed);

        if ($trimmed === '') {
            return true;
        }

        if (preg_match('/^SHOW\s+TABLES/i', $trimmed)) {
            $rows = $this->executeD1("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND name NOT LIKE '_cf_%' ORDER BY name");
            return $rows === false ? false : new CompatMysqliResult($rows);
        }

        if (preg_match('/^SHOW\s+STATUS/i', $trimmed)) {
            return new CompatMysqliResult(array());
        }

        if (preg_match('/^SELECT\s+VERSION\s*\(\s*\)(?:\s+AS\s+`?([a-zA-Z0-9_]+)`?)?\s*;?$/i', $trimmed, $m)) {
            $alias = !empty($m[1]) ? $m[1] : 'VERSION()';
            return new CompatMysqliResult(array(array($alias => 'Cloudflare D1 (SQLite)')));
        }

        if (strpos($upper, 'SET ') === 0 || $upper === 'START TRANSACTION' || $upper === 'COMMIT' || $upper === 'BEGIN') {
            return true;
        }

        $execSql = preg_replace('/^INSERT\s+IGNORE\s+INTO\s+/i', 'INSERT OR IGNORE INTO ', $trimmed);
        $rows    = $this->executeD1($execSql);
        if ($rows === false) {
            return false;
        }

        if (preg_match('/^(SELECT|PRAGMA|WITH|EXPLAIN)\b/i', $execSql)) {
            return new CompatMysqliResult($rows);
        }

        return true;
    }

    public function prepare($sql)
    {
        return new CloudflareD1Stmt($this, $sql);
    }

    public function real_escape_string($str)
    {
        return str_replace(array("\0", "'"), array('', "''"), (string) $str);
    }

    public function ping()
    {
        $res = $this->executeD1('SELECT 1 AS ok');
        return $res !== false;
    }

    public function set_charset($charset)
    {
        return true;
    }

    public function close()
    {
        return true;
    }
}

function ears_is_result($qry)
{
    return ($qry instanceof mysqli_result) || ($qry instanceof CompatMysqliResult);
}

function ears_require_api_auth()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['login_id'])) {
        http_response_code(401);
        echo json_encode(array('status' => 0, 'msg' => 'Unauthorized. Please login first.'));
        exit;
    }
}

class Database
{
    private $cfAccountId;
    private $cfDatabaseId;
    private $cfApiToken;
    private $host;
    private $port;
    private $username;
    private $password;
    private $dbname;
    private $useSsl;
    private $sslCa;
    private $baseUrl;
    private $driver = 'd1';
    private $conn = null;
    private $lastError = '';

    public function __construct()
    {
        $this->cfAccountId  = trim((string) $this->getEnv('CF_ACCOUNT_ID', ''));
        $this->cfDatabaseId = trim((string) $this->getEnv('CF_D1_DATABASE_ID', ''));
        $this->cfApiToken   = trim((string) $this->getEnv('CF_API_TOKEN', ''));

        $this->host     = trim((string) $this->getEnv('DB_SERVER', $this->getEnv('DB_HOST', '')));
        $this->port     = (int) $this->getEnv('DB_PORT', '3306');
        $this->username = $this->getEnv('DB_USERNAME', $this->getEnv('DB_USER', 'root'));
        $this->password = $this->getEnv('DB_PASSWORD', $this->getEnv('DB_PASS', ''));
        $this->dbname   = $this->getEnv('DB_NAME', 'attendance');

        $sslDefault   = ($this->host !== '' && $this->host !== 'localhost' && $this->host !== '127.0.0.1') ? 'true' : 'false';
        $sslEnv       = strtolower((string) $this->getEnv('DB_SSL', $sslDefault));
        $this->useSsl = in_array($sslEnv, array('1', 'true', 'yes', 'on', 'required'), true);

        $this->sslCa   = $this->getEnv('DB_SSL_CA', '');
        $this->baseUrl = $this->resolveBaseUrl();

        if (!defined('BASE_URL')) {
            define('BASE_URL', $this->baseUrl);
        }

        $this->connect();
    }

    private function getEnv($key, $default = '')
    {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return $val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return $_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return $_SERVER[$key];
        }
        return $default;
    }

    private function resolveBaseUrl()
    {
        $envUrl = trim((string) $this->getEnv('BASE_URL', ''));
        if ($envUrl !== '') {
            return rtrim($envUrl, '/');
        }

        $proto = 'http';
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $protoParts = explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO']);
            $proto = trim($protoParts[0]);
        } elseif (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            $proto = 'https';
        }

        $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $host = preg_replace('/:10000$/', '', $host);

        return $proto . '://' . $host;
    }

    private function connect()
    {
        $driverPref = strtolower((string) $this->getEnv('DB_DRIVER', 'auto'));
        $hasD1Creds = ($this->cfAccountId !== '' && $this->cfDatabaseId !== '' && $this->cfApiToken !== '');
        $hasRemoteMysqlCreds = ($this->host !== '' && $this->host !== 'localhost' && $this->host !== '127.0.0.1' && $this->password !== '');

        // Primary: Cloudflare D1 when CF_* credentials are provided or DB_DRIVER=d1
        if ($driverPref === 'd1' || $driverPref === 'cloudflare' || ($driverPref === 'auto' && $hasD1Creds)) {
            $this->driver = 'd1';
            $this->connectD1();
            return;
        }

        // Optional: External MySQL when configured without D1
        if ($driverPref === 'mysql' || ($driverPref === 'auto' && $hasRemoteMysqlCreds)) {
            $mysqlHost = $this->host !== '' ? $this->host : 'localhost';
            if ($this->connectMysql($mysqlHost)) {
                $this->driver = 'mysql';
                $this->autoBootstrapMysql();
                return;
            }
            if ($driverPref === 'mysql') {
                return;
            }
        }

        // Built-in Zero-Config SQLite fallback when no cloud database is configured
        if ($driverPref === 'sqlite' || $driverPref === 'auto') {
            $this->connectSqlite();
        }
    }

    private function connectD1()
    {
        if ($this->cfAccountId === '' || $this->cfDatabaseId === '' || $this->cfApiToken === '') {
            $this->conn      = null;
            $this->lastError = 'Missing Cloudflare D1 credentials (CF_ACCOUNT_ID, CF_D1_DATABASE_ID, CF_API_TOKEN).';
            return false;
        }

        $d1 = new CloudflareD1Mysqli($this->cfAccountId, $this->cfDatabaseId, $this->cfApiToken);
        $flagFile = sys_get_temp_dir() . '/ears_d1_boot_' . md5($this->cfAccountId . ':' . $this->cfDatabaseId) . '.flag';

        if (!file_exists($flagFile)) {
            if (!$d1->seedIfEmpty(false)) {
                $this->conn      = null;
                $this->lastError = $d1->error !== '' ? $d1->error : 'Unable to connect to Cloudflare D1.';
                return false;
            }
            @file_put_contents($flagFile, (string) time());
        }

        $this->conn      = $d1;
        $this->driver    = 'd1';
        $this->lastError = '';
        return true;
    }

    private function connectMysql($mysqlHost)
    {
        $mysqli = mysqli_init();
        if (!$mysqli) {
            $this->lastError = 'mysqli_init() failed.';
            return false;
        }

        $mysqli->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);

        $flags = 0;
        if ($this->useSsl) {
            $caPath = null;
            if ($this->sslCa !== '') {
                if (file_exists($this->sslCa)) {
                    $caPath = $this->sslCa;
                } elseif (strpos($this->sslCa, 'BEGIN CERTIFICATE') !== false) {
                    $tmpCa = sys_get_temp_dir() . '/aiven_ca.pem';
                    if (@file_put_contents($tmpCa, $this->sslCa) !== false) {
                        $caPath = $tmpCa;
                    }
                }
            }

            if ($caPath !== null) {
                $mysqli->ssl_set(null, null, $caPath, null, null);
                $flags = MYSQLI_CLIENT_SSL;
            } else {
                $mysqli->ssl_set(null, null, null, null, null);
                if (defined('MYSQLI_OPT_SSL_VERIFY_SERVER_CERT')) {
                    $mysqli->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
                }
                if (defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT')) {
                    $flags = MYSQLI_CLIENT_SSL | MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
                } else {
                    $flags = MYSQLI_CLIENT_SSL;
                }
            }
        }

        $connected = @$mysqli->real_connect(
            $mysqlHost,
            $this->username,
            $this->password,
            $this->dbname,
            $this->port > 0 ? $this->port : 3306,
            null,
            $flags
        );

        if (!$connected) {
            $this->lastError = $mysqli->connect_error ?: 'Unable to connect to MySQL server.';
            $this->conn = null;
            return false;
        }

        @$mysqli->set_charset('utf8mb4');
        $this->conn = $mysqli;
        return true;
    }

    private function autoBootstrapMysql()
    {
        if (!$this->conn) {
            return;
        }

        $existing = array();
        $res = $this->conn->query('SHOW TABLES');
        if ($res && $res instanceof mysqli_result) {
            while ($row = $res->fetch_row()) {
                $existing[] = $row[0];
            }
        }

        $hasAllTables = in_array('ears_users', $existing, true)
            && in_array('ears_employee', $existing, true)
            && in_array('ears_attendance', $existing, true);

        if (!$hasAllTables) {
            $sqlFile = dirname(__DIR__) . '/database/attendance.sql';
            if (file_exists($sqlFile)) {
                $raw = file_get_contents($sqlFile);
                if ($raw !== false) {
                    $this->conn->query('SET FOREIGN_KEY_CHECKS = 0');
                    foreach (self::splitSql($raw) as $stmt) {
                        $this->conn->query($stmt);
                    }
                    $this->conn->query('SET FOREIGN_KEY_CHECKS = 1');
                }
            }
        }

        // Ensure default admin account exists even if ears_users table was pre-created empty
        $usrRes = $this->conn->query("SELECT COUNT(*) AS cnt FROM `ears_users`");
        if ($usrRes && $usrRes instanceof mysqli_result) {
            $usrRow = $usrRes->fetch_assoc();
            if ((int) ($usrRow['cnt'] ?? 0) === 0) {
                $this->conn->query(
                    "INSERT IGNORE INTO `ears_users` (`id`, `username`, `password`, `firstname`, `lastname`) VALUES
                    (1, 'admin', 'admin123', 'Admin', 'Administrator'),
                    (2, 'Sample', 'sample123', 'Sample', 'Sample')"
                );
            }
        }
    }

    public static function splitSql($sqlContent)
    {
        $statements = array();
        $buffer     = '';
        $len        = strlen($sqlContent);
        $inSingle   = false;
        $inDouble   = false;
        $inLineCmt  = false;
        $inBlockCmt = false;

        for ($i = 0; $i < $len; $i++) {
            $ch   = $sqlContent[$i];
            $next = ($i + 1 < $len) ? $sqlContent[$i + 1] : '';

            if ($inLineCmt) {
                if ($ch === "\n") {
                    $inLineCmt = false;
                }
                continue;
            }
            if ($inBlockCmt) {
                if ($ch === '*' && $next === '/') {
                    $inBlockCmt = false;
                    $i++;
                }
                continue;
            }
            if (!$inSingle && !$inDouble) {
                if (($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($sqlContent[$i + 2]))) || $ch === '#') {
                    $inLineCmt = true;
                    continue;
                }
                if ($ch === '/' && $next === '*') {
                    $inBlockCmt = true;
                    $i++;
                    continue;
                }
            }

            if ($ch === '\\' && ($inSingle || $inDouble)) {
                $buffer .= $ch;
                if ($i + 1 < $len) {
                    $buffer .= $sqlContent[$i + 1];
                    $i++;
                }
                continue;
            }
            if ($ch === "'" && !$inDouble) {
                $inSingle = !$inSingle;
            } elseif ($ch === '"' && !$inSingle) {
                $inDouble = !$inDouble;
            }

            if ($ch === ';' && !$inSingle && !$inDouble) {
                $stmt = trim($buffer);
                if ($stmt !== '') {
                    $statements[] = $stmt;
                }
                $buffer = '';
                continue;
            }
            $buffer .= $ch;
        }

        $tail = trim($buffer);
        if ($tail !== '') {
            $statements[] = $tail;
        }
        return $statements;
    }

    private function connectSqlite()
    {
        try {
            $dbDir      = dirname(__DIR__) . '/database';
            $sqlitePath = is_writable($dbDir) ? ($dbDir . '/attendance.sqlite') : (sys_get_temp_dir() . '/ears_attendance.sqlite');
            $this->conn   = new CompatMysqli($sqlitePath);
            $this->driver = 'sqlite';
            $this->lastError = '';
        } catch (Throwable $e) {
            $this->conn      = null;
            $this->lastError = 'SQLite fallback failed: ' . $e->getMessage();
        }
    }

    public function getConnection()
    {
        return $this->conn;
    }

    public function getDriver()
    {
        return $this->driver;
    }

    public function isConnected()
    {
        if ($this->conn instanceof mysqli) {
            return $this->conn->connect_errno === 0;
        }
        return ($this->conn instanceof CloudflareD1Mysqli) || ($this->conn instanceof CompatMysqli);
    }

    public function getLastError()
    {
        return $this->lastError;
    }

    public function getConfigSummary()
    {
        if ($this->driver === 'd1') {
            return array(
                'driver'     => 'd1',
                'host'       => 'api.cloudflare.com (Cloudflare D1)',
                'port'       => 443,
                'database'   => $this->cfDatabaseId,
                'account_id' => $this->cfAccountId,
                'ssl'        => true,
                'base_url'   => $this->baseUrl,
            );
        }

        $isSqlite = ($this->driver === 'sqlite');
        return array(
            'driver'   => $this->driver,
            'host'     => $isSqlite ? 'Built-in SQLite (database/attendance.sqlite)' : ($this->host !== '' ? $this->host : 'localhost'),
            'port'     => $isSqlite ? 0 : $this->port,
            'database' => $isSqlite ? 'attendance.sqlite' : $this->dbname,
            'ssl'      => $isSqlite ? false : $this->useSsl,
            'base_url' => $this->baseUrl,
        );
    }
}

$db   = new Database();
$conn = $db->getConnection();
