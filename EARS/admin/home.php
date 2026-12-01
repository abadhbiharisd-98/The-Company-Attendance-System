<!DOCTYPE html>
<?php
	include 'auth.php';
?>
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
		</div>
	</body>
</html>
