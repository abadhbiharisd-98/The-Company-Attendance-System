<nav class="navbar navbar-header navbar-dark bg-dark">
	<div class="container-fluid">
		<div class="navbar-brand-wrap">
			<img src="../assets/img/brand_logo.jpg" alt="EARS Logo" class="navbar-brand-logo" />
			<span class="navbar-text text-white font-weight-bold mb-0">Employee Attendance Record System</span>
		</div>
		<div class="nav navbar-nav navbar-right">
			<a href="logout.php" class="btn btn-sm btn-outline-light">
				<?php echo htmlspecialchars($user_name ?? 'Administrator', ENT_QUOTES, 'UTF-8'); ?> <i class="fa fa-power-off ml-1"></i>
			</a>
		</div>
	</div>
</nav>
<div id="sidebar" class="bg-dark">
	<div class="sidebar-profile">
		<img src="../assets/img/brand_logo.jpg" alt="Admin Portal" />
		<div>
			<div class="font-weight-bold text-white small"><?php echo htmlspecialchars(ucwords($user_name ?? 'Administrator'), ENT_QUOTES, 'UTF-8'); ?></div>
			<div class="text-muted" style="font-size: 12px;">Admin Portal</div>
		</div>
	</div>
	<div id="sidebar-field">
		<a href="home.php" class="sidebar-item">
			<div class="sidebar-icon"><i class="fa fa-dashboard"></i></div> Dashboard
		</a>
	</div>
	<div id="sidebar-field">
		<a href="../kiosk.php" class="sidebar-item">
			<div class="sidebar-icon"><i class="fa fa-clock-o"></i></div> Attendance Kiosk
		</a>
	</div>
	<div id="sidebar-field">
		<a href="employee.php" class="sidebar-item">
			<div class="sidebar-icon"><i class="fa fa-columns"></i></div> Employee
		</a>
	</div>
	<div id="sidebar-field">
		<a href="attendance.php" class="sidebar-item">
			<div class="sidebar-icon"><i class="fa fa-list"></i></div> Attendance
		</a>
	</div>
	<div id="sidebar-field">
		<a href="users.php" class="sidebar-item">
			<div class="sidebar-icon"><i class="fa fa-users"></i></div> Users
		</a>
	</div>
</div>
<script>
	$(document).ready(function(){
		var loc = window.location.href.split('?')[0];
		$('#sidebar a').each(function(){
			if ($(this).attr('href') == loc.substr(loc.lastIndexOf("/") + 1)) {
				$(this).addClass('active');
			}
		});
	});
</script>
