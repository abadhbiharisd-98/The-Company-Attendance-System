<?php
include 'auth.php';

$empCount = 0;
$attCount = 0;
$usrCount = 0;

if ($conn) {
	$q1 = $conn->query("SELECT COUNT(*) AS cnt FROM `ears_employee`");
	if ($q1 && ears_is_result($q1)) {
		$r = $q1->fetch_assoc();
		$empCount = (int) ($r['cnt'] ?? 0);
	}
	$q2 = $conn->query("SELECT COUNT(*) AS cnt FROM `ears_attendance`");
	if ($q2 && ears_is_result($q2)) {
		$r = $q2->fetch_assoc();
		$attCount = (int) ($r['cnt'] ?? 0);
	}
	$q3 = $conn->query("SELECT COUNT(*) AS cnt FROM `ears_users`");
	if ($q3 && ears_is_result($q3)) {
		$r = $q3->fetch_assoc();
		$usrCount = (int) ($r['cnt'] ?? 0);
	}
}
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<title>Dashboard | Employee Attendance Record System</title>
		<?php include 'header.php'; ?>
	</head>
	<body>
		<?php include 'nav_bar.php'; ?>
		<div class="container-fluid admin">
			<div class="page-hero-card">
				<div class="page-hero-grid">
					<div class="page-hero-text">
						<span class="badge badge-primary mb-2">Admin Dashboard</span>
						<h4>Welcome back, <?php echo htmlspecialchars(ucwords($user_name ?? 'Administrator'), ENT_QUOTES, 'UTF-8'); ?>!</h4>
						<p>Manage company employees, monitor daily AM/PM attendance logs, and operate the live check-in kiosk from one central workspace.</p>
					</div>
					<img src="../assets/img/dashboard_banner.jpg" alt="Attendance Dashboard" class="page-hero-img" />
				</div>
			</div>

			<div class="row mb-4">
				<div class="col-md-4 mb-3">
					<div class="kpi-card">
						<div>
							<div class="text-muted small font-weight-bold">TOTAL EMPLOYEES</div>
							<h3 class="mb-0 font-weight-bold text-dark"><?php echo $empCount; ?></h3>
						</div>
						<div class="kpi-icon bg-primary text-white"><i class="fa fa-users"></i></div>
					</div>
				</div>
				<div class="col-md-4 mb-3">
					<div class="kpi-card">
						<div>
							<div class="text-muted small font-weight-bold">ATTENDANCE RECORDS</div>
							<h3 class="mb-0 font-weight-bold text-dark"><?php echo $attCount; ?></h3>
						</div>
						<div class="kpi-icon bg-success text-white"><i class="fa fa-calendar-check-o"></i></div>
					</div>
				</div>
				<div class="col-md-4 mb-3">
					<div class="kpi-card">
						<div>
							<div class="text-muted small font-weight-bold">ADMIN ACCOUNTS</div>
							<h3 class="mb-0 font-weight-bold text-dark"><?php echo $usrCount; ?></h3>
						</div>
						<div class="kpi-icon bg-info text-white"><i class="fa fa-shield"></i></div>
					</div>
				</div>
			</div>

			<div class="row">
				<div class="col-md-6 col-lg-3 mb-4">
					<div class="action-card">
						<img src="../assets/img/kiosk_banner.jpg" alt="Attendance Kiosk" />
						<div class="action-card-body">
							<div>
								<h6 class="font-weight-bold mb-1">Attendance Kiosk</h6>
								<p class="text-muted small mb-3">Record employee AM/PM time-in and time-out entries.</p>
							</div>
							<a href="../kiosk.php" class="btn btn-info btn-sm btn-block">Open Kiosk</a>
						</div>
					</div>
				</div>
				<div class="col-md-6 col-lg-3 mb-4">
					<div class="action-card">
						<img src="../assets/img/employee_banner.jpg" alt="Employees" />
						<div class="action-card-body">
							<div>
								<h6 class="font-weight-bold mb-1">Employees</h6>
								<p class="text-muted small mb-3">Add, edit, or manage employee numbers &amp; roles.</p>
							</div>
							<a href="employee.php" class="btn btn-primary btn-sm btn-block">Manage Employees</a>
						</div>
					</div>
				</div>
				<div class="col-md-6 col-lg-3 mb-4">
					<div class="action-card">
						<img src="../assets/img/attendance_banner.jpg" alt="Attendance Logs" />
						<div class="action-card-body">
							<div>
								<h6 class="font-weight-bold mb-1">Attendance Logs</h6>
								<p class="text-muted small mb-3">Inspect daily timestamps and AM/PM punch history.</p>
							</div>
							<a href="attendance.php" class="btn btn-success btn-sm btn-block">View Logs</a>
						</div>
					</div>
				</div>
				<div class="col-md-6 col-lg-3 mb-4">
					<div class="action-card">
						<img src="../assets/img/users_banner.jpg" alt="Administrator Users" />
						<div class="action-card-body">
							<div>
								<h6 class="font-weight-bold mb-1">Admin Users</h6>
								<p class="text-muted small mb-3">Control administrator accounts and portal access.</p>
							</div>
							<a href="users.php" class="btn btn-dark btn-sm btn-block">Manage Users</a>
						</div>
					</div>
				</div>
			</div>
		</div>
	</body>
</html>
