<?php
	require_once 'auth.php';
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<title>Users | Employee Attendance Record System</title>
		<meta charset="utf-8" />
		<?php include 'header.php'; ?>
	</head>
	<body>
		<?php include 'nav_bar.php'; ?>
		<div class="container-fluid admin">
			<div class="page-hero-card">
				<div class="page-hero-grid">
					<div class="page-hero-text">
						<span class="badge badge-dark mb-2">Access Control</span>
						<h4>Administrator Accounts</h4>
						<p>Manage admin credentials and portal access permissions for your attendance management team.</p>
					</div>
					<img src="../assets/img/users_banner.jpg" alt="Administrator Accounts" class="page-hero-img" />
				</div>
			</div>

			<div class="ears-panel">
				<div class="d-flex justify-content-between align-items-center mb-3">
					<h5 class="mb-0 font-weight-bold">Authorized Users</h5>
					<button type="button" class="btn btn-primary btn-sm" id="new_user"><i class="fa fa-plus mr-1"></i> Add New User</button>
				</div>
				<div class="table-responsive">
					<table id="table" class="table table-bordered table-striped">
						<thead>
							<tr>
								<th>Username</th>
								<th>Firstname</th>
								<th>Lastname</th>
								<th>Action</th>
							</tr>
						</thead>
						<tbody>
						<?php
							$user_qry = $conn ? $conn->query("SELECT * FROM `ears_users`") : false;
							if ($user_qry && ears_is_result($user_qry)) {
								while ($row = $user_qry->fetch_array()) {
						?>
							<tr>
								<td><strong><?php echo htmlspecialchars($row['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></strong></td>
								<td><?php echo htmlspecialchars($row['firstname'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
								<td><?php echo htmlentities($row['lastname'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
								<td>
									<center>
										<button class="btn btn-sm btn-outline-primary edit_user" data-id="<?php echo (int) ($row['id'] ?? 0); ?>" type="button"><i class="fa fa-edit"></i></button>
										<button class="btn btn-sm btn-outline-danger remove_user" data-id="<?php echo (int) ($row['id'] ?? 0); ?>" type="button"><i class="fa fa-trash"></i></button>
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

		<div class="modal fade" id="manage_user" tabindex="-1" role="dialog" aria-labelledby="manage_userlabel">
			<div class="modal-dialog" role="document">
				<div class="modal-content panel-primary">
					<div class="modal-header panel-heading">
						<h4 class="modal-title"></h4>
						<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
					</div>
					<form id="user-frm">
						<div class="modal-body">
							<input type="hidden" name="id">
							<div class="form-group">
								<label>Username:</label>
								<input type="text" required="required" name="username" class="form-control" />
							</div>
							<div class="form-group">
								<label>Password:</label>
								<input type="password" maxlength="50" required="required" name="password" class="form-control" />
							</div>
							<div class="form-group">
								<label>Firstname:</label>
								<input type="text" name="firstname" required class="form-control" />
							</div>
							<div class="form-group">
								<label>Lastname:</label>
								<input type="text" name="lastname" required="required" class="form-control" />
							</div>
						</div>
						<div class="modal-footer">
							<button class="btn btn-primary" name="save">Save</button>
						</div>
					</form>
				</div>
			</div>
		</div>
	</body>
	<script type="text/javascript">
		$(document).ready(function(){
			$('#table').DataTable();

			$('#user-frm').submit(function(e){
				e.preventDefault();
				$('#user-frm [name="save"]').attr('disabled', true).html('Saving');
				$.ajax({
					url: 'save_user.php',
					method: "POST",
					data: $(this).serialize(),
					error: function(err){
						console.log(err);
						$('#user-frm [name="save"]').attr('disabled', false).html('Save');
					},
					success: function(resp){
						if (typeof resp !== 'undefined') {
							resp = typeof resp === 'string' ? JSON.parse(resp) : resp;
							if (resp.status == 1) {
								alert(resp.msg);
								location.reload();
							} else {
								alert(resp.msg || 'Unable to save user.');
								$('#user-frm [name="save"]').attr('disabled', false).html('Save');
							}
						}
					}
				});
			});

			$('.remove_user').click(function(){
				var id = $(this).attr('data-id');
				var _conf = confirm("Are you sure to delete this data ?");
				if (_conf == true) {
					$.ajax({
						url: 'delete_user.php?id=' + id,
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

			$('.edit_user').click(function(){
				var id = $(this).attr('data-id');
				$.ajax({
					url: 'get_user.php',
					method: "POST",
					data: { id: id },
					error: function(err){ console.log(err); },
					success: function(resp){
						if (typeof resp !== 'undefined') {
							resp = typeof resp === 'string' ? JSON.parse(resp) : resp;
							$('[name="id"]').val(resp.id);
							$('[name="firstname"]').val(resp.firstname);
							$('[name="lastname"]').val(resp.lastname);
							$('[name="username"]').val(resp.username);
							$('#manage_user .modal-title').html('Edit User');
							$('#manage_user').modal('show');
						}
					}
				});
			});

			$('#new_user').click(function(){
				$('[name="id"]').val('');
				$('[name="firstname"]').val('');
				$('[name="lastname"]').val('');
				$('[name="username"]').val('');
				$('[name="password"]').val('');
				$('#manage_user .modal-title').html('Add New User');
				$('#manage_user').modal('show');
			});
		});
	</script>
</html>
