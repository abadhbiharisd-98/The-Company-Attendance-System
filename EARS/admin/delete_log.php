<?php
require_once 'db_connect.php';
ears_require_api_auth();

if (!$conn) {
	echo json_encode(array('status' => 0, 'msg' => 'Database connection unavailable.'));
	exit;
}

$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$delete = $conn->query("DELETE FROM `ears_attendance` WHERE `id` = {$id}");
if ($delete) {
	echo json_encode(array('status' => 1, 'msg' => 'Data successfully deleted.'));
} else {
	echo json_encode(array('status' => 0, 'msg' => 'Delete failed: ' . $conn->error));
}
$conn->close();
