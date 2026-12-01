<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/admin/db_connect.php';

$cfg = $db->getConfigSummary();
$connected = $db->isConnected();
$tables = array();
$usersCount = null;
$employeeCount = null;
$attendanceCount = null;

if ($connected && $conn) {
    $res = $conn->query("SHOW TABLES");
    if ($res && $res instanceof mysqli_result) {
        while ($row = $res->fetch_row()) {
            $tables[] = $row[0];
        }
    }

    if (in_array('users', $tables, true)) {
        $q = $conn->query("SELECT COUNT(*) AS cnt FROM `users`");
        if ($q && $q instanceof mysqli_result) {
            $r = $q->fetch_assoc();
            $usersCount = (int) ($r['cnt'] ?? 0);
        }
    }
    if (in_array('employee', $tables, true)) {
        $q = $conn->query("SELECT COUNT(*) AS cnt FROM `employee`");
        if ($q && $q instanceof mysqli_result) {
            $r = $q->fetch_assoc();
            $employeeCount = (int) ($r['cnt'] ?? 0);
        }
    }
    if (in_array('attendance', $tables, true)) {
        $q = $conn->query("SELECT COUNT(*) AS cnt FROM `attendance`");
        if ($q && $q instanceof mysqli_result) {
            $r = $q->fetch_assoc();
            $attendanceCount = (int) ($r['cnt'] ?? 0);
        }
    }
}

echo json_encode(array(
    'status'           => 'ok',
    'php_version'      => PHP_VERSION,
    'db_connected'     => $connected,
    'db_host'          => $cfg['host'],
    'db_port'          => $cfg['port'],
    'db_name'          => $cfg['database'],
    'db_ssl'           => $cfg['ssl'],
    'db_error'         => $connected ? null : $db->getLastError(),
    'tables'           => $tables,
    'users_count'      => $usersCount,
    'employees_count'  => $employeeCount,
    'attendance_count' => $attendanceCount,
), JSON_PRETTY_PRINT);
