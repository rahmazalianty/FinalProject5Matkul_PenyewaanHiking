<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>

<?php

$idPeralatan = (int) $peralatan['id_peralatan'];

$jumlahUnit = (int) $peralatan['jumlah_unit'];

$isAktif = (int) $peralatan['status_aktif'] === 1;

$namaPeralatan = (string) (
    $old['nama_peralatan']
    ?? $peralatan['nama_peralatan']
);

$idKategori = (int) (
    $old['id_kategori']
    ?? $peralatan['id_kategori']
);

$merek = (string) (
    $old['merek']
    ?? $peralatan['merek']
    ?? ''
);

$deskripsi = (string) (
    $old['deskripsi']
    ?? $peralatan['deskripsi']
    ?? ''
);

$spesifikasi = (string) (
    $old['spesifikasi']
    ?? $peralatan['spesifikasi']
    ?? ''
);

$hargaSewaPerHari = (string) (
    $old['harga_sewa_per_hari']
    ?? $peralatan['harga_sewa_per_hari']
);

$dendaPerHari = (string) (
    $old['denda_per_hari']
    ?? $peralatan['denda_per_hari']
);

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">
                Edit Peralatan
            </h4>

            <p class="text-muted mb-0">
                Perbarui informasi peralatan hiking.
            </p>

        </div>

        <a href="index.php?page=peralatan-detail&id=<?= $idPeralatan ?>"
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

        <!-- Formulir edit peralatan -->
        <div class="col-12 col-xl-8">

            <form method="POST"
                  action="index.php?page=peralatan-update"
                    enctype="multipart/form-data">

                <!-- CSRF Token -->
                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars(
                           Session::csrfToken(),
                           ENT_QUOTES,
                           'UTF-8'
                       ) ?>">

                <!-- ID peralatan -->
                <input type="hidden"
                       name="id_peralatan"
                       value="<?= $idPeralatan ?>">

                <!-- Informasi peralatan -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-header bg-white py-3">

                        <h6 class="fw-bold mb-0">

                            <i class="bi bi-pencil-square
                                      text-success me-2">
                            </i>

                            Informasi Peralatan

                        </h6>

                    </div>

                    <div class="card-body p-4">

                        <div class="row g-3">

                            <!-- Nama peralatan -->
                            <div class="col-12 col-md-6">

                                <label for="nama_peralatan"
                                       class="form-label fw-semibold">

                                    Nama Peralatan
                                    <span class="text-danger">*</span>

                                </label>

                                <input type="text"
                                       class="form-control <?= isset(
                                           $errors['nama_peralatan']
                                       ) ? 'is-invalid' : '' ?>"
                                       id="nama_peralatan"
                                       name="nama_peralatan"
                                       minlength="3"
                                       maxlength="150"
                                       value="<?= htmlspecialchars(
                                           $namaPeralatan,
                                           ENT_QUOTES,
                                           'UTF-8'
                                       ) ?>"
                                       required>

                                <?php if (
                                    isset($errors['nama_peralatan'])
                                ): ?>

                                    <div class="invalid-feedback">

                                        <?= htmlspecialchars(
                                            $errors['nama_peralatan'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                                <div class="form-text">
                                    Minimal 3 dan maksimal 150 karakter.
                                </div>

                            </div>

                            <!-- Kategori -->
                            <div class="col-12 col-md-6">

                                <label for="id_kategori"
                                       class="form-label fw-semibold">

                                    Kategori
                                    <span class="text-danger">*</span>

                                </label>

                                <select
                                    class="form-select <?= isset(
                                        $errors['id_kategori']
                                    ) ? 'is-invalid' : '' ?>"
                                    id="id_kategori"
                                    name="id_kategori"
                                    required>

                                    <option value="">
                                        Pilih Kategori
                                    </option>

                                    <?php foreach (
                                        $daftarKategori as $kategori
                                    ): ?>

                                        <option
                                            value="<?= (int) $kategori['id_kategori'] ?>"
                                            <?= $idKategori
                                                === (int) $kategori['id_kategori']
                                                ? 'selected'
                                                : '' ?>>

                                            <?= htmlspecialchars(
                                                $kategori['nama_kategori'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                            <?= (int) $kategori['status_aktif'] === 0
                                                ? ' (Nonaktif)'
                                                : '' ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <?php if (
                                    isset($errors['id_kategori'])
                                ): ?>

                                    <div class="invalid-feedback">

                                        <?= htmlspecialchars(
                                            $errors['id_kategori'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                                <div class="form-text">

                                    Peralatan dapat dipindahkan
                                    ke kategori aktif.

                                </div>

                            </div>

                            <!-- Merek -->
                            <div class="col-12">

                                <label for="merek"
                                       class="form-label fw-semibold">

                                    Merek

                                </label>

                                <input type="text"
                                       class="form-control <?= isset(
                                           $errors['merek']
                                       ) ? 'is-invalid' : '' ?>"
                                       id="merek"
                                       name="merek"
                                       maxlength="100"
                                       placeholder="Contoh: Eiger"
                                       value="<?= htmlspecialchars(
                                           $merek,
                                           ENT_QUOTES,
                                           'UTF-8'
                                       ) ?>">

                                <?php if (isset($errors['merek'])): ?>

                                    <div class="invalid-feedback">

                                        <?= htmlspecialchars(
                                            $errors['merek'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                                <div class="form-text">
                                    Opsional, maksimal 100 karakter.
                                </div>

                            </div>

                            <!-- Deskripsi -->
                            <div class="col-12">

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
                                    rows="4"
                                    maxlength="2000"><?= htmlspecialchars(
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
                                    Opsional, maksimal 2000 karakter.
                                </div>

                            </div>

                            <!-- Spesifikasi -->
                            <div class="col-12">

                                <label for="spesifikasi"
                                       class="form-label fw-semibold">

                                    Spesifikasi

                                </label>

                                <textarea
                                    class="form-control <?= isset(
                                        $errors['spesifikasi']
                                    ) ? 'is-invalid' : '' ?>"
                                    id="spesifikasi"
                                    name="spesifikasi"
                                    rows="4"
                                    maxlength="2000"><?= htmlspecialchars(
                                        $spesifikasi,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?></textarea>

                                <?php if (
                                    isset($errors['spesifikasi'])
                                ): ?>

                                    <div class="invalid-feedback">

                                        <?= htmlspecialchars(
                                            $errors['spesifikasi'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                                <div class="form-text">
                                    Opsional, maksimal 2000 karakter.
                                </div>

                            </div>

                        </div>

                    </div>

                </div>

                <!-- Penggantian foto peralatan -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-header bg-white py-3">

                        <h6 class="fw-bold mb-0">

                            <i class="bi bi-image
                                      text-success me-2">
                            </i>

                            Foto Peralatan

                        </h6>

                    </div>

                    <div class="card-body p-4">

                        <label for="foto_peralatan"
                               class="form-label fw-semibold">

                            Ganti Foto Peralatan

                        </label>

                        <input type="file"
                               class="form-control <?= isset(
                                   $errors['foto_peralatan']
                               ) ? 'is-invalid' : '' ?>"
                               id="foto_peralatan"
                               name="foto_peralatan"
                               accept="image/jpeg,image/png,image/webp">

                        <?php if (
                            isset($errors['foto_peralatan'])
                        ): ?>

                            <div class="invalid-feedback">

                                <?= htmlspecialchars(
                                    $errors['foto_peralatan'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </div>

                        <?php endif; ?>

                        <div class="form-text mb-3">

                            Format JPG, JPEG, PNG, atau WEBP.
                            Ukuran maksimal 2 MB.

                        </div>

                        <div class="alert alert-light border mb-0">

                            <small class="text-muted">

                                <i class="bi bi-info-circle me-1"></i>

                                Kosongkan input ini apabila tidak
                                ingin mengganti foto sebelumnya.

                                Jika penyimpanan gagal,
                                pilih kembali file foto baru.

                            </small>

                        </div>

                    </div>

                </div>

                <!-- Informasi harga -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-header bg-white py-3">

                        <h6 class="fw-bold mb-0">

                            <i class="bi bi-wallet2
                                      text-success me-2">
                            </i>

                            Informasi Harga

                        </h6>

                    </div>

                    <div class="card-body p-4">

                        <div class="row g-3">

                            <!-- Harga sewa -->
                            <div class="col-12 col-md-6">

                                <label for="harga_sewa_per_hari"
                                       class="form-label fw-semibold">

                                    Harga Sewa per Hari
                                    <span class="text-danger">*</span>

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        Rp
                                    </span>

                                    <input type="number"
                                           class="form-control <?= isset(
                                               $errors['harga_sewa_per_hari']
                                           ) ? 'is-invalid' : '' ?>"
                                           id="harga_sewa_per_hari"
                                           name="harga_sewa_per_hari"
                                           min="0.01"
                                           max="9999999999.99"
                                           step="0.01"
                                           value="<?= htmlspecialchars(
                                               $hargaSewaPerHari,
                                               ENT_QUOTES,
                                               'UTF-8'
                                           ) ?>"
                                           required>

                                    <?php if (
                                        isset($errors['harga_sewa_per_hari'])
                                    ): ?>

                                        <div class="invalid-feedback">

                                            <?= htmlspecialchars(
                                                $errors['harga_sewa_per_hari'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </div>

                                    <?php endif; ?>

                                </div>

                                <div class="form-text">
                                    Harga sewa harus lebih besar dari 0.
                                </div>

                            </div>

                            <!-- Tarif denda -->
                            <div class="col-12 col-md-6">

                                <label for="denda_per_hari"
                                       class="form-label fw-semibold">

                                    Denda Keterlambatan per Hari
                                    <span class="text-danger">*</span>

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        Rp
                                    </span>

                                    <input type="number"
                                           class="form-control <?= isset(
                                               $errors['denda_per_hari']
                                           ) ? 'is-invalid' : '' ?>"
                                           id="denda_per_hari"
                                           name="denda_per_hari"
                                           min="0"
                                           max="9999999999.99"
                                           step="0.01"
                                           value="<?= htmlspecialchars(
                                               $dendaPerHari,
                                               ENT_QUOTES,
                                               'UTF-8'
                                           ) ?>"
                                           required>

                                    <?php if (
                                        isset($errors['denda_per_hari'])
                                    ): ?>

                                        <div class="invalid-feedback">

                                            <?= htmlspecialchars(
                                                $errors['denda_per_hari'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </div>

                                    <?php endif; ?>

                                </div>

                                <div class="form-text">
                                    Tarif denda tidak boleh negatif.
                                </div>

                            </div>

                        </div>

                        <div class="alert alert-light
                                    border mt-3 mb-0">

                            <small class="text-muted">

                                <i class="bi bi-info-circle me-1"></i>

                                Perubahan harga sewa dan tarif denda
                                berlaku untuk pengajuan penyewaan
                                berikutnya. Harga pada detail
                                penyewaan sebelumnya tetap tersimpan.

                            </small>

                        </div>

                    </div>

                </div>

                <!-- Status dan jumlah inventaris -->
                <div class="card border-0 shadow-sm">

                    <div class="card-body p-4">

                        <div class="row g-3">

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
                                    halaman detail peralatan.

                                </div>

                            </div>

                            <div class="col-12 col-md-6">

                                <label class="form-label fw-semibold">
                                    Jumlah Unit Inventaris
                                </label>

                                <div class="border rounded
                                            bg-light p-3">

                                    <span class="fw-semibold">

                                        <i class="bi bi-boxes me-1"></i>

                                        <?= $jumlahUnit ?> unit

                                    </span>

                                </div>

                                <div class="form-text">

                                    Unit inventaris dikelola oleh
                                    Petugas Gudang.

                                </div>

                            </div>

                        </div>

                        <hr class="my-4">

                        <!-- Tombol formulir -->
                        <div class="d-flex flex-wrap
                                    justify-content-end gap-2">

                            <a href="index.php?page=peralatan-detail&id=<?= $idPeralatan ?>"
                               class="btn btn-outline-secondary">

                                Batal

                            </a>

                            <button type="submit"
                                    class="btn btn-success">

                                <i class="bi bi-save me-1"></i>

                                Simpan Perubahan

                            </button>

                        </div>

                    </div>

                </div>

            </form>

        </div>

        <!-- Ringkasan peralatan -->
        <div class="col-12 col-xl-4">

            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body text-center p-4">

                    <!-- Foto peralatan saat ini -->
                    <?php
                    $lokasiFoto = (string) (
                        $peralatan['lokasi_foto'] ?? ''
                    );

                    $fotoTersedia = preg_match(
                        '/\Auploads\/peralatan\/[a-f0-9]{32}\.(jpg|png|webp)\z/',
                        $lokasiFoto
                    ) === 1
                    && is_file(
                        __DIR__ . '/../../../public/'
                        . $lokasiFoto
                    );
                    ?>

                    <?php if ($fotoTersedia): ?>

                        <img src="<?= htmlspecialchars(
                                 $lokasiFoto,
                                 ENT_QUOTES,
                                 'UTF-8'
                             ) ?>"
                             alt="<?= htmlspecialchars(
                                 $peralatan['nama_peralatan'],
                                 ENT_QUOTES,
                                 'UTF-8'
                             ) ?>"
                             class="img-fluid rounded-4 mb-3 w-100"
                             style="height: 180px; object-fit: cover;">

                    <?php else: ?>

                        <div class="d-flex align-items-center
                                    justify-content-center
                                    rounded-4 bg-success-subtle
                                    text-success mb-3"
                             style="height: 180px;">

                            <i class="bi bi-box-seam"
                               style="font-size: 4rem;">
                            </i>

                        </div>

                    <?php endif; ?>

                    <h5 class="fw-bold text-break mb-2">

                        <?= htmlspecialchars(
                            $peralatan['nama_peralatan'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </h5>

                    <p class="text-muted small mb-2">

                        <?= htmlspecialchars(
                            $peralatan['nama_kategori'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </p>

                    <p class="text-muted small mb-0">

                        ID Peralatan: <?= $idPeralatan ?>

                    </p>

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

                    <div class="d-flex gap-3 mb-4">

                        <i class="bi bi-pencil
                                  text-success fs-5">
                        </i>

                        <div>

                            <h6 class="fw-semibold mb-1">
                                Informasi Peralatan
                            </h6>

                            <p class="small text-muted mb-0">

                                Perbarui informasi sesuai
                                kondisi dan kebutuhan usaha.

                            </p>

                        </div>

                    </div>

                    <div class="d-flex gap-3 mb-4">

                        <i class="bi bi-folder
                                  text-success fs-5">
                        </i>

                        <div>

                            <h6 class="fw-semibold mb-1">
                                Perubahan Kategori
                            </h6>

                            <p class="small text-muted mb-0">

                                Kategori asal yang sudah nonaktif
                                tetap dapat dipertahankan.
                                Perpindahan kategori hanya dapat
                                dilakukan ke kategori aktif.

                            </p>

                        </div>

                    </div>

                    <div class="d-flex gap-3 mb-4">

                        <i class="bi bi-cash-stack
                                  text-success fs-5">
                        </i>

                        <div>

                            <h6 class="fw-semibold mb-1">
                                Perubahan Harga
                            </h6>

                            <p class="small text-muted mb-0">

                                Perubahan harga master tidak
                                memperbarui nominal yang telah
                                tersimpan pada detail penyewaan.

                            </p>

                        </div>

                    </div>

                    <div class="d-flex gap-3">

                        <i class="bi bi-shield-check
                                  text-success fs-5">
                        </i>

                        <div>

                            <h6 class="fw-semibold mb-1">
                                Integritas Data
                            </h6>

                            <p class="small text-muted mb-0">

                                Perubahan informasi tidak
                                menghapus unit inventaris
                                atau riwayat penyewaan
                                yang terhubung.

                            </p>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>