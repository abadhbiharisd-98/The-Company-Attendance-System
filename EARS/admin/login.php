<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
require_once 'db_connect.php';

if (!$conn) {
	echo json_encode(array('status' => 0, 'msg' => 'Database connection failed. Please run db_setup.php or check environment variables.'));
	exit;
}

$username = isset($_POST['username']) ? trim((string) $_POST['username']) : '';
$password = isset($_POST['password']) ? (string) $_POST['password'] : '';

if ($username === '' || $password === '') {
	echo 0;
	$conn->close();
	exit;
}

$stmt = $conn->prepare("SELECT * FROM `users` WHERE `username` = ? AND `password` = ? LIMIT 1");
if ($stmt) {
	$stmt->bind_param('ss', $username, $password);
	$stmt->execute();
	$qry = $stmt->get_result();

	if ($qry && $qry instanceof mysqli_result && $qry->num_rows > 0) {
		$login = $qry->fetch_assoc();
		if ($login) {
			foreach ($login as $k => $v) {
				if (!is_numeric($k) && $k !== 'password') {
					$_SESSION['login_' . $k] = $v;
				}
			}
			echo 1;
			$stmt->close();
			$conn->close();
			exit;
		}
	}
	$stmt->close();
}

echo 0;
$conn->close();
