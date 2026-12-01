<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
if (isset($_SESSION['login_id'])) {
	header('Location: admin/home.php');
	exit;
}
header('Location: admin/index.php');
exit;
