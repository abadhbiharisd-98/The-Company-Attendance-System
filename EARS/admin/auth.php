<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
if (!isset($_SESSION['login_id'])) {
	header('Location: index.php');
	exit;
}
require_once 'db_connect.php';

$user_name = 'Administrator';
if ($conn) {
	$loginId = (int) $_SESSION['login_id'];
	$user_qry = $conn->query("SELECT * FROM `users` WHERE `id` = {$loginId} LIMIT 1");
	if ($user_qry && $user_qry instanceof mysqli_result && $user_qry->num_rows > 0) {
		$user = $user_qry->fetch_assoc();
		if ($user) {
			$user_name = trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? ''));
			if ($user_name === '') {
				$user_name = $user['username'] ?? 'Administrator';
			}
		}
	}
}
