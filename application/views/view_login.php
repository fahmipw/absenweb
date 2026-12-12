<!-- Outer Row -->
<div class="row justify-content-center">

	<div class="col-xl-10 col-lg-12 col-md-9">

		<div class="card o-hidden border-0 shadow-lg my-5">
			<div class="card-body p-0">
				<!-- Nested Row within Card Body -->
				<div class="row">
					<div class="col-lg-6 d-none d-lg-flex align-items-center justify-content-center" style="background:#e6f4f1;min-height:520px">
						<div class="text-center px-5">
							<div style="font-size:4.5rem;color:#0f766e"><i class="fas fa-qrcode"></i></div>
							<div class="login-brand mt-3">ABSENSI QR+GPS</div>
							<p class="text-muted mt-2 mb-0">Check In / Check Out dengan QR Code harian<br>dan validasi lokasi GPS.</p>
						</div>
					</div>
					<div class="col-lg-6">
						<div class="p-4 p-md-5">
							<div class="text-center">
								<div class="login-brand mb-1"><i class="fas fa-qrcode"></i> ABSENSI QR+GPS<small><?= e($lembaga) ?></small></div><h1 class="h5 text-gray-900 mb-4 mt-3">Selamat Datang!</h1>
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
