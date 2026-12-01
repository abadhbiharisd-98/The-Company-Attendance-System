<!DOCTYPE html>
<?php
	if (session_status() === PHP_SESSION_NONE) {
		session_start();
	}
	if (isset($_SESSION['login_id'])) {
		header('Location: home.php');
		exit;
	}
?>
<html lang="en">
	<head>
		<title>Admin Login | Employee Attendance Record System</title>
		<?php include 'header.php'; ?>
	</head>
	<body>
		<div id="main" class="bg-info">
		<div class="container">
			<div class="col-lg-12">
			<div class="row">
				<div class="col-md-6 offset-md-3">
					<div class="card login-field">
						<div class="card-header d-flex justify-content-between align-items-center">
							<h4 class="mb-0">Admin Login</h4>
							<a href="../index.php" class="btn btn-sm btn-outline-secondary">Attendance Kiosk</a>
						</div>
						<div class="card-body">
							<div id="login-msg"></div>
							<form id="login-frm">
								<div class="form-group">
									<label class="control-label">Username:</label>
									<input type="text" name="username" class="form-control" required />
								</div>
								<div class="form-group">
									<label class="control-label">Password:</label>
									<input type="password" maxlength="50" name="password" class="form-control" required />
								</div>
								<br />
								<button type="submit" class="btn btn-primary btn-block">Login <i class="fa fa-arrow-right"></i></button>
							</form>
						</div>
						<div class="card-footer text-center bg-light">
							<small><a href="../db_setup.php">Database Health &amp; 1-Click Installer</a></small>
						</div>
					</div>
				</div>
			</div>
			</div>
		</div>
		</div>
	</body>
	<script>
		$(document).ready(function(){
			var inAdminDir = window.location.pathname.indexOf('/admin/') !== -1;
			var loginEndpoint = inAdminDir ? 'login.php' : 'admin/login.php';
			var homeEndpoint = inAdminDir ? 'home.php' : 'admin/home.php';

			$('#login-frm').submit(function(e){
				e.preventDefault();
				$('#login-msg').html('');
				var $btn = $(this).find('button[type="submit"]');
				$btn.prop('disabled', true);

				$.ajax({
					url: loginEndpoint,
					method: 'POST',
					data: $(this).serialize(),
					error: function(err){
						console.log(err);
						$btn.prop('disabled', false);
						$('#login-msg').html('<div class="alert alert-danger">Connection error while signing in.</div>');
					},
					success: function(resp){
						var trimmed = String(resp).trim();
						if (resp === true || trimmed === '1' || trimmed === 'true') {
							window.location.replace(homeEndpoint);
						} else {
							$btn.prop('disabled', false);
							var errText = 'Invalid username or password.';
							try {
								var parsed = JSON.parse(trimmed);
								if (parsed && parsed.msg) {
									errText = parsed.msg;
								}
							} catch (e) {}
							$('#login-msg').html('<div class="alert alert-danger">' + errText + '</div>');
						}
					}
				});
			});
		});
	</script>
</html>
