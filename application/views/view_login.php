<!-- Outer Row -->
<div class="row justify-content-center">

	<div class="col-xl-10 col-lg-12 col-md-9">

		<div class="card o-hidden border-0 shadow-lg my-5">
			<div class="card-body p-0">
				<!-- Nested Row within Card Body -->
				<div class="row">
					<div class="col-lg-6 d-none d-lg-block bg-login-imagexx">
						<img src="<?= asset_url(); ?>/images/login.png" height="100%" alt="">
					</div>
					<div class="col-lg-6">
						<div class="p-5">
							<div class="text-center">
								<h1 class="h4 text-gray-900 mb-4">Selamat Datang!</h1>
							</div>
							<?php if($this->session->flashdata('message')): ?>
								<?= $this->session->flashdata('message'); ?>
							<?php endif; ?>
							<form id="form1" name="form1" method="post" action="<?php echo site_url('home/ceklogin'); ?>" class="user">
<?= csrf_field_html() ?>
								<div class="form-group">
									<input type="email" class="form-control form-control-user" id="email" name="email" aria-describedby="emailHelp" placeholder="Masukkan alamat email">
								</div>
								<div class="form-group">
									<input type="password" class="form-control form-control-user" id="password" name="password" placeholder="Kata sandi">
								</div>
								<button type="submit" class="btn btn-primary btn-user btn-block">
									Login
								</button>
								<hr>
							<div class="text-center">
								<a class="small" href="<?php echo site_url('home'); ?>">Kembali ke Beranda</a>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

	</div>

</div>
