<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
if (!isset($_SESSION['login_id'])) {
	header('Location: admin/index.php');
	exit;
}
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<title>Attendance Kiosk | Employee Attendance Record System</title>
		<?php include('header.php'); ?>
	</head>
	<body>
		<div id="main" class="bg-info">
		<div class="container-fluid admin2">

			<div class="attendance_log_field">

				<div id="company-logo-field" class="mb-4">
					<img src="assets/img/brand_logo.jpg" alt="Company Logo" />
					<h4>Employee Attendance Record System</h4>
				</div>
				<div class="col-md-5 offset-md-3" style="margin: 0 auto;">
					<div class="card kiosk-card">
						<img src="assets/img/kiosk_banner.jpg" alt="Employee Check-In Kiosk" class="banner-img-top" />
						<div class="card-body">
							<div class="text-center mb-3">
								<span class="badge badge-info mb-1">LIVE TIME CLOCK</span>
								<h4 class="font-weight-bold text-dark"><?php echo date('F d, Y'); ?> <span id="now" class="text-primary"></span></h4>
							</div>
							<div class="col-md-12">
								<div class="text-center mb-3" id="log_display"></div>
									<form action="" id="att-log-frm">
										<div class="form-group">
											<label for="eno" class="control-label font-weight-bold">Enter your Employee Number</label>
											<input type="text" id="eno" name="eno" class="form-control form-control-lg" placeholder="e.g. 2020-3438">
										</div>
										<div class="row text-center mt-3">
											<div class="col-6 col-sm-3 mb-2">
												<button type="button" class="btn btn-primary btn-block log_now" data-id="1">IN AM</button>
											</div>
											<div class="col-6 col-sm-3 mb-2">
												<button type="button" class="btn btn-warning btn-block text-white log_now" data-id="2">OUT AM</button>
											</div>
											<div class="col-6 col-sm-3 mb-2">
												<button type="button" class="btn btn-info btn-block log_now" data-id="3">IN PM</button>
											</div>
											<div class="col-6 col-sm-3 mb-2">
												<button type="button" class="btn btn-success btn-block log_now" data-id="4">OUT PM</button>
											</div>
										</div>
										<div class="loading mt-2" style="display: none"><center>Please wait...</center></div>
									</form>
							</div>
						</div>
						<div class="card-footer d-flex justify-content-between align-items-center bg-light">
							<a href="admin/home.php" class="btn btn-sm btn-outline-primary">&larr; Dashboard</a>
							<a href="admin/logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
						</div>
					</div>
				</div>
			</div>
		</div>
		</div>
	</body>
	<script>
		$(document).ready(function(){
			setInterval(function(){
				var time = new Date();
				var now = time.toLocaleString('en-US', { hour: 'numeric', minute: 'numeric', second: 'numeric', hour12: true });
				$('#now').html(now);
			}, 500);

			$('.log_now').each(function(){
				$(this).click(function(){
					var _this = $(this);
					var eno = $('[name="eno"]').val();
					if (eno == '') {
						alert("Please enter your employee number");
					} else {
						$('.log_now').hide();
						$('.loading').show();
						$.ajax({
							url: './admin/time_log.php',
							method: 'POST',
							data: { type: _this.attr('data-id'), eno: eno },
							error: function(err){
								console.log(err);
								$('.log_now').show();
								$('.loading').hide();
								alert('Request failed. Please check database connection.');
							},
							success: function(resp){
								if (typeof resp !== 'undefined') {
									try {
										resp = typeof resp === 'string' ? JSON.parse(resp) : resp;
									} catch (e) {
										$('.log_now').show();
										$('.loading').hide();
										alert('Unexpected server response.');
										return;
									}

									if (resp.status == 1) {
										$('[name="eno"]').val('');
										$('#log_display').html('<div class="alert alert-success py-2">' + resp.msg + '</div>');
										$('.log_now').show();
										$('.loading').hide();
										setTimeout(function(){
											$('#log_display').html('');
										}, 5000);
									} else {
										alert(resp.msg || 'Unable to log attendance.');
										$('.log_now').show();
										$('.loading').hide();
									}
								}
							}
						});
					}
				});
			});
		});
	</script>
</html>
