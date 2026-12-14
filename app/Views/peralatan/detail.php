<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>

<?php

$idPeralatan = (int) $peralatan['id_peralatan'];

$jumlahUnit = (int) $peralatan['jumlah_unit'];

$jumlahUnitSiap = (int) $peralatan['jumlah_unit_siap'];

$jumlahUnitPerawatan =
    (int) $peralatan['jumlah_unit_perawatan'];

$isAktif = (int) $peralatan['status_aktif'] === 1;

$kategoriAktif =
    (int) $peralatan['status_kategori'] === 1;

$tampilKatalog = $isAktif && $kategoriAktif;

$deskripsi = trim(
    (string) ($peralatan['deskripsi'] ?? '')
);

$spesifikasi = trim(
    (string) ($peralatan['spesifikasi'] ?? '')
);

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">
                Detail Peralatan
            </h4>

            <p class="text-muted mb-0">
                Informasi lengkap peralatan hiking.
            </p>

        </div>

        <a href="index.php?page=peralatan"
           class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left me-1"></i>
            Kembali

        </a>

    </div>

    <!-- Notifikasi keberhasilan -->
    <?php if (!empty($success)): ?>

        <div class="alert alert-success
                    alert-dismissible fade show"
             role="alert">

            <i class="bi bi-check-circle me-2"></i>

            <?= htmlspecialchars(
                $success,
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

        <!-- Profil peralatan -->
        <div class="col-12 col-xl-4">

            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body text-center p-4">

                    <!-- Foto peralatan -->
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
                             class="img-fluid rounded-4 mb-4 w-100"
                             style="height: 240px; object-fit: contain;">

                    <?php else: ?>

                        <div class="d-flex
                                    align-items-center
                                    justify-content-center
                                    rounded-4
                                    bg-success-subtle
                                    text-success mb-4"
                             style="height: 200px;">

                            <i class="bi bi-box-seam"
                               style="font-size: 5rem;">
                            </i>

                        </div>

                    <?php endif; ?>

                    <h4 class="fw-bold text-break mb-2">

                        <?= htmlspecialchars(
                            $peralatan['nama_peralatan'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </h4>

                    <p class="text-muted mb-2">

                        <?= htmlspecialchars(
                            $peralatan['merek'] ?? '-',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </p>

                    <p class="small text-muted">

                        ID Peralatan: <?= $idPeralatan ?>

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

                    <hr>

                    <p class="small text-muted mb-1">
                        Harga Sewa per Hari
                    </p>

                    <h3 class="fw-bold text-success mb-3">

                        Rp<?= number_format(
                            (float) $peralatan['harga_sewa_per_hari'],
                            2,
                            ',',
                            '.'
                        ) ?>

                    </h3>

                    <p class="small text-muted mb-1">
                        Denda Keterlambatan per Hari
                    </p>

                    <h5 class="fw-semibold mb-0">

                        Rp<?= number_format(
                            (float) $peralatan['denda_per_hari'],
                            2,
                            ',',
                            '.'
                        ) ?>

                    </h5>

                </div>

            </div>

            <!-- Status pada katalog -->
            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">

                    <h6 class="fw-bold mb-0">

                        <i class="bi bi-shop
                                  text-success me-2">
                        </i>

                        Status pada Katalog

                    </h6>

                </div>

                <div class="card-body">

                    <?php if ($tampilKatalog): ?>

                        <div class="text-success
                                    fw-semibold mb-2">

                            <i class="bi bi-eye me-1"></i>

                            Tampil di Katalog

                        </div>

                        <p class="small text-muted mb-0">

                            Peralatan dan kategori
                            berstatus aktif sehingga
                            dapat ditampilkan pada
                            katalog publik.

                        </p>

                    <?php else: ?>

                        <div class="text-secondary
                                    fw-semibold mb-2">

                            <i class="bi bi-eye-slash me-1"></i>

                            Tidak Tampil di Katalog

                        </div>

                        <?php if (!$isAktif): ?>

                            <p class="small text-muted mb-2">

                                Peralatan berstatus nonaktif.

                            </p>

                        <?php endif; ?>

                        <?php if (!$kategoriAktif): ?>

                            <p class="small text-muted mb-0">

                                Kategori peralatan
                                berstatus nonaktif.

                            </p>

                        <?php endif; ?>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- Informasi lengkap peralatan -->
        <div class="col-12 col-xl-8">

            <div class="card border-0 shadow-sm mb-4">

                <div class="card-header bg-white py-3">

                    <h6 class="fw-bold mb-0">

                        <i class="bi bi-info-circle
                                  text-success me-2">
                        </i>

                        Informasi Peralatan

                    </h6>

                </div>

                <div class="card-body p-4">

                    <div class="row g-4">

                        <!-- ID peralatan -->
                        <div class="col-12 col-md-6">

                            <p class="small text-muted mb-1">
                                ID Peralatan
                            </p>

                            <p class="fw-semibold mb-0">

                                <?= $idPeralatan ?>

                            </p>

                        </div>

                        <!-- Nama peralatan -->
                        <div class="col-12 col-md-6">

                            <p class="small text-muted mb-1">
                                Nama Peralatan
                            </p>

                            <p class="fw-semibold
                                      text-break mb-0">

                                <?= htmlspecialchars(
                                    $peralatan['nama_peralatan'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </p>

                        </div>

                        <!-- Kategori -->
                        <div class="col-12 col-md-6">

                            <p class="small text-muted mb-1">
                                Kategori
                            </p>

                            <p class="fw-semibold mb-1">

                                <?= htmlspecialchars(
                                    $peralatan['nama_kategori'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </p>

                            <?php if (!$kategoriAktif): ?>

                                <small class="text-danger">

                                    Kategori nonaktif

                                </small>

                            <?php endif; ?>

                        </div>

                        <!-- Merek -->
                        <div class="col-12 col-md-6">

                            <p class="small text-muted mb-1">
                                Merek
                            </p>

                            <p class="fw-semibold
                                      text-break mb-0">

                                <?= htmlspecialchars(
                                    $peralatan['merek'] ?? '-',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </p>

                        </div>

                        <!-- Deskripsi -->
                        <div class="col-12">

                            <p class="small text-muted mb-2">
                                Deskripsi
                            </p>

                            <div class="border rounded
                                        bg-light p-3
                                        text-break">

                                <?php if ($deskripsi !== ''): ?>

                                    <?= nl2br(
                                        htmlspecialchars(
                                            $deskripsi,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        )
                                    ) ?>

                                <?php else: ?>

                                    <span class="text-muted">

                                        Deskripsi belum diisi.

                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                        <!-- Spesifikasi -->
                        <div class="col-12">

                            <p class="small text-muted mb-2">
                                Spesifikasi
                            </p>

                            <div class="border rounded
                                        bg-light p-3
                                        text-break">

                                <?php if ($spesifikasi !== ''): ?>

                                    <?= nl2br(
                                        htmlspecialchars(
                                            $spesifikasi,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        )
                                    ) ?>

                                <?php else: ?>

                                    <span class="text-muted">

                                        Spesifikasi belum diisi.

                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                        <!-- Waktu pembuatan -->
                        <div class="col-12 col-md-6">

                            <p class="small text-muted mb-1">
                                Dibuat Pada
                            </p>

                            <p class="fw-semibold mb-0">

                                <?= htmlspecialchars(
                                    (string) ($peralatan['dibuat_pada'] ?? '-'),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </p>

                        </div>

                        <!-- Waktu pembaruan -->
                        <div class="col-12 col-md-6">

                            <p class="small text-muted mb-1">
                                Terakhir Diperbarui
                            </p>

                            <p class="fw-semibold mb-0">

                                <?= htmlspecialchars(
                                    (string) ($peralatan['diperbarui_pada'] ?? '-'),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </p>

                        </div>

                    </div>

                </div>

            </div>

            <!-- Informasi inventaris -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-header bg-white py-3">

                    <h6 class="fw-bold mb-0">

                        <i class="bi bi-boxes
                                  text-success me-2">
                        </i>

                        Informasi Unit Inventaris

                    </h6>

                </div>

                <div class="card-body p-4">

                    <div class="row g-3">

                        <div class="col-12 col-md-4">

                            <div class="border rounded
                                        bg-light text-center p-3">

                                <i class="bi bi-box-seam
                                          text-primary fs-4">
                                </i>

                                <h3 class="fw-bold mt-2 mb-1">

                                    <?= $jumlahUnit ?>

                                </h3>

                                <small class="text-muted">
                                    Total Unit
                                </small>

                            </div>

                        </div>

                        <div class="col-12 col-md-4">

                            <div class="border rounded
                                        bg-light text-center p-3">

                                <i class="bi bi-check-circle
                                          text-success fs-4">
                                </i>

                                <h3 class="fw-bold
                                           text-success mt-2 mb-1">

                                    <?= $jumlahUnitSiap ?>

                                </h3>

                                <small class="text-muted">
                                    Unit Siap
                                </small>

                            </div>

                        </div>

                        <div class="col-12 col-md-4">

                            <div class="border rounded
                                        bg-light text-center p-3">

                                <i class="bi bi-tools
                                          text-warning fs-4">
                                </i>

                                <h3 class="fw-bold
                                           text-warning mt-2 mb-1">

                                    <?= $jumlahUnitPerawatan ?>

                                </h3>

                                <small class="text-muted">
                                    Unit Perawatan
                                </small>

                            </div>

                        </div>

                    </div>

                    <div class="alert alert-light
                                border mt-3 mb-0">

                        <small class="text-muted">

                            <i class="bi bi-info-circle me-1"></i>

                            Unit inventaris dikelola oleh
                            Petugas Gudang. Jumlah unit siap
                            bukan jumlah ketersediaan pada
                            periode penyewaan tertentu.

                            Total unit juga dapat mencakup
                            unit hilang dan tidak aktif.

                        </small>

                    </div>

                </div>

            </div>

            <!-- Pengelolaan peralatan -->
            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">

                    <h6 class="fw-bold mb-0">

                        <i class="bi bi-gear
                                  text-success me-2">
                        </i>

                        Pengelolaan Peralatan

                    </h6>

                </div>

                <div class="card-body p-4">

                    <div class="d-flex flex-wrap gap-2">

                        <!-- Edit peralatan -->
                        <a href="index.php?page=peralatan-edit&id=<?= $idPeralatan ?>"
                           class="btn btn-outline-warning">

                            <i class="bi bi-pencil-square me-1">
                            </i>

                            Edit Peralatan

                        </a>

                        <!-- Perubahan status -->
                        <form method="POST"
                              action="index.php?page=peralatan-update-status"
                              class="m-0"
                              onsubmit="return confirm('<?= $isAktif
                                  ? 'Yakin ingin menonaktifkan peralatan ini? Peralatan tidak akan tampil pada katalog.'
                                  : 'Yakin ingin mengaktifkan kembali peralatan ini?' ?>');">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= htmlspecialchars(
                                       Session::csrfToken(),
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>">

                            <input type="hidden"
                                   name="id_peralatan"
                                   value="<?= $idPeralatan ?>">

                            <input type="hidden"
                                   name="status_aktif"
                                   value="<?= $isAktif ? 0 : 1 ?>">

                            <?php if ($isAktif): ?>

                                <button type="submit"
                                        class="btn
                                               btn-outline-danger">

                                    <i class="bi bi-eye-slash me-1">
                                    </i>

                                    Nonaktifkan

                                </button>

                            <?php else: ?>

                                <button type="submit"
                                        class="btn btn-success">

                                    <i class="bi bi-check-circle me-1">
                                    </i>

                                    Aktifkan

                                </button>

                            <?php endif; ?>

                        </form>

                        <!-- Hard Delete peralatan -->
                        <?php if ($jumlahUnit === 0): ?>

                            <form method="POST"
                                  action="index.php?page=peralatan-delete"
                                  class="m-0"
                                  onsubmit="return confirm('Yakin ingin menghapus peralatan ini secara permanen? Penghapusan hanya berhasil jika tidak memiliki referensi data lain.');">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= htmlspecialchars(
                                           Session::csrfToken(),
                                           ENT_QUOTES,
                                           'UTF-8'
                                       ) ?>">

                                <input type="hidden"
                                       name="id_peralatan"
                                       value="<?= $idPeralatan ?>">

                                <button type="submit"
                                        class="btn btn-danger">

                                    <i class="bi bi-trash me-1">
                                    </i>

                                    Hapus Peralatan

                                </button>

                            </form>

                        <?php else: ?>

                            <button type="button"
                                    class="btn btn-outline-secondary"
                                    disabled>

                                <i class="bi bi-trash me-1"></i>

                                Hapus Peralatan

                            </button>

                        <?php endif; ?>

                    </div>

                    <!-- Ketentuan penghapusan -->
                    <div class="alert alert-light
                                border mt-4 mb-0">

                        <div class="d-flex gap-3">

                            <i class="bi bi-shield-check
                                      text-success fs-4">
                            </i>

                            <div>

                                <h6 class="fw-bold mb-1">

                                    Ketentuan Penghapusan

                                </h6>

                                <?php if ($jumlahUnit > 0): ?>

                                    <p class="small text-muted mb-0">

                                        Peralatan ini tidak dapat
                                        dihapus karena masih memiliki
                                        <?= $jumlahUnit ?>
                                        unit inventaris.

                                        Gunakan fitur nonaktivasi
                                        apabila peralatan tidak
                                        digunakan lagi.

                                    </p>

                                <?php else: ?>

                                    <p class="small text-muted mb-0">

                                        Peralatan ini tidak memiliki
                                        unit inventaris.

                                        Sistem akan memeriksa
                                        riwayat penyewaan sebelum
                                        mengizinkan penghapusan
                                        secara permanen.

                                    </p>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>