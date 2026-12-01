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
			<div class="alert alert-primary">Attendance List</div>
			<div class="modal fade" id="delete" tabindex="-1" role="dialog" aria-labelledby="myModallabel"></div>
			<div class="well col-lg-12">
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
								if ($row['log_type'] == 1) {
									$log = "TIME IN AM";
								} elseif ($row['log_type'] == 2) {
									$log = "TIME OUT AM";
								} elseif ($row['log_type'] == 3) {
									$log = "TIME IN PM";
								} elseif ($row['log_type'] == 4) {
									$log = "TIME OUT PM";
								}
					?>
						<tr>
							<td><?php echo htmlspecialchars($row['employee_no'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?php echo htmlentities($row['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?php echo !empty($row['datetime_log']) ? date("F d, Y", strtotime($row['datetime_log'])) : ''; ?></td>
							<td><?php echo $log; ?></td>
							<td><?php echo !empty($row['datetime_log']) ? date("h:i a", strtotime($row['datetime_log'])) : ''; ?></td>
							<td><center><button data-id="<?php echo (int) ($row['id'] ?? 0); ?>" class="btn btn-sm btn-outline-danger remove_log" type="button"><i class="fa fa-trash"></i></button></center></td>
						</tr>
					<?php
							}
						}
					?>
					</tbody>
				</table>
				<br />
				<br />
				<br />
			</div>
		</div>
	</body>
	<script type="text/javascript">
		$(document).ready(function(){
			$('#table').DataTable();
		});
	</script>
	<script type="text/javascript">
		$(document).ready(function(){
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
