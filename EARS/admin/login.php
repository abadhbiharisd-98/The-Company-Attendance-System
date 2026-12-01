<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
require_once 'db_connect.php';

if (!$conn) {
	$err = isset($db) ? $db->getLastError() : 'Unknown error';
	echo json_encode(array('status' => 0, 'msg' => 'Database connection failed: ' . $err));
	exit;
}

$username = isset($_POST['username']) ? trim((string) $_POST['username']) : '';
$password = isset($_POST['password']) ? (string) $_POST['password'] : '';

if ($username === '' || $password === '') {
	echo json_encode(array('status' => 0, 'msg' => 'Please enter both username and password.'));
	$conn->close();
	exit;
}

// Count users and auto-seed default admin if table exists but is empty
$usersCount = 0;
$cntQry     = $conn->query("SELECT COUNT(*) AS cnt FROM `ears_users`");
if ($cntQry && ears_is_result($cntQry)) {
	$cntRow     = $cntQry->fetch_assoc();
	$usersCount = (int) ($cntRow['cnt'] ?? 0);
}

if ($usersCount === 0) {
	$conn->query(
		"INSERT IGNORE INTO `ears_users` (`id`, `username`, `password`, `firstname`, `lastname`) VALUES
		(1, 'admin', 'admin123', 'Admin', 'Administrator'),
		(2, 'Sample', 'sample123', 'Sample', 'Sample')"
	);
	$cntQry = $conn->query("SELECT COUNT(*) AS cnt FROM `ears_users`");
	if ($cntQry && ears_is_result($cntQry)) {
		$cntRow     = $cntQry->fetch_assoc();
		$usersCount = (int) ($cntRow['cnt'] ?? 0);
	}
}

$uEsc = $conn->real_escape_string($username);
$qry  = $conn->query("SELECT * FROM `ears_users` WHERE LOWER(`username`) = LOWER('{$uEsc}') LIMIT 1");

if ($qry === false) {
	echo json_encode(array('status' => 0, 'msg' => 'Database query error: ' . ($conn->error ?: 'ears_users table unavailable. Please open db_setup.php.')));
	$conn->close();
	exit;
}

if (ears_is_result($qry) && $qry->num_rows > 0) {
	$login = $qry->fetch_assoc();
	if ($login) {
		$stored  = (string) ($login['password'] ?? '');
		$matched = ($password === $stored)
			|| (md5($password) === $stored)
			|| (password_verify($password, $stored));

		if ($matched) {
			foreach ($login as $k => $v) {
				if (!is_numeric($k) && $k !== 'password') {
					$_SESSION['login_' . $k] = $v;
				}
			}
			echo 1;
			$conn->close();
			exit;
		}
	}
}

$engine = isset($db) ? strtoupper($db->getDriver()) : 'DB';
echo json_encode(array(
	'status' => 0,
	'msg'    => "Invalid username or password. (Engine: {$engine}, Users in DB: {$usersCount})"
));
$conn->close();
