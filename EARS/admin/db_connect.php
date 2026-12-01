<?php
/**
 * Database Connection & Environment Configuration
 * - Primary: Aiven Cloud MySQL (SSL + 5-digit custom port + auto-schema bootstrap)
 * - Fallback: Built-in Zero-Config SQLite (database/attendance.sqlite) when no MySQL server is configured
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
    private $host;
    private $port;
    private $username;
    private $password;
    private $dbname;
    private $useSsl;
    private $sslCa;
    private $baseUrl;
    private $driver = 'mysql';
    private $conn = null;
    private $lastError = '';

    public function __construct()
    {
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
        $hasRemoteMysqlCreds = ($this->host !== '' && $this->host !== 'localhost' && $this->host !== '127.0.0.1' && $this->password !== '');

        // If external MySQL (e.g. Aiven) is configured with credentials or forced, try MySQL first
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

        // Built-in Zero-Config SQLite fallback when MySQL is not configured or unreachable in auto mode
        if ($driverPref === 'sqlite' || $driverPref === 'auto') {
            $this->connectSqlite();
        }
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
        return $this->conn instanceof CompatMysqli;
    }

    public function getLastError()
    {
        return $this->lastError;
    }

    public function getConfigSummary()
    {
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
