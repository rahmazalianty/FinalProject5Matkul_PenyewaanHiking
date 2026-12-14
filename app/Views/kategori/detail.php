<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>

<?php

$idKategori = (int) $kategori['id_kategori'];

$jumlahPeralatan = (int) $kategori['jumlah_peralatan'];

$isAktif = (int) $kategori['status_aktif'] === 1;

$deskripsi = trim(
    (string) ($kategori['deskripsi'] ?? '')
);

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">
                Detail Kategori
            </h4>

            <p class="text-muted mb-0">
                Informasi lengkap kategori peralatan hiking.
            </p>

        </div>

        <a href="index.php?page=kategori"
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

        <!-- Profil kategori -->
        <div class="col-12 col-lg-4">

            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4 text-center">

                    <div class="d-inline-flex
                                align-items-center
                                justify-content-center
                                rounded-4
                                bg-success-subtle
                                text-success p-4 mb-3">

                        <i class="bi bi-folder fs-1"></i>

                    </div>

                    <h4 class="fw-bold text-break mb-2">

                        <?= htmlspecialchars(
                            $kategori['nama_kategori'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </h4>

                    <p class="text-muted small">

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

                    <hr>

                    <h2 class="fw-bold text-success mb-1">

                        <?= number_format(
                            $jumlahPeralatan,
                            0,
                            ',',
                            '.'
                        ) ?>

                    </h2>

                    <p class="text-muted small mb-0">

                        Jumlah jenis peralatan

                    </p>

                </div>

            </div>

            <!-- Informasi katalog -->
            <div class="card border-0 shadow-sm">

                <div class="card-body">

                    <h6 class="fw-bold mb-3">

                        <i class="bi bi-shop
                                  text-success me-2">
                        </i>

                        Status pada Katalog

                    </h6>

                    <?php if ($isAktif): ?>

                        <p class="small text-muted mb-0">

                            Kategori ini dapat ditampilkan
                            pada katalog publik.

                            Peralatan yang berstatus aktif
                            dalam kategori ini juga dapat
                            ditampilkan.

                        </p>

                    <?php else: ?>

                        <p class="small text-muted mb-0">

                            Kategori ini disembunyikan
                            dari katalog publik.

                            Seluruh peralatan di dalamnya
                            juga tidak ditampilkan,
                            tetapi datanya tetap tersimpan.

                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- Informasi lengkap kategori -->
        <div class="col-12 col-lg-8">

            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">

                    <h6 class="fw-bold mb-0">

                        <i class="bi bi-info-circle
                                  text-success me-2">
                        </i>

                        Informasi Kategori

                    </h6>

                </div>

                <div class="card-body p-4">

                    <div class="row g-4">

                        <div class="col-12 col-md-6">

                            <p class="small text-muted mb-1">
                                ID Kategori
                            </p>

                            <p class="fw-semibold mb-0">

                                <?= $idKategori ?>

                            </p>

                        </div>

                        <div class="col-12 col-md-6">

                            <p class="small text-muted mb-1">
                                Nama Kategori
                            </p>

                            <p class="fw-semibold
                                      text-break mb-0">

                                <?= htmlspecialchars(
                                    $kategori['nama_kategori'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </p>

                        </div>

                        <div class="col-12 col-md-6">

                            <p class="small text-muted mb-1">
                                Jumlah Peralatan
                            </p>

                            <p class="fw-semibold mb-0">

                                <?= $jumlahPeralatan ?>
                                peralatan

                            </p>

                        </div>

                        <div class="col-12 col-md-6">

                            <p class="small text-muted mb-1">
                                Status Kategori
                            </p>

                            <?php if ($isAktif): ?>

                                <span class="badge
                                             text-bg-success">

                                    Aktif

                                </span>

                            <?php else: ?>

                                <span class="badge
                                             text-bg-secondary">

                                    Nonaktif

                                </span>

                            <?php endif; ?>

                        </div>

                        <div class="col-12">

                            <p class="small text-muted mb-2">
                                Deskripsi Kategori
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

                    </div>

                    <hr class="my-4">

                    <!-- Tombol aksi -->
                    <div class="d-flex flex-wrap gap-2">

                        <!-- Edit kategori -->
                        <a href="index.php?page=kategori-edit&id=<?= $idKategori ?>"
                           class="btn btn-outline-warning">

                            <i class="bi bi-pencil-square me-1">
                            </i>

                            Edit Kategori

                        </a>

                        <!-- Aktivasi dan nonaktivasi -->
                        <form method="POST"
                              action="index.php?page=kategori-update-status"
                              class="m-0"
                              onsubmit="return confirm('<?= $isAktif
                                  ? 'Yakin ingin menonaktifkan kategori ini? Peralatan di dalamnya tidak akan tampil pada katalog.'
                                  : 'Yakin ingin mengaktifkan kembali kategori ini?' ?>');">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= htmlspecialchars(
                                       Session::csrfToken(),
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>">

                            <input type="hidden"
                                   name="id_kategori"
                                   value="<?= $idKategori ?>">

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

                        <!-- Hard Delete kategori -->
                        <?php if ($jumlahPeralatan === 0): ?>

                            <form method="POST"
                                  action="index.php?page=kategori-delete"
                                  class="m-0"
                                  onsubmit="return confirm('Yakin ingin menghapus kategori ini secara permanen? Data yang dihapus tidak dapat dikembalikan.');">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= htmlspecialchars(
                                           Session::csrfToken(),
                                           ENT_QUOTES,
                                           'UTF-8'
                                       ) ?>">

                                <input type="hidden"
                                       name="id_kategori"
                                       value="<?= $idKategori ?>">

                                <button type="submit"
                                        class="btn btn-danger">

                                    <i class="bi bi-trash me-1">
                                    </i>

                                    Hapus Kategori

                                </button>

                            </form>

                        <?php else: ?>

                            <button type="button"
                                    class="btn btn-outline-secondary"
                                    disabled>

                                <i class="bi bi-trash me-1"></i>

                                Hapus Kategori

                            </button>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

            <!-- Informasi penghapusan -->
            <div class="alert alert-light border mt-4 mb-0">

                <div class="d-flex gap-3">

                    <i class="bi bi-shield-check
                              text-success fs-4">
                    </i>

                    <div>

                        <h6 class="fw-bold mb-1">

                            Ketentuan Penghapusan Kategori

                        </h6>

                        <?php if ($jumlahPeralatan > 0): ?>

                            <p class="small text-muted mb-0">

                                Kategori ini tidak dapat
                                dihapus karena masih memiliki
                                <?= $jumlahPeralatan ?>
                                peralatan.

                                Gunakan fitur nonaktivasi
                                apabila kategori tidak
                                digunakan lagi.

                            </p>

                        <?php else: ?>

                            <p class="small text-muted mb-0">

                                Kategori ini belum memiliki
                                peralatan sehingga dapat
                                dihapus secara permanen.

                                Pastikan data benar-benar
                                tidak diperlukan sebelum
                                melakukan penghapusan.

                            </p>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>