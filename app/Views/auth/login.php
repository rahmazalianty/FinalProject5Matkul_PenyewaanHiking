<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="rentara-auth-page rentara-login-page">

    <div class="container py-4">

    <div class="row g-0 rentara-auth-layout">

    <!-- Visual Branding Rentara -->
    <div class="col-lg-6 rentara-auth-visual">

        <div class="rentara-auth-visual-content">

            <div class="rentara-auth-brand">

                <i class="bi bi-compass"></i>

                Rentara

            </div>

            <p class="rentara-auth-visual-label">

                EXPLORE MORE, WORRY LESS

            </p>

            <h2>

                Petualanganmu<br>
                Dimulai di Sini.

            </h2>

            <div class="rentara-auth-divider"></div>

            <p class="rentara-auth-visual-description">

                Persiapkan perjalanan berikutnya
                bersama Rentara. Temukan perlengkapan
                yang tepat untuk setiap petualanganmu.

            </p>

        </div>

    </div>

    <!-- Form Login -->
    <div class="col-lg-6 rentara-auth-form">

                <div class="card border-0
                            shadow-sm rounded-4">

                    <div class="card-body p-4 p-md-5">

                        <!-- Judul Login -->
                        <div class="text-center mb-4">

                            <div class="rounded-circle
                                        d-flex
                                        align-items-center
                                        justify-content-center
                                        mx-auto mb-3"
                                 style="width: 80px;
                                        height: 80px;
                                        background-color: #E8EFE8;">

                                <i class="bi bi-person fs-1"></i>

                            </div>

                            <p class="rentara-auth-label">
                                WELCOME BACK
                            </p>

                            <h2 class="rentara-auth-title">
                                Selamat Datang!
                            </h2>

                            <p class="text-secondary">
                                Masuk untuk melanjutkan
                                petualanganmu.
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

                        <!-- Pesan Berhasil -->
                        <?php if (!empty($success)): ?>

                            <div class="alert alert-success">

                                <i class="bi bi-check-circle me-2"></i>

                                <?= htmlspecialchars(
                                    $success,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>

                            </div>

                        <?php endif; ?>

                        <!-- Form Login -->
                        <form method="POST"
                              action="index.php?page=login-process">

                            <!-- CSRF Token -->
                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= htmlspecialchars(
                                       Session::csrfToken(),
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ); ?>">

                            <!-- Email -->
                            <div class="mb-3">

                                <label for="email"
                                       class="form-label fw-semibold">

                                    Email

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">

                                        <i class="bi bi-envelope"></i>

                                    </span>

                                    <input type="email"
                                           id="email"
                                           name="email"
                                           class="form-control"
                                           placeholder="Masukkan email"
                                           maxlength="150"
                                           autocomplete="username"
                                           value="<?= htmlspecialchars(
                                               $old['email'] ?? '',
                                               ENT_QUOTES,
                                               'UTF-8'
                                           ); ?>"
                                           required>

                                </div>

                            </div>

                            <!-- Password -->
                            <div class="mb-4">

                                <label for="password"
                                       class="form-label fw-semibold">

                                    Password

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">

                                        <i class="bi bi-lock"></i>

                                    </span>

                                    <input type="password"
                                           id="password"
                                           name="password"
                                           class="form-control"
                                           placeholder="Masukkan password"
                                           autocomplete="current-password"
                                           required>

                                </div>

                            </div>

                            <!-- Tombol Login -->
                            <button type="submit"
                                    class="btn btn-lg w-100
                                           text-white fw-semibold"
                                    style="background-color: #234D35;">

                                <i class="bi bi-box-arrow-in-right me-2"></i>

                                Masuk

                            </button>

                        </form>

                        <hr class="my-4">

                        <!-- Link Registrasi -->
                        <p class="text-center text-secondary">

                            Belum memiliki akun?

                            <a href="index.php?page=register"
                               class="fw-bold text-decoration-none"
                               style="color: #234D35;">

                                Daftar sekarang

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
