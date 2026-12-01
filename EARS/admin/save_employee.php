<?php
require_once 'db_connect.php';
ears_require_api_auth();

if (!$conn) {
	echo json_encode(array('status' => 0, 'msg' => 'Database connection unavailable.'));
	exit;
}

$id         = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$firstname  = $conn->real_escape_string(trim((string) ($_POST['firstname'] ?? '')));
$middlename = $conn->real_escape_string(trim((string) ($_POST['middlename'] ?? '')));
$lastname   = $conn->real_escape_string(trim((string) ($_POST['lastname'] ?? '')));
$department = $conn->real_escape_string(trim((string) ($_POST['department'] ?? '')));
$position   = $conn->real_escape_string(trim((string) ($_POST['position'] ?? '')));

if ($id <= 0) {
	$e_num = '';
	do {
		$e_num = date('Y') . '-' . mt_rand(1, 9999);
		$chkQry = $conn->query("SELECT `id` FROM `ears_employee` WHERE `employee_no` = '{$e_num}' LIMIT 1");
		$exists = ($chkQry && ears_is_result($chkQry)) ? $chkQry->num_rows : 0;
	} while ($exists > 0);

	$save = $conn->query("INSERT INTO `ears_employee` (`employee_no`, `firstname`, `middlename`, `lastname`, `department`, `position`) VALUES ('{$e_num}', '{$firstname}', '{$middlename}', '{$lastname}', '{$department}', '{$position}')");
	if ($save) {
		echo json_encode(array('status' => 1, 'msg' => 'Data successfully Saved'));
	} else {
		echo json_encode(array('status' => 0, 'msg' => 'Failed to save employee: ' . $conn->error));
	}
} else {
	$save = $conn->query("UPDATE `ears_employee` SET `firstname`='{$firstname}', `middlename`='{$middlename}', `lastname`='{$lastname}', `position`='{$position}', `department`='{$department}' WHERE `id` = {$id}");
	if ($save) {
		echo json_encode(array('status' => 1, 'msg' => 'Data successfully Updated'));
	} else {
		echo json_encode(array('status' => 0, 'msg' => 'Failed to update employee: ' . $conn->error));
	}
}

$conn->close();
