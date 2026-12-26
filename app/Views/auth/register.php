<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="rentara-auth-page rentara-register-page">

    <div class="container py-4">

        <div class="row g-0 rentara-auth-layout">

    <!-- Visual Branding Rentara -->
    <div class="col-lg-5 rentara-auth-visual">

        <div class="rentara-auth-visual-content">

            <div class="rentara-auth-brand">

                <i class="bi bi-compass"></i>

                Rentara

            </div>

            <p class="rentara-auth-visual-label">

                YOUR NEXT ADVENTURE

            </p>

            <h2>

                Jelajahi<br>
                Lebih Jauh.

            </h2>

            <div class="rentara-auth-divider"></div>

            <p class="rentara-auth-visual-description">

                Setiap perjalanan besar dimulai
                dengan satu langkah kecil.
                Mulai petualangan barumu
                bersama Rentara.

            </p>

        </div>

    </div>

    <!-- Form Registrasi -->
    <div class="col-lg-7 rentara-auth-form">

                <div class="card border-0
                            shadow-sm rounded-4">

                    <div class="card-body p-4 p-md-5">

                        <!-- Judul Registrasi -->
                        <div class="text-center mb-4">

                            <div class="rounded-circle
                                        d-flex
                                        align-items-center
                                        justify-content-center
                                        mx-auto mb-3"
                                 style="width: 80px;
                                        height: 80px;
                                        background-color: #E8EFE8;">

                                <i class="bi bi-person-plus fs-1"></i>

                            </div>

                            <p class="rentara-auth-label">
                                JOIN THE ADVENTURE
                            </p>

                            <h2 class="rentara-auth-title">
                                Buat Akun Baru
                            </h2>

                            <p class="text-secondary">

                                Daftar dan mulai petualanganmu
                                bersama kami.

                            </p>

                        </div>

                        <!-- Pesan Kesalahan -->
                        <?php if (!empty($error)): ?>

                            <div class="alert alert-danger">

                                <i class="bi bi-exclamation-circle me-2"></i>

                                <?= htmlspecialchars(
                                    $error,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>

                            </div>

                        <?php endif; ?>

                        <!-- Form Registrasi -->
                        <form method="POST"
                              action="index.php?page=register-process">

                            <!-- CSRF Token -->
                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= htmlspecialchars(
                                       Session::csrfToken(),
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ); ?>">

                            <!-- Nama Lengkap -->
                            <div class="mb-3">

                                <label for="nama_lengkap"
                                       class="form-label fw-semibold">

                                    Nama Lengkap
                                    <span class="text-danger">*</span>

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">

                                        <i class="bi bi-person"></i>

                                    </span>

                                    <input type="text"
                                           id="nama_lengkap"
                                           name="nama_lengkap"
                                           class="form-control <?= isset(
                                               $errors['nama_lengkap']
                                           ) ? 'is-invalid' : ''; ?>"
                                           placeholder="Masukkan nama lengkap"
                                           minlength="3"
                                           maxlength="100"
                                           autocomplete="name"
                                           value="<?= htmlspecialchars(
                                               $old['nama_lengkap'] ?? '',
                                               ENT_QUOTES,
                                               'UTF-8'
                                           ); ?>"
                                           required>

                                    <?php if (isset($errors['nama_lengkap'])): ?>

                                        <div class="invalid-feedback">

                                            <?= htmlspecialchars(
                                                $errors['nama_lengkap'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ); ?>

                                        </div>

                                    <?php endif; ?>

                                </div>

                            </div>

                            <!-- Email -->
                            <div class="mb-3">

                                <label for="email"
                                       class="form-label fw-semibold">

                                    Email
                                    <span class="text-danger">*</span>

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">

                                        <i class="bi bi-envelope"></i>

                                    </span>

                                    <input type="email"
                                           id="email"
                                           name="email"
                                           class="form-control <?= isset(
                                               $errors['email']
                                           ) ? 'is-invalid' : ''; ?>"
                                           placeholder="Masukkan email aktif"
                                           maxlength="150"
                                           autocomplete="email"
                                           value="<?= htmlspecialchars(
                                               $old['email'] ?? '',
                                               ENT_QUOTES,
                                               'UTF-8'
                                           ); ?>"
                                           required>

                                    <?php if (isset($errors['email'])): ?>

                                        <div class="invalid-feedback">

                                            <?= htmlspecialchars(
                                                $errors['email'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ); ?>

                                        </div>

                                    <?php endif; ?>

                                </div>

                            </div>

                            <!-- Nomor Telepon -->
                            <div class="mb-3">

                                <label for="nomor_telepon"
                                       class="form-label fw-semibold">

                                    Nomor Telepon
                                    <span class="text-danger">*</span>

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">

                                        <i class="bi bi-telephone"></i>

                                    </span>

                                    <input type="tel"
                                           id="nomor_telepon"
                                           name="nomor_telepon"
                                           class="form-control <?= isset(
                                               $errors['nomor_telepon']
                                           ) ? 'is-invalid' : ''; ?>"
                                           placeholder="Contoh: 081234567890"
                                           maxlength="16"
                                           autocomplete="tel"
                                           value="<?= htmlspecialchars(
                                               $old['nomor_telepon'] ?? '',
                                               ENT_QUOTES,
                                               'UTF-8'
                                           ); ?>"
                                           required>

                                    <?php if (isset($errors['nomor_telepon'])): ?>

                                        <div class="invalid-feedback">

                                            <?= htmlspecialchars(
                                                $errors['nomor_telepon'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ); ?>

                                        </div>

                                    <?php endif; ?>

                                </div>

                            </div>

                            <!-- Alamat -->
                            <div class="mb-3">

                                <label for="alamat"
                                       class="form-label fw-semibold">

                                    Alamat

                                    <span class="text-secondary fw-normal">
                                        (Opsional)
                                    </span>

                                </label>

                                <textarea id="alamat"
                                          name="alamat"
                                          class="form-control <?= isset(
                                              $errors['alamat']
                                          ) ? 'is-invalid' : ''; ?>"
                                          rows="3"
                                          maxlength="1000"
                                          autocomplete="street-address"
                                          placeholder="Masukkan alamat lengkap"><?= htmlspecialchars(
                                              $old['alamat'] ?? '',
                                              ENT_QUOTES,
                                              'UTF-8'
                                          ); ?></textarea>

                                <?php if (isset($errors['alamat'])): ?>

                                    <div class="invalid-feedback">

                                        <?= htmlspecialchars(
                                            $errors['alamat'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="row">

                                <!-- Password -->
                                <div class="col-md-6 mb-3">

                                    <label for="password"
                                           class="form-label fw-semibold">

                                        Password
                                        <span class="text-danger">*</span>

                                    </label>

                                    <div class="input-group">

                                        <span class="input-group-text">

                                            <i class="bi bi-lock"></i>

                                        </span>

                                        <input type="password"
                                               id="password"
                                               name="password"
                                               class="form-control <?= isset(
                                                   $errors['password']
                                               ) ? 'is-invalid' : ''; ?>"
                                               placeholder="Buat password"
                                               minlength="8"
                                               maxlength="72"
                                               autocomplete="new-password"
                                               required>

                                        <?php if (isset($errors['password'])): ?>

                                            <div class="invalid-feedback">

                                                <?= htmlspecialchars(
                                                    $errors['password'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>

                                            </div>

                                        <?php endif; ?>

                                    </div>

                                    <small class="text-secondary">
                                        Minimal 8 karakter.
                                        Maksimal 72 byte.
                                    </small>

                                </div>

                                <!-- Konfirmasi Password -->
                                <div class="col-md-6 mb-3">

                                    <label for="konfirmasi_password"
                                           class="form-label fw-semibold">

                                        Konfirmasi Password
                                        <span class="text-danger">*</span>

                                    </label>

                                    <div class="input-group">

                                        <span class="input-group-text">

                                            <i class="bi bi-shield-lock"></i>

                                        </span>

                                        <input type="password"
                                               id="konfirmasi_password"
                                               name="konfirmasi_password"
                                               class="form-control <?= isset(
                                                   $errors['konfirmasi_password']
                                               ) ? 'is-invalid' : ''; ?>"
                                               placeholder="Ulangi password"
                                               maxlength="72"
                                               autocomplete="new-password"
                                               required>

                                        <?php if (isset($errors['konfirmasi_password'])): ?>

                                            <div class="invalid-feedback">

                                                <?= htmlspecialchars(
                                                    $errors['konfirmasi_password'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>

                                            </div>

                                        <?php endif; ?>

                                    </div>

                                </div>

                            </div>

                            <p class="small text-secondary">

                                <span class="text-danger">*</span>
                                Wajib diisi.

                            </p>

                            <!-- Tombol Registrasi -->
                            <button type="submit"
                                    class="btn btn-lg w-100
                                           text-white fw-semibold"
                                    style="background-color: #234D35;">

                                <i class="bi bi-person-plus me-2"></i>

                                Daftar Sekarang

                            </button>

                        </form>

                        <hr class="my-4">

                        <!-- Link Login -->
                        <p class="text-center text-secondary">

                            Sudah memiliki akun?

                            <a href="index.php?page=login"
                               class="fw-bold text-decoration-none"
                               style="color: #234D35;">

                                Masuk sekarang

                            </a>

                        </p>

                        <!-- Kembali ke Beranda -->
                        <div class="text-center">

                            <a href="index.php"
                               class="text-decoration-none text-success">

                                <i class="bi bi-arrow-left me-1"></i>

                                Kembali ke Beranda

                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
