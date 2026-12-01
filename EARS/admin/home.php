<?php
include 'auth.php';
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<title>Simple Employee Attendance Record System</title>
		<?php include 'header.php'; ?>
	</head>
	<body>
		<?php include 'nav_bar.php'; ?>
		<div class="container-fluid admin">
			<div class="alert alert-primary">Dashboard</div>
			<h5>Welcome <?php echo htmlspecialchars(ucwords($user_name ?? 'Administrator'), ENT_QUOTES, 'UTF-8'); ?> !</h5>
			<hr />
			<div class="row mt-3">
				<div class="col-md-4 mb-3">
					<a href="../kiosk.php" class="btn btn-info btn-block py-3">
						<i class="fa fa-clock-o"></i> Open Attendance Kiosk
					</a>
				</div>
				<div class="col-md-4 mb-3">
					<a href="employee.php" class="btn btn-primary btn-block py-3">
						<i class="fa fa-columns"></i> Manage Employees
					</a>
				</div>
				<div class="col-md-4 mb-3">
					<a href="attendance.php" class="btn btn-success btn-block py-3">
						<i class="fa fa-list"></i> View Attendance Logs
					</a>
				</div>
			</div>
		</div>
	</body>
</html>
