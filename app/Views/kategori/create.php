<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>
            <h4 class="fw-bold mb-1">
                Tambah Kategori
            </h4>

            <p class="text-muted mb-0">
                Tambahkan kategori peralatan hiking baru.
            </p>
        </div>

        <a href="index.php?page=kategori"
           class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left me-1"></i>
            Kembali

        </a>

    </div>

    <!-- Notifikasi kesalahan -->
    <?php if (!empty($error)): ?>

        <div class="alert alert-danger
                    alert-dismissible fade show"
             role="alert">

            <i class="bi bi-exclamation-circle me-2"></i>

            <?= htmlspecialchars(
                $error,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup">
            </button>

        </div>

    <?php endif; ?>

    <div class="row g-4">

        <!-- Formulir tambah kategori -->
        <div class="col-12 col-lg-8">

            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">

                    <h6 class="fw-bold mb-0">

                        <i class="bi bi-folder-plus
                                  text-success me-2">
                        </i>

                        Informasi Kategori

                    </h6>

                </div>

                <div class="card-body p-4">

                    <form method="POST"
                          action="index.php?page=kategori-store">

                        <!-- CSRF Token -->
                        <input type="hidden"
                               name="csrf_token"
                               value="<?= htmlspecialchars(
                                   Session::csrfToken(),
                                   ENT_QUOTES,
                                   'UTF-8'
                               ) ?>">

                        <!-- Nama kategori -->
                        <div class="mb-4">

                            <label for="nama_kategori"
                                   class="form-label fw-semibold">

                                Nama Kategori
                                <span class="text-danger">*</span>

                            </label>

                            <input type="text"
                                   class="form-control <?= isset(
                                       $errors['nama_kategori']
                                   ) ? 'is-invalid' : '' ?>"
                                   id="nama_kategori"
                                   name="nama_kategori"
                                   placeholder="Contoh: Jaket Outdoor"
                                   minlength="3"
                                   maxlength="100"
                                   value="<?= htmlspecialchars(
                                       (string) (
                                           $old['nama_kategori'] ?? ''
                                       ),
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>"
                                   required>

                            <?php if (
                                isset($errors['nama_kategori'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= htmlspecialchars(
                                        $errors['nama_kategori'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php endif; ?>

                            <div class="form-text">

                                Minimal 3 dan maksimal
                                100 karakter.

                            </div>

                        </div>

                        <!-- Deskripsi kategori -->
                        <div class="mb-4">

                            <label for="deskripsi"
                                   class="form-label fw-semibold">

                                Deskripsi

                            </label>

                            <textarea
                                class="form-control <?= isset(
                                    $errors['deskripsi']
                                ) ? 'is-invalid' : '' ?>"
                                id="deskripsi"
                                name="deskripsi"
                                rows="5"
                                maxlength="1000"
                                placeholder="Masukkan deskripsi kategori..."><?= htmlspecialchars(
                                    (string) (
                                        $old['deskripsi'] ?? ''
                                    ),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?></textarea>

                            <?php if (
                                isset($errors['deskripsi'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= htmlspecialchars(
                                        $errors['deskripsi'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php endif; ?>

                            <div class="form-text">

                                Opsional, maksimal
                                1000 karakter.

                            </div>

                        </div>

                        <!-- Informasi status kategori -->
                        <div class="mb-4">

                            <label class="form-label fw-semibold">

                                Status Kategori

                            </label>

                            <div class="border rounded
                                        bg-light p-3">

                                <span class="text-success
                                             fw-semibold">

                                    <i class="bi bi-check-circle
                                              me-1">
                                    </i>

                                    Aktif

                                </span>

                            </div>

                            <div class="form-text">

                                Kategori baru otomatis
                                berstatus aktif.

                            </div>

                        </div>

                        <hr>

                        <!-- Tombol formulir -->
                        <div class="d-flex flex-wrap
                                    justify-content-end
                                    gap-2">

                            <a href="index.php?page=kategori"
                               class="btn btn-outline-secondary">

                                Batal

                            </a>

                            <button type="submit"
                                    class="btn btn-success">

                                <i class="bi bi-save me-1"></i>
                                Simpan Kategori

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

        <!-- Panduan pengisian -->
        <div class="col-12 col-lg-4">

            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">

                    <h6 class="fw-bold mb-0">

                        <i class="bi bi-info-circle
                                  text-success me-2">
                        </i>

                        Panduan Pengisian

                    </h6>

                </div>

                <div class="card-body">

                    <div class="d-flex gap-3 mb-4">

                        <i class="bi bi-folder
                                  text-success fs-5">
                        </i>

                        <div>

                            <h6 class="fw-semibold mb-1">

                                Nama Kategori

                            </h6>

                            <p class="small text-muted mb-0">

                                Gunakan nama yang jelas,
                                mudah dipahami, dan belum
                                digunakan oleh kategori lain.

                            </p>

                        </div>

                    </div>

                    <div class="d-flex gap-3 mb-4">

                        <i class="bi bi-card-text
                                  text-success fs-5">
                        </i>

                        <div>

                            <h6 class="fw-semibold mb-1">

                                Deskripsi

                            </h6>

                            <p class="small text-muted mb-0">

                                Jelaskan jenis peralatan
                                yang termasuk dalam kategori
                                tersebut.

                            </p>

                        </div>

                    </div>

                    <div class="d-flex gap-3">

                        <i class="bi bi-check-circle
                                  text-success fs-5">
                        </i>

                        <div>

                            <h6 class="fw-semibold mb-1">

                                Status Aktif

                            </h6>

                            <p class="small text-muted mb-0">

                                Kategori aktif dapat digunakan
                                untuk menambahkan peralatan
                                dan ditampilkan pada website publik.

                            </p>

                        </div>

                    </div>

                </div>

            </div>

            <div class="alert alert-light border mt-3 mb-0">

                <small class="text-muted">

                    <i class="bi bi-exclamation-circle me-1">
                    </i>

                    Kolom bertanda bintang
                    <span class="text-danger">*</span>
                    wajib diisi.

                </small>

            </div>

        </div>

    </div>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>
