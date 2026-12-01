<?php
require_once 'db_connect.php';
ears_require_api_auth();

$data = array();
if (!$conn) {
	echo json_encode(array('status' => 2, 'msg' => 'Database connection unavailable.'));
	exit;
}

$eno  = isset($_POST['eno']) ? trim((string) $_POST['eno']) : '';
$type = isset($_POST['type']) ? (int) $_POST['type'] : 0;

if ($eno === '' || $type < 1 || $type > 4) {
	echo json_encode(array('status' => 2, 'msg' => 'Invalid employee number or log type.'));
	$conn->close();
	exit;
}

$enoEsc = $conn->real_escape_string($eno);
$qry = $conn->query("SELECT * FROM `ears_employee` WHERE `employee_no` = '{$enoEsc}' LIMIT 1");

if ($qry && ears_is_result($qry) && $qry->num_rows > 0) {
	$emp = $qry->fetch_assoc();
	if ($emp) {
		$empId    = (int) $emp['id'];
		$save_log = $conn->query("INSERT INTO `ears_attendance` (`log_type`, `employee_id`) VALUES ('{$type}', '{$empId}')");
		$employee = ucwords(trim(($emp['firstname'] ?? '') . ' ' . ($emp['lastname'] ?? '')));

		$log = '';
		if ($type === 1) {
			$log = 'time in this morning';
		} elseif ($type === 2) {
			$log = 'time out this morning';
		} elseif ($type === 3) {
			$log = 'time in this afternoon';
		} elseif ($type === 4) {
			$log = 'time out this afternoon';
		}

		if ($save_log) {
			$data['status'] = 1;
			$data['msg']    = htmlspecialchars($employee, ENT_QUOTES, 'UTF-8') . ', your ' . $log . ' has been recorded. <br/>';
		} else {
			$data['status'] = 2;
			$data['msg']    = 'Failed to record attendance: ' . $conn->error;
		}
	}
} else {
	$data['status'] = 2;
	$data['msg']    = 'Unknown Employee Number';
}

echo json_encode($data);
$conn->close();
