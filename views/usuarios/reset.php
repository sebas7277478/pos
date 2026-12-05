<!DOCTYPE html>
<html lang="en">

<head>
	<!-- Required meta tags -->
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<!--favicon-->
	<link rel="shortcut icon" type="image/x-icon" href="<?php echo BASE_URL; ?>assets/images/favicon.ico">
	<!-- loader-->
	<link href="<?php echo BASE_URL; ?>assets/css/pace.min.css" rel="stylesheet" />
	<script src="<?php echo BASE_URL; ?>assets/js/pace.min.js"></script>
	<!-- Bootstrap CSS -->
	<link href="<?php echo BASE_URL; ?>assets/css/bootstrap.min.css" rel="stylesheet">
	<link href="<?php echo BASE_URL; ?>assets/css/bootstrap-extended.css" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
	<link href="<?php echo BASE_URL; ?>assets/css/app.css" rel="stylesheet">
	<link href="<?php echo BASE_URL; ?>assets/css/icons.css" rel="stylesheet">
	<title><?php echo $data['title']; ?></title>
</head>

<body>
	<!-- wrapper -->
	<div class="wrapper">
		<div class="authentication-reset-password d-flex align-items-center justify-content-center">
			<div class="row">
				<div class="col-12 col-lg-10 mx-auto">
					<div class="card">
						<div class="row g-0">
							<div class="col-lg-5 border-end">
								<div class="card-body">
									<div class="p-5">
										<div class="text-start">
											<img src="<?php echo BASE_URL; ?>assets/images/logo-img.png" width="180" alt="">
										</div>
										<?php if ($data['enlaceInvalido']) { ?>
										<h4 class="mt-5 font-weight-bold">Enlace no válido</h4>
										<p class="text-muted">El enlace venció, ya se usó o está incompleto. Pida uno nuevo desde "¿Olvidaste tu contraseña?".</p>
										<div class="d-grid gap-2">
											<a href="<?php echo BASE_URL; ?>principal/forgot" class="btn btn-primary">Pedir un enlace nuevo</a>
											<a href="<?php echo BASE_URL; ?>" class="btn btn-light"><i class='bx bx-arrow-back mr-1'></i>Volver al inicio</a>
										</div>
										<?php } else { ?>
										<input type="hidden" id="token" value="<?php echo htmlspecialchars($data['token'], ENT_QUOTES); ?>">
										<h4 class="mt-5 font-weight-bold">Nueva contraseña</h4>
										<p class="text-muted">Escriba su nueva contraseña (mínimo 8 caracteres).</p>
										<div class="mb-3 mt-5">
											<label class="form-label">Nueva Clave <span class="text-danger fw-bold">*</span></label>
											<input type="password" class="form-control" id="nueva_clave" placeholder="Nueva contraseña" autocomplete="new-password" />
										</div>
										<div class="mb-3">
											<label class="form-label">Confirmar Clave <span class="text-danger fw-bold">*</span></label>
											<input type="password" class="form-control" id="confirmar_clave" placeholder="Repita la contraseña" autocomplete="new-password" />
										</div>
										<div class="d-grid gap-2">
											<button type="button" class="btn btn-primary" id="btnAccion">Cambiar contraseña</button> <a href="<?php echo BASE_URL; ?>" class="btn btn-light"><i class='bx bx-arrow-back mr-1'></i>Volver al inicio</a>
										</div>
										<?php } ?>
									</div>
								</div>
							</div>
							<div class="col-lg-7">
								<img src="<?php echo BASE_URL; ?>assets/images/login-images/forgot-password-frent-img.jpg" class="card-img login-img h-100" alt="...">
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<!-- end wrapper -->
	<script>
		const base_url = '<?php echo BASE_URL; ?>';
		const CSRF_TOKEN = '<?php echo CSRF_TOKEN; ?>';
	</script>
	<script src="<?php echo BASE_URL . 'assets/js/sweetalert2.all.min.js'; ?>"></script>
	<script src="<?php echo BASE_URL . 'assets/js/api.js'; ?>"></script>
	<script src="<?php echo BASE_URL . 'assets/js/restablecer.js'; ?>"></script>
</body>

</html>