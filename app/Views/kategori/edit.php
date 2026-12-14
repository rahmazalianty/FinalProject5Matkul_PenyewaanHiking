<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>

<?php

$idKategori = (int) $kategori['id_kategori'];

$jumlahPeralatan = (int) $kategori['jumlah_peralatan'];

$isAktif = (int) $kategori['status_aktif'] === 1;

$namaKategori = (string) (
    $old['nama_kategori']
    ?? $kategori['nama_kategori']
);

$deskripsi = (string) (
    $old['deskripsi']
    ?? $kategori['deskripsi']
    ?? ''
);

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">
                Edit Kategori
            </h4>

            <p class="text-muted mb-0">
                Perbarui informasi kategori peralatan hiking.
            </p>

        </div>

        <a href="index.php?page=kategori-detail&id=<?= $idKategori ?>"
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

        <!-- Formulir edit kategori -->
        <div class="col-12 col-lg-8">

            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">

                    <h6 class="fw-bold mb-0">

                        <i class="bi bi-pencil-square
                                  text-success me-2">
                        </i>

                        Informasi Kategori

                    </h6>

                </div>

                <div class="card-body p-4">

                    <form method="POST"
                          action="index.php?page=kategori-update">

                        <!-- CSRF Token -->
                        <input type="hidden"
                               name="csrf_token"
                               value="<?= htmlspecialchars(
                                   Session::csrfToken(),
                                   ENT_QUOTES,
                                   'UTF-8'
                               ) ?>">

                        <!-- ID kategori -->
                        <input type="hidden"
                               name="id_kategori"
                               value="<?= $idKategori ?>">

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
                                   minlength="3"
                                   maxlength="100"
                                   placeholder="Contoh: Jaket Outdoor"
                                   value="<?= htmlspecialchars(
                                       $namaKategori,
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
                                    $deskripsi,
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

                        <!-- Informasi status dan jumlah peralatan -->
                        <div class="row g-3 mb-4">

                            <div class="col-12 col-md-6">

                                <label class="form-label fw-semibold">

                                    Status Saat Ini

                                </label>

                                <div class="border rounded
                                            bg-light p-3">

                                    <?php if ($isAktif): ?>

                                        <span class="text-success
                                                     fw-semibold">

                                            <i class="bi bi-check-circle me-1">
                                            </i>

                                            Aktif

                                        </span>

                                    <?php else: ?>

                                        <span class="text-secondary
                                                     fw-semibold">

                                            <i class="bi bi-eye-slash me-1">
                                            </i>

                                            Nonaktif

                                        </span>

                                    <?php endif; ?>

                                </div>

                                <div class="form-text">

                                    Status dapat diubah melalui
                                    halaman detail kategori.

                                </div>

                            </div>

                            <div class="col-12 col-md-6">

                                <label class="form-label fw-semibold">

                                    Jumlah Peralatan

                                </label>

                                <div class="border rounded
                                            bg-light p-3">

                                    <span class="fw-semibold">

                                        <i class="bi bi-box-seam me-1">
                                        </i>

                                        <?= $jumlahPeralatan ?>
                                        peralatan

                                    </span>

                                </div>

                                <div class="form-text">

                                    Dihitung berdasarkan data
                                    peralatan yang terdaftar.

                                </div>

                            </div>

                        </div>

                        <hr>

                        <!-- Tombol formulir -->
                        <div class="d-flex flex-wrap
                                    justify-content-end gap-2">

                            <a href="index.php?page=kategori-detail&id=<?= $idKategori ?>"
                               class="btn btn-outline-secondary">

                                Batal

                            </a>

                            <button type="submit"
                                    class="btn btn-success">

                                <i class="bi bi-save me-1"></i>
                                Simpan Perubahan

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

        <!-- Informasi kategori -->
        <div class="col-12 col-lg-4">

            <div class="card border-0 shadow-sm mb-3">

                <div class="card-body text-center p-4">

                    <div class="d-inline-flex
                                align-items-center
                                justify-content-center
                                rounded-4
                                bg-success-subtle
                                text-success p-4 mb-3">

                        <i class="bi bi-folder fs-1"></i>

                    </div>

                    <h5 class="fw-bold text-break mb-2">

                        <?= htmlspecialchars(
                            $kategori['nama_kategori'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </h5>

                    <p class="small text-muted mb-3">

                        ID Kategori: <?= $idKategori ?>

                    </p>

                    <?php if ($isAktif): ?>

                        <span class="badge text-bg-success">
                            Aktif
                        </span>

                    <?php else: ?>

                        <span class="badge text-bg-secondary">
                            Nonaktif
                        </span>

                    <?php endif; ?>

                </div>

            </div>

            <!-- Panduan perubahan -->
            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">

                    <h6 class="fw-bold mb-0">

                        <i class="bi bi-info-circle
                                  text-success me-2">
                        </i>

                        Panduan Perubahan

                    </h6>

                </div>

                <div class="card-body">

                    <div class="d-flex gap-3 mb-3">

                        <i class="bi bi-pencil
                                  text-success fs-5">
                        </i>

                        <div>

                            <h6 class="fw-semibold mb-1">

                                Informasi Kategori

                            </h6>

                            <p class="small text-muted mb-0">

                                Nama dan deskripsi kategori
                                dapat diperbarui sesuai
                                kebutuhan.

                            </p>

                        </div>

                    </div>

                    <div class="d-flex gap-3 mb-3">

                        <i class="bi bi-link-45deg
                                  text-success fs-5">
                        </i>

                        <div>

                            <h6 class="fw-semibold mb-1">

                                Hubungan Data

                            </h6>

                            <p class="small text-muted mb-0">

                                Perubahan nama kategori
                                tidak menghapus atau
                                memindahkan peralatan
                                yang sudah terdaftar.

                            </p>

                        </div>

                    </div>

                    <div class="d-flex gap-3">

                        <i class="bi bi-shield-check
                                  text-success fs-5">
                        </i>

                        <div>

                            <h6 class="fw-semibold mb-1">

                                Validasi Data

                            </h6>

                            <p class="small text-muted mb-0">

                                Nama kategori tidak boleh
                                sama dengan kategori lain.

                                Pastikan informasi sudah benar
                                sebelum menyimpan perubahan.

                            </p>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>
