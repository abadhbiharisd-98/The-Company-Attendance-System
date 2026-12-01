<?php
require_once 'db_connect.php';

$data = array();
if ($conn) {
	$id  = isset($_POST['id']) ? (int) $_POST['id'] : 0;
	$get = $conn->query("SELECT `id`, `username`, `firstname`, `lastname` FROM `users` WHERE `id` = {$id} LIMIT 1");
	if ($get && $get instanceof mysqli_result && $get->num_rows > 0) {
		$data = $get->fetch_assoc() ?: array();
	}
	$conn->close();
}

echo json_encode($data);
