<nav class="navbar navbar-header navbar-dark bg-dark">
	<div class="container-fluid">
		<div class="navbar-header">
			<p class="navbar-text pull-right mb-0">Employee Attendance Record System</p>
		</div>
		<div class="nav navbar-nav navbar-right">
			<a href="logout.php" class="text-light"><?php echo htmlspecialchars($user_name ?? 'Administrator', ENT_QUOTES, 'UTF-8'); ?> <i class="fa fa-power-off"></i></a>
		</div>
	</div>
</nav>
<div id="sidebar" class="bg-dark">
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
