<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
if (isset($_SESSION['login_id'])) {
	header('Location: home.php');
	exit;
}
require_once 'db_connect.php';
$dbConnected = isset($db) && $db->isConnected();
$dbDriver    = isset($db) ? strtoupper($db->getDriver()) : 'NONE';
?>
<!DOCTYPE html>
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
						<img src="../assets/img/dashboard_banner.jpg" alt="Employee Attendance System" class="banner-img-top" />
						<div class="card-header bg-white d-flex justify-content-between align-items-center">
							<div class="d-flex align-items-center">
								<img src="../assets/img/brand_logo.jpg" alt="Logo" style="width:32px;height:32px;border-radius:8px;margin-right:10px;" />
								<h4 class="mb-0 font-weight-bold">Admin Login</h4>
							</div>
							<small class="text-muted">Attendance Portal</small>
						</div>
						<div class="card-body">
							<div id="login-msg"></div>
							<form id="login-frm" autocomplete="off">
								<div class="form-group">
									<label class="control-label font-weight-bold">Username:</label>
									<input type="text" name="username" id="username" class="form-control" placeholder="admin" required />
								</div>
								<div class="form-group">
									<label class="control-label font-weight-bold">Password:</label>
									<div class="input-group">
										<input type="password" maxlength="50" name="password" id="password" class="form-control" placeholder="admin123" required />
										<div class="input-group-append">
											<button class="btn btn-outline-secondary" type="button" id="toggle-pw" title="Show/Hide Password">
												<i class="fa fa-eye"></i>
											</button>
										</div>
									</div>
								</div>
								<button type="submit" class="btn btn-primary btn-block btn-lg mt-3">Login <i class="fa fa-arrow-right ml-1"></i></button>
							</form>
						</div>
						<div class="card-footer d-flex justify-content-between align-items-center bg-light">
							<small class="text-muted">DB: <strong><?php echo $dbConnected ? htmlspecialchars($dbDriver, ENT_QUOTES, 'UTF-8') . ' READY' : 'DISCONNECTED'; ?></strong></small>
							<small><a href="../db_setup.php">Database Health &amp; Setup</a></small>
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

			$('#toggle-pw').click(function(){
				var $pw = $('#password');
				var isPw = $pw.attr('type') === 'password';
				$pw.attr('type', isPw ? 'text' : 'password');
				$(this).find('i').toggleClass('fa-eye fa-eye-slash');
			});

			$('#login-frm').submit(function(e){
				e.preventDefault();
				$('#login-msg').html('');
				var $btn = $(this).find('button[type="submit"]');
				$btn.prop('disabled', true);

				$.ajax({
					url: loginEndpoint,
					method: 'POST',
					data: $(this).serialize(),
					error: function(xhr){
						console.log(xhr);
						$btn.prop('disabled', false);
						$('#login-msg').html('<div class="alert alert-danger">Connection error (HTTP ' + (xhr.status || 0) + ') while signing in.</div>');
					},
					success: function(resp){
						var trimmed = String(resp).trim();
						if (resp === true || trimmed === '1' || trimmed === 'true') {
							window.location.replace(homeEndpoint);
						} else {
							$btn.prop('disabled', false);
							var errText = '';
							try {
								var parsed = JSON.parse(trimmed);
								if (parsed && parsed.msg) {
									errText = parsed.msg;
								}
							} catch (e) {}
							if (!errText) {
								errText = 'Unexpected server response: ' + (trimmed ? trimmed.substring(0, 120) : '(empty)');
							}
							$('#login-msg').html('<div class="alert alert-danger"></div>');
							$('#login-msg .alert').text(errText);
						}
					}
				});
			});
		});
	</script>
</html>
