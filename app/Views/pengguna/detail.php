<?php

require __DIR__ . '/../layouts/dashboard_header.php';

$idPengguna = (int) $pengguna['id_pengguna'];

$isAdmin = $pengguna['nama_peran'] === 'Admin';

$isAktif = (int) $pengguna['status_aktif'] === 1;

?>

<!-- Judul halaman -->
<div class="d-flex flex-wrap
            justify-content-between
            align-items-center gap-3 mb-4">

    <div>
        <h4 class="fw-bold mb-1">
            Detail Pengguna
        </h4>

        <p class="text-muted mb-0">
            Informasi lengkap akun pengguna sistem.
        </p>
    </div>

    <a href="index.php?page=pengguna"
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

        <i class="bi bi-check-circle-fill me-2"></i>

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

        <i class="bi bi-exclamation-circle-fill me-2"></i>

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

    <!-- Informasi profil pengguna -->
    <div class="col-12 col-xl-4">

        <div class="card border-0 shadow-sm">

            <div class="card-body text-center p-4">

                <div class="rounded-circle
                            bg-success-subtle
                            text-success
                            d-inline-flex
                            align-items-center
                            justify-content-center
                            p-4 mb-3">

                    <i class="bi bi-person-fill fs-1"></i>

                </div>

                <h5 class="fw-bold mb-1">

                    <?= htmlspecialchars(
                        $pengguna['nama_lengkap'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </h5>

                <p class="text-muted mb-3">

                    <?= htmlspecialchars(
                        $pengguna['nama_peran'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </p>

                <?php if ($isAktif): ?>

                    <span class="badge text-bg-success">

                        <i class="bi bi-check-circle me-1"></i>

                        Aktif

                    </span>

                <?php else: ?>

                    <span class="badge text-bg-secondary">

                        <i class="bi bi-x-circle me-1"></i>

                        Nonaktif

                    </span>

                <?php endif; ?>

                <hr class="my-4">

                <div class="text-start">

                    <p class="text-muted small mb-1">
                        Email
                    </p>

                    <p class="fw-semibold text-break mb-3">

                        <?= htmlspecialchars(
                            $pengguna['email'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </p>

                    <p class="text-muted small mb-1">
                        Nomor Telepon
                    </p>

                    <p class="fw-semibold mb-0">

                        <?= htmlspecialchars(
                            $pengguna['nomor_telepon'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </p>

                </div>

            </div>

        </div>

    </div>

    <!-- Detail informasi akun -->
    <div class="col-12 col-xl-8">

        <div class="card border-0 shadow-sm">

            <div class="card-body p-3 p-md-4">

                <h5 class="fw-bold mb-4">

                    <i class="bi bi-person-vcard
                              text-success me-2">
                    </i>

                    Informasi Pengguna

                </h5>

                <div class="row g-4">

                    <!-- ID pengguna -->
                    <div class="col-12 col-md-6">

                        <p class="text-muted small mb-1">
                            ID Pengguna
                        </p>

                        <p class="fw-semibold mb-0">

                            #<?= $idPengguna ?>

                        </p>

                    </div>

                    <!-- Nama lengkap -->
                    <div class="col-12 col-md-6">

                        <p class="text-muted small mb-1">
                            Nama Lengkap
                        </p>

                        <p class="fw-semibold mb-0">

                            <?= htmlspecialchars(
                                $pengguna['nama_lengkap'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </p>

                    </div>

                    <!-- Email -->
                    <div class="col-12 col-md-6">

                        <p class="text-muted small mb-1">
                            Email
                        </p>

                        <p class="fw-semibold text-break mb-0">

                            <?= htmlspecialchars(
                                $pengguna['email'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </p>

                    </div>

                    <!-- Nomor telepon -->
                    <div class="col-12 col-md-6">

                        <p class="text-muted small mb-1">
                            Nomor Telepon
                        </p>

                        <p class="fw-semibold mb-0">

                            <?= htmlspecialchars(
                                $pengguna['nomor_telepon'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </p>

                    </div>

                    <!-- Peran pengguna -->
                    <div class="col-12 col-md-6">

                        <p class="text-muted small mb-1">
                            Peran Pengguna
                        </p>

                        <p class="fw-semibold mb-0">

                            <?= htmlspecialchars(
                                $pengguna['nama_peran'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </p>

                    </div>

                    <!-- Status akun -->
                    <div class="col-12 col-md-6">

                        <p class="text-muted small mb-1">
                            Status Akun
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

                    <!-- Alamat -->
                    <div class="col-12">

                        <p class="text-muted small mb-1">
                            Alamat
                        </p>

                        <?php if (
                            trim($pengguna['alamat'] ?? '') !== ''
                        ): ?>

                            <p class="fw-semibold text-break mb-0">

                                <?= nl2br(
                                    htmlspecialchars(
                                        $pengguna['alamat'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    )
                                ) ?>

                            </p>

                        <?php else: ?>

                            <p class="text-muted fst-italic mb-0">
                                Alamat belum diisi.
                            </p>

                        <?php endif; ?>

                    </div>

                </div>

                <hr class="my-4">

                <!-- Informasi waktu akun -->
                <h6 class="fw-bold mb-3">

                    <i class="bi bi-clock-history
                              text-success me-2">
                    </i>

                    Informasi Akun

                </h6>

                <div class="row g-3">

                    <div class="col-12 col-md-6">

                        <p class="text-muted small mb-1">
                            Dibuat Pada
                        </p>

                        <p class="fw-semibold mb-0">

                            <?= date(
                                'd/m/Y H:i',
                                strtotime(
                                    $pengguna['dibuat_pada']
                                )
                            ) ?> WIB

                        </p>

                    </div>

                    <div class="col-12 col-md-6">

                        <p class="text-muted small mb-1">
                            Terakhir Diperbarui
                        </p>

                        <p class="fw-semibold mb-0">

                            <?= date(
                                'd/m/Y H:i',
                                strtotime(
                                    $pengguna['diperbarui_pada']
                                )
                            ) ?> WIB

                        </p>

                    </div>

                </div>

                <hr class="my-4">

                <!-- Aksi pengelolaan akun -->
                <div class="d-flex flex-wrap
                            justify-content-end gap-2">

                    <a href="index.php?page=pengguna"
                       class="btn btn-outline-secondary">

                        <i class="bi bi-arrow-left me-1"></i>

                        Kembali

                    </a>

                    <?php if (!$isAdmin): ?>

                        <a href="index.php?page=pengguna-edit&id=<?= $idPengguna ?>"
                           class="btn btn-warning">

                            <i class="bi bi-pencil-square me-1"></i>

                            Edit Pengguna

                        </a>

                        <!-- Formulir perubahan status akun -->
                        <form method="POST"
                            action="index.php?page=pengguna-update-status"
                            onsubmit="return confirm('<?= $isAktif
                                ? 'Apakah Anda yakin ingin menonaktifkan akun ini? Pengguna tidak dapat login, tetapi seluruh data dan riwayat transaksi tetap tersimpan.'
                                : 'Apakah Anda yakin ingin mengaktifkan kembali akun ini?' ?>');">

                            <!-- CSRF token -->
                            <input type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars(
                                    Session::csrfToken(),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>">

                            <!-- ID pengguna -->
                            <input type="hidden"
                                name="id_pengguna"
                                value="<?= $idPengguna ?>">

                            <!-- Status baru -->
                            <input type="hidden"
                                name="status_aktif"
                                value="<?= $isAktif ? 0 : 1 ?>">

                            <!-- Tombol perubahan status -->
                            <?php if ($isAktif): ?>

                                <button type="submit"
                                        class="btn btn-outline-danger">

                                    <i class="bi bi-person-x-fill me-1"></i>

                                    Nonaktifkan Akun

                                </button>

                            <?php else: ?>

                                <button type="submit"
                                        class="btn btn-success">

                                    <i class="bi bi-person-check-fill me-1"></i>

                                    Aktifkan Akun

                                </button>

                            <?php endif; ?>

                        </form>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- Informasi perlindungan akun Admin -->
        <?php if ($isAdmin): ?>

            <div class="alert alert-info mt-3">

                <div class="d-flex gap-2">

                    <i class="bi bi-shield-lock-fill fs-5"></i>

                    <div>

                        <h6 class="fw-bold mb-1">
                            Akun Admin Terlindungi
                        </h6>

                        <p class="small mb-0">
                            Informasi dan status akun Admin
                            tidak dapat diubah melalui fitur
                            Pengelolaan Pengguna.
                        </p>

                    </div>

                </div>

            </div>

        <?php endif; ?>

    </div>

</div>

<?php

require __DIR__ . '/../layouts/dashboard_footer.php';

?>