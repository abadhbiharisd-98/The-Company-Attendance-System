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

$uEsc = $conn->real_escape_string($username);
$pEsc = $conn->real_escape_string($password);
$qry  = $conn->query("SELECT * FROM `users` WHERE `username` = '{$uEsc}' AND `password` = '{$pEsc}' LIMIT 1");

if ($qry === false) {
	echo json_encode(array('status' => 0, 'msg' => 'Database query error: ' . ($conn->error ?: 'users table unavailable. Please open db_setup.php.')));
	$conn->close();
	exit;
}

if (ears_is_result($qry) && $qry->num_rows > 0) {
	$login = $qry->fetch_assoc();
	if ($login) {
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

echo json_encode(array('status' => 0, 'msg' => 'Invalid username or password.'));
$conn->close();
