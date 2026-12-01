<?php
require_once 'db_connect.php';
ears_require_api_auth();

$data = array();
if (!$conn) {
	echo json_encode(array('status' => 2, 'msg' => 'Database connection unavailable.'));
	exit;
}

$id        = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$username  = $conn->real_escape_string(trim((string) ($_POST['username'] ?? '')));
$password  = $conn->real_escape_string((string) ($_POST['password'] ?? ''));
$firstname = $conn->real_escape_string(trim((string) ($_POST['firstname'] ?? '')));
$lastname  = $conn->real_escape_string(trim((string) ($_POST['lastname'] ?? '')));

if ($id <= 0) {
	$chkQry = $conn->query("SELECT `id` FROM `ears_users` WHERE `username` = '{$username}' LIMIT 1");
	$chk = ($chkQry && ears_is_result($chkQry)) ? $chkQry->num_rows : 0;
	if ($chk > 0) {
		$data['status'] = 2;
		$data['msg']    = 'Username already exist';
	} else {
		$save = $conn->query("INSERT INTO `ears_users` (`username`, `password`, `firstname`, `lastname`) VALUES ('{$username}', '{$password}', '{$firstname}', '{$lastname}')");
		if ($save) {
			$data['status'] = 1;
			$data['msg']    = 'Data successfully saved.';
		} else {
			$data['status'] = 2;
			$data['msg']    = 'Failed to save user: ' . $conn->error;
		}
	}
} else {
	$chkQry = $conn->query("SELECT `id` FROM `ears_users` WHERE `username` = '{$username}' AND `id` != {$id} LIMIT 1");
	$chk = ($chkQry && ears_is_result($chkQry)) ? $chkQry->num_rows : 0;
	if ($chk > 0) {
		$data['status'] = 2;
		$data['msg']    = 'Username already exist';
	} else {
		$save = $conn->query("UPDATE `ears_users` SET `username` = '{$username}', `password` = '{$password}', `firstname` = '{$firstname}', `lastname` = '{$lastname}' WHERE `id` = {$id}");
		if ($save) {
			$data['status'] = 1;
			$data['msg']    = 'Data successfully updated.';
		} else {
			$data['status'] = 2;
			$data['msg']    = 'Failed to update user: ' . $conn->error;
		}
	}
}

echo json_encode($data);
$conn->close();
