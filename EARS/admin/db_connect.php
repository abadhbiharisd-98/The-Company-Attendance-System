<?php
/**
 * Database Connection & Environment Configuration
 * Upgraded for PHP 8.2+ and Aiven Cloud MySQL (SSL + Custom Port Support)
 */

// Prevent PHP 8.1+ mysqli from throwing uncaught fatal exceptions on empty DB / missing tables
if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_OFF);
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
    private $conn = null;
    private $lastError = '';

    public function __construct()
    {
        $this->host     = $this->getEnv('DB_SERVER', $this->getEnv('DB_HOST', 'localhost'));
        $this->port     = (int) $this->getEnv('DB_PORT', '3306');
        $this->username = $this->getEnv('DB_USERNAME', $this->getEnv('DB_USER', 'root'));
        $this->password = $this->getEnv('DB_PASSWORD', $this->getEnv('DB_PASS', ''));
        $this->dbname   = $this->getEnv('DB_NAME', 'attendance');

        // Default SSL ON for remote hosts (such as Aiven Cloud MySQL), OFF for localhost unless explicitly enabled
        $sslDefault = ($this->host !== 'localhost' && $this->host !== '127.0.0.1') ? 'true' : 'false';
        $sslEnv     = strtolower((string) $this->getEnv('DB_SSL', $sslDefault));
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
        // Strip internal Render proxy port :10000 if leaked into Host header
        $host = preg_replace('/:10000$/', '', $host);

        return $proto . '://' . $host;
    }

    private function connect()
    {
        $mysqli = mysqli_init();
        if (!$mysqli) {
            $this->lastError = 'mysqli_init() failed.';
            return;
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
                // Negotiate SSL transport without failing when no local CA bundle is mounted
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
            $this->host,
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
            return;
        }

        @$mysqli->set_charset('utf8mb4');
        $this->conn = $mysqli;
    }

    public function getConnection()
    {
        return $this->conn;
    }

    public function isConnected()
    {
        return $this->conn instanceof mysqli && $this->conn->connect_errno === 0;
    }

    public function getLastError()
    {
        return $this->lastError;
    }

    public function getConfigSummary()
    {
        return array(
            'host'     => $this->host,
            'port'     => $this->port,
            'database' => $this->dbname,
            'ssl'      => $this->useSsl,
            'base_url' => $this->baseUrl,
        );
    }
}

$db   = new Database();
$conn = $db->getConnection();
