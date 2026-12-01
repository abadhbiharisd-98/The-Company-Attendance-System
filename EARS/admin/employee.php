<?php
	require_once 'auth.php';
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<title>Employee List | Employee Attendance Record System</title>
		<?php include('header.php'); ?>
	</head>
	<body>
		<?php include('nav_bar.php'); ?>

		<div class="container-fluid admin">
			<div class="page-hero-card">
				<div class="page-hero-grid">
					<div class="page-hero-text">
						<span class="badge badge-primary mb-2">Staff Directory</span>
						<h4>Employee Management</h4>
						<p>Add new employees, auto-generate unique employee numbers, and keep department &amp; position records updated.</p>
					</div>
					<img src="../assets/img/employee_banner.jpg" alt="Employee Directory" class="page-hero-img" />
				</div>
			</div>

			<div class="ears-panel">
				<div class="d-flex justify-content-between align-items-center mb-3">
					<h5 class="mb-0 font-weight-bold">Registered Employees</h5>
					<button class="btn btn-success btn-sm" type="button" id="new_emp_btn"><span class="fa fa-plus mr-1"></span> Add New Employee</button>
				</div>
				<div class="table-responsive">
					<table id="table" class="table table-bordered table-striped">
						<thead>
							<tr>
								<th>Employee No</th>
								<th>Firstname</th>
								<th>Middlename</th>
								<th>Lastname</th>
								<th>Department</th>
								<th>Position</th>
								<th>Action</th>
							</tr>
						</thead>
						<tbody>
							<?php
								$employee_qry = $conn ? $conn->query("SELECT * FROM `ears_employee`") : false;
								if ($employee_qry && ears_is_result($employee_qry)) {
									while ($row = $employee_qry->fetch_array()) {
							?>
							<tr>
								<td><span class="badge badge-light border"><?php echo htmlspecialchars($row['employee_no'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span></td>
								<td><?php echo htmlspecialchars($row['firstname'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
								<td><?php echo htmlspecialchars($row['middlename'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
								<td><?php echo htmlspecialchars($row['lastname'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
								<td><?php echo htmlspecialchars($row['department'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
								<td><?php echo htmlspecialchars($row['position'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
								<td>
									<center>
										<button class="btn btn-sm btn-outline-primary edit_employee" data-id="<?php echo (int) ($row['id'] ?? 0); ?>" type="button"><i class="fa fa-edit"></i></button>
										<button class="btn btn-sm btn-outline-danger remove_employee" data-id="<?php echo (int) ($row['id'] ?? 0); ?>" type="button"><i class="fa fa-trash"></i></button>
									</center>
								</td>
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

		<div class="modal fade" id="new_employee" tabindex="-1" role="dialog">
			<div class="modal-dialog modal-centered" role="document">
				<div class="modal-content">
					<div class="modal-header">
						<h4 class="modal-title" id="myModallabel">Add new Employee</h4>
						<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
					</div>
					<form id="employee_frm">
						<div class="modal-body">
							<div class="form-group">
								<label>Firstname</label>
								<input type="hidden" name="id" />
								<input type="text" name="firstname" required="required" class="form-control" />
							</div>
							<div class="form-group">
								<label>Middlename</label>
								<input type="text" name="middlename" placeholder="(optional)" class="form-control" />
							</div>
							<div class="form-group">
								<label>Lastname:</label>
								<input type="text" name="lastname" required="required" class="form-control" />
							</div>
							<div class="form-group">
								<label>Department</label>
								<input type="text" name="department" required="required" class="form-control" />
							</div>
							<div class="form-group">
								<label>Position</label>
								<input type="text" name="position" required="required" class="form-control" />
							</div>
						</div>
						<div class="modal-footer">
							<button class="btn btn-primary" name="save"><span class="glyphicon glyphicon-save"></span> Save</button>
						</div>
					</form>
				</div>
			</div>
		</div>
	</body>
	<script type="text/javascript">
		$(document).ready(function(){
			$('#table').DataTable();

			$('#employee_frm').submit(function(e){
				e.preventDefault();
				$('#employee_frm [name="save"]').attr('disabled', true).html('Saving');
				$.ajax({
					url: 'save_employee.php',
					method: "POST",
					data: $(this).serialize(),
					error: function(err){
						console.log(err);
						$('#employee_frm [name="save"]').attr('disabled', false).html('Save');
					},
					success: function(resp){
						if (typeof resp !== 'undefined') {
							resp = typeof resp === 'string' ? JSON.parse(resp) : resp;
							if (resp.status == 1) {
								alert(resp.msg);
								location.reload();
							} else {
								alert(resp.msg || 'Error saving employee.');
								$('#employee_frm [name="save"]').attr('disabled', false).html('Save');
							}
						}
					}
				});
			});

			$('.remove_employee').click(function(){
				var id = $(this).attr('data-id');
				var _conf = confirm("Are you sure to delete this data ?");
				if (_conf == true) {
					$.ajax({
						url: 'delete_employee.php?id=' + id,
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

			$('.edit_employee').click(function(){
				var id = $(this).attr('data-id');
				$.ajax({
					url: 'get_employee.php',
					method: "POST",
					data: { id: id },
					error: function(err){ console.log(err); },
					success: function(resp){
						if (typeof resp !== 'undefined') {
							resp = typeof resp === 'string' ? JSON.parse(resp) : resp;
							$('[name="id"]').val(resp.id);
							$('[name="firstname"]').val(resp.firstname);
							$('[name="lastname"]').val(resp.lastname);
							$('[name="middlename"]').val(resp.middlename);
							$('[name="department"]').val(resp.department);
							$('[name="position"]').val(resp.position);
							$('#new_employee .modal-title').html('Edit Employee');
							$('#new_employee').modal('show');
						}
					}
				});
			});

			$('#new_emp_btn').click(function(){
				$('[name="id"]').val('');
				$('[name="firstname"]').val('');
				$('[name="lastname"]').val('');
				$('[name="middlename"]').val('');
				$('[name="department"]').val('');
				$('[name="position"]').val('');
				$('#new_employee .modal-title').html('Add New Employee');
				$('#new_employee').modal('show');
			});
		});
	</script>
</html>
