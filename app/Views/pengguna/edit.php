<?php

require __DIR__ . '/../layouts/dashboard_header.php';

$idPengguna = (int) $pengguna['id_pengguna'];

$isAktif = (int) $pengguna['status_aktif'] === 1;

?>

<!-- Judul halaman -->
<div class="d-flex flex-wrap
            justify-content-between
            align-items-center gap-3 mb-4">

    <div>
        <h4 class="fw-bold mb-1">
            Edit Pengguna
        </h4>

        <p class="text-muted mb-0">
            Perbarui informasi akun pengguna
            yang terdaftar dalam sistem.
        </p>
    </div>

    <a href="index.php?page=pengguna-detail&id=<?= $idPengguna ?>"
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

    <!-- Formulir edit pengguna -->
    <div class="col-12 col-xl-8">

        <div class="card border-0 shadow-sm">

            <div class="card-body p-3 p-md-4">

                <div class="d-flex align-items-center
                            gap-3 mb-4">

                    <div class="bg-warning-subtle
                                text-warning-emphasis
                                rounded-3 p-3">

                        <i class="bi bi-pencil-square fs-4"></i>

                    </div>

                    <div>
                        <h5 class="fw-bold mb-1">
                            Informasi Pengguna
                        </h5>

                        <p class="text-muted small mb-0">
                            Ubah informasi yang diperlukan.
                        </p>
                    </div>

                </div>

                <hr>

                <form method="POST"
                      action="index.php?page=pengguna-update">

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

                    <div class="row g-3">

                        <!-- Nama lengkap -->
                        <div class="col-12">

                            <label for="nama_lengkap"
                                   class="form-label fw-semibold">

                                Nama Lengkap
                                <span class="text-danger">*</span>

                            </label>

                            <input type="text"
                                   id="nama_lengkap"
                                   name="nama_lengkap"
                                   class="form-control <?= isset(
                                       $errors['nama_lengkap']
                                   ) ? 'is-invalid' : '' ?>"
                                   minlength="3"
                                   maxlength="100"
                                   required
                                   value="<?= htmlspecialchars(
                                       $old['nama_lengkap']
                                           ?? $pengguna['nama_lengkap'],
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>">

                            <?php if (
                                isset($errors['nama_lengkap'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= htmlspecialchars(
                                        $errors['nama_lengkap'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php endif; ?>

                        </div>

                        <!-- Email -->
                        <div class="col-12 col-md-6">

                            <label for="email"
                                   class="form-label fw-semibold">

                                Email
                                <span class="text-danger">*</span>

                            </label>

                            <input type="email"
                                   id="email"
                                   name="email"
                                   class="form-control <?= isset(
                                       $errors['email']
                                   ) ? 'is-invalid' : '' ?>"
                                   maxlength="150"
                                   required
                                   value="<?= htmlspecialchars(
                                       $old['email']
                                           ?? $pengguna['email'],
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>">

                            <?php if (
                                isset($errors['email'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= htmlspecialchars(
                                        $errors['email'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php endif; ?>

                        </div>

                        <!-- Nomor telepon -->
                        <div class="col-12 col-md-6">

                            <label for="nomor_telepon"
                                   class="form-label fw-semibold">

                                Nomor Telepon
                                <span class="text-danger">*</span>

                            </label>

                            <input type="tel"
                                   id="nomor_telepon"
                                   name="nomor_telepon"
                                   class="form-control <?= isset(
                                       $errors['nomor_telepon']
                                   ) ? 'is-invalid' : '' ?>"
                                   maxlength="16"
                                   pattern="\+?[0-9]{8,15}"
                                   required
                                   value="<?= htmlspecialchars(
                                       $old['nomor_telepon']
                                           ?? $pengguna['nomor_telepon'],
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>">

                            <?php if (
                                isset($errors['nomor_telepon'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= htmlspecialchars(
                                        $errors['nomor_telepon'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php endif; ?>

                        </div>

                        <!-- Peran pengguna -->
                        <div class="col-12">

                            <label for="nama_peran"
                                   class="form-label fw-semibold">

                                Peran Pengguna

                            </label>

                            <input type="text"
                                   id="nama_peran"
                                   class="form-control bg-light"
                                   value="<?= htmlspecialchars(
                                       $pengguna['nama_peran'],
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>"
                                   readonly>

                            <div class="form-text">

                                Peran pengguna tidak dapat
                                diubah melalui formulir ini.

                            </div>

                        </div>

                        <!-- Alamat -->
                        <div class="col-12">

                            <label for="alamat"
                                   class="form-label fw-semibold">

                                Alamat

                                <span class="text-muted
                                             fw-normal small">
                                    (Opsional)
                                </span>

                            </label>

                            <textarea id="alamat"
                                      name="alamat"
                                      class="form-control <?= isset(
                                          $errors['alamat']
                                      ) ? 'is-invalid' : '' ?>"
                                      rows="4"
                                      maxlength="1000"
                                      placeholder="Masukkan alamat pengguna"><?= htmlspecialchars(
                                          $old['alamat']
                                              ?? $pengguna['alamat']
                                              ?? '',
                                          ENT_QUOTES,
                                          'UTF-8'
                                      ) ?></textarea>

                            <?php if (
                                isset($errors['alamat'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= htmlspecialchars(
                                        $errors['alamat'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                    <p class="text-muted small mt-3 mb-0">

                        <span class="text-danger">*</span>

                        Wajib diisi.

                    </p>

                    <hr class="my-4">

                    <!-- Tombol formulir -->
                    <div class="d-flex flex-wrap
                                justify-content-end gap-2">

                        <a href="index.php?page=pengguna-detail&id=<?= $idPengguna ?>"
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

    <!-- Informasi akun yang sedang diedit -->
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
                        Aktif
                    </span>

                <?php else: ?>

                    <span class="badge text-bg-secondary">
                        Nonaktif
                    </span>

                <?php endif; ?>

                <hr>

                <div class="text-start">

                    <p class="text-muted small mb-1">
                        ID Pengguna
                    </p>

                    <p class="fw-semibold mb-3">

                        #<?= $idPengguna ?>

                    </p>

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

        </div>

        <!-- Informasi batasan perubahan -->
        <div class="alert alert-info mt-3">

            <div class="d-flex gap-2">

                <i class="bi bi-info-circle-fill fs-5"></i>

                <div>

                    <h6 class="fw-bold mb-2">
                        Ketentuan Perubahan
                    </h6>

                    <ul class="small mb-0 ps-3">

                        <li class="mb-1">
                            Email harus unik.
                        </li>

                        <li class="mb-1">
                            Peran pengguna tidak dapat diubah.
                        </li>

                        <li class="mb-1">
                            Password tidak diubah melalui
                            formulir ini.
                        </li>

                        <li>
                            Status akun dikelola melalui
                            halaman detail pengguna.
                        </li>

                    </ul>

                </div>

            </div>

        </div>

    </div>

</div>

<?php

require __DIR__ . '/../layouts/dashboard_footer.php';

?>