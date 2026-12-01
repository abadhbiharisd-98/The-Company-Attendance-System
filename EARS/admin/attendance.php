<?php
	require_once 'auth.php';
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<title>Attendance List | Employee Attendance Record System</title>
		<?php include('header.php'); ?>
	</head>
	<body>
		<?php include('nav_bar.php'); ?>
		<div class="container-fluid admin">
			<div class="page-hero-card">
				<div class="page-hero-grid">
					<div class="page-hero-text">
						<span class="badge badge-success mb-2">Time &amp; Attendance Logs</span>
						<h4>Attendance Records</h4>
						<p>Track verified AM/PM check-in and check-out logs recorded across your company workforce.</p>
					</div>
					<img src="../assets/img/attendance_banner.jpg" alt="Attendance Records" class="page-hero-img" />
				</div>
			</div>

			<div class="ears-panel">
				<div class="d-flex justify-content-between align-items-center mb-3">
					<h5 class="mb-0 font-weight-bold">All Attendance Logs</h5>
					<a href="../kiosk.php" class="btn btn-info btn-sm"><i class="fa fa-clock-o mr-1"></i> Record New Entry</a>
				</div>
				<div class="table-responsive">
					<table id="table" class="table table-bordered table-striped">
						<thead>
							<tr>
								<th>Employee Number</th>
								<th>Name</th>
								<th>Date</th>
								<th>Log Type</th>
								<th>Time</th>
								<th>Action</th>
							</tr>
						</thead>
						<tbody>
						<?php
							$attendance_qry = $conn ? $conn->query("SELECT a.*, concat(e.firstname,' ',e.middlename,' ',e.lastname) as name, e.employee_no FROM `ears_attendance` a INNER JOIN `ears_employee` e ON a.employee_id = e.id") : false;
							if ($attendance_qry && ears_is_result($attendance_qry)) {
								while ($row = $attendance_qry->fetch_array()) {
									$log = 'UNKNOWN';
									$badgeClass = 'badge-secondary';
									if ($row['log_type'] == 1) {
										$log = "TIME IN AM";
										$badgeClass = 'badge-primary';
									} elseif ($row['log_type'] == 2) {
										$log = "TIME OUT AM";
										$badgeClass = 'badge-warning text-white';
									} elseif ($row['log_type'] == 3) {
										$log = "TIME IN PM";
										$badgeClass = 'badge-info';
									} elseif ($row['log_type'] == 4) {
										$log = "TIME OUT PM";
										$badgeClass = 'badge-success';
									}
						?>
							<tr>
								<td><span class="badge badge-light border"><?php echo htmlspecialchars($row['employee_no'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span></td>
								<td><?php echo htmlentities($row['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
								<td><?php echo !empty($row['datetime_log']) ? date("F d, Y", strtotime($row['datetime_log'])) : ''; ?></td>
								<td><span class="badge <?php echo $badgeClass; ?>"><?php echo $log; ?></span></td>
								<td><?php echo !empty($row['datetime_log']) ? date("h:i a", strtotime($row['datetime_log'])) : ''; ?></td>
								<td><center><button data-id="<?php echo (int) ($row['id'] ?? 0); ?>" class="btn btn-sm btn-outline-danger remove_log" type="button"><i class="fa fa-trash"></i></button></center></td>
							</tr>
						<?php
								}
							}
						?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</body>
	<script type="text/javascript">
		$(document).ready(function(){
			$('#table').DataTable();

			$('.remove_log').click(function(){
				var id = $(this).attr('data-id');
				var _conf = confirm("Are you sure to delete this data ?");
				if (_conf == true) {
					$.ajax({
						url: 'delete_log.php?id=' + id,
						error: function(err){ console.log(err); },
						success: function(resp){
							if (typeof resp !== 'undefined') {
								resp = typeof resp === 'string' ? JSON.parse(resp) : resp;
								if (resp.status == 1) {
									alert(resp.msg);
									location.reload();
								}
							}
						}
					});
				}
			});
		});
	</script>
</html>
