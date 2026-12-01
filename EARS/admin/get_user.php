<?php
require_once 'db_connect.php';
ears_require_api_auth();

$data = array();
if ($conn) {
	$id  = isset($_POST['id']) ? (int) $_POST['id'] : 0;
	$get = $conn->query("SELECT `id`, `username`, `firstname`, `lastname` FROM `ears_users` WHERE `id` = {$id} LIMIT 1");
	if ($get && ears_is_result($get) && $get->num_rows > 0) {
		$data = $get->fetch_assoc() ?: array();
	}
	$conn->close();
}

echo json_encode($data);
