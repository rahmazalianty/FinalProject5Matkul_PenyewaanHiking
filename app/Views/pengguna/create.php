<?php

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<!-- Judul halaman -->
<div class="d-flex flex-wrap
            justify-content-between
            align-items-center gap-3 mb-4">

    <div>
        <h4 class="fw-bold mb-1">
            Tambah Petugas
        </h4>

        <p class="text-muted mb-0">
            Tambahkan akun petugas baru
            untuk mengakses sistem.
        </p>
    </div>

    <a href="index.php?page=pengguna"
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

    <!-- Formulir tambah petugas -->
    <div class="col-12 col-xl-8">

        <div class="card border-0 shadow-sm">

            <div class="card-body p-3 p-md-4">

                <div class="d-flex align-items-center
                            gap-3 mb-4">

                    <div class="bg-success-subtle
                                text-success
                                rounded-3 p-3">

                        <i class="bi bi-person-plus-fill
                                  fs-4">
                        </i>

                    </div>

                    <div>
                        <h5 class="fw-bold mb-1">
                            Informasi Petugas
                        </h5>

                        <p class="text-muted small mb-0">
                            Lengkapi data akun petugas baru.
                        </p>
                    </div>

                </div>

                <hr>

                <form method="POST"
                      action="index.php?page=pengguna-store">

                    <!-- CSRF token -->
                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars(
                               Session::csrfToken(),
                               ENT_QUOTES,
                               'UTF-8'
                           ) ?>">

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
                                   placeholder="Masukkan nama lengkap"
                                   minlength="3"
                                   maxlength="100"
                                   required
                                   value="<?= htmlspecialchars(
                                       $old['nama_lengkap'] ?? '',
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
                                   placeholder="nama@example.com"
                                   maxlength="150"
                                   required
                                   value="<?= htmlspecialchars(
                                       $old['email'] ?? '',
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
                                   placeholder="081234567890"
                                   maxlength="16"
                                   pattern="\+?[0-9]{8,15}"
                                   required
                                   value="<?= htmlspecialchars(
                                       $old['nomor_telepon'] ?? '',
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

                        <!-- Peran petugas -->
                        <div class="col-12">

                            <label for="id_peran"
                                   class="form-label fw-semibold">

                                Peran Petugas
                                <span class="text-danger">*</span>

                            </label>

                            <select id="id_peran"
                                    name="id_peran"
                                    class="form-select <?= isset(
                                        $errors['id_peran']
                                    ) ? 'is-invalid' : '' ?>"
                                    required>

                                <option value="">
                                    Pilih peran petugas
                                </option>

                                <?php foreach (
                                    $daftarPeran as $peran
                                ): ?>

                                    <option
                                        value="<?= (int) $peran[
                                            'id_peran'
                                        ] ?>"

                                        <?= (int) (
                                            $old['id_peran'] ?? 0
                                        ) === (int) $peran['id_peran']
                                            ? 'selected'
                                            : '' ?>>

                                        <?= htmlspecialchars(
                                            $peran['nama_peran'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <?php if (
                                isset($errors['id_peran'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= htmlspecialchars(
                                        $errors['id_peran'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php endif; ?>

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
                                      rows="3"
                                      maxlength="1000"
                                      placeholder="Masukkan alamat petugas"><?= htmlspecialchars(
                                          $old['alamat'] ?? '',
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

                        <!-- Password -->
                        <div class="col-12 col-md-6">

                            <label for="password"
                                   class="form-label fw-semibold">

                                Password
                                <span class="text-danger">*</span>

                            </label>

                            <input type="password"
                                   id="password"
                                   name="password"
                                   class="form-control <?= isset(
                                       $errors['password']
                                   ) ? 'is-invalid' : '' ?>"
                                   placeholder="Minimal 12 karakter"
                                   minlength="12"
                                   maxlength="72"
                                   autocomplete="new-password"
                                   required>

                            <?php if (
                                isset($errors['password'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= htmlspecialchars(
                                        $errors['password'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php endif; ?>

                            <div class="form-text">
                                Minimal 12 karakter,
                                maksimal 72 byte.
                            </div>

                        </div>

                        <!-- Konfirmasi password -->
                        <div class="col-12 col-md-6">

                            <label for="konfirmasi_password"
                                   class="form-label fw-semibold">

                                Konfirmasi Password
                                <span class="text-danger">*</span>

                            </label>

                            <input type="password"
                                   id="konfirmasi_password"
                                   name="konfirmasi_password"
                                   class="form-control <?= isset(
                                       $errors['konfirmasi_password']
                                   ) ? 'is-invalid' : '' ?>"
                                   placeholder="Ulangi password"
                                   minlength="12"
                                   maxlength="72"
                                   autocomplete="new-password"
                                   required>

                            <?php if (
                                isset($errors['konfirmasi_password'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= htmlspecialchars(
                                        $errors['konfirmasi_password'],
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

                        <a href="index.php?page=pengguna"
                           class="btn btn-outline-secondary">

                            Batal

                        </a>

                        <button type="submit"
                                class="btn btn-success">

                            <i class="bi bi-save me-1"></i>

                            Simpan Petugas

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

    <!-- Informasi tambahan -->
    <div class="col-12 col-xl-4">

        <div class="card border-0 shadow-sm">

            <div class="card-body p-4">

                <h6 class="fw-bold mb-3">

                    <i class="bi bi-info-circle-fill
                              text-success me-2">
                    </i>

                    Informasi Peran

                </h6>

                <div class="mb-3">

                    <h6 class="fw-semibold small">
                        Petugas Administrasi
                    </h6>

                    <p class="text-muted small mb-0">
                        Bertanggung jawab mengelola
                        penyewaan, konfirmasi transaksi,
                        verifikasi pembayaran, dan
                        data pelanggan.
                    </p>

                </div>

                <hr>

                <div>

                    <h6 class="fw-semibold small">
                        Petugas Gudang
                    </h6>

                    <p class="text-muted small mb-0">
                        Bertanggung jawab mengelola
                        unit inventaris, alokasi barang,
                        penyerahan, pengembalian,
                        dan pemeriksaan kondisi peralatan.
                    </p>

                </div>

            </div>

        </div>

        <div class="alert alert-success mt-3">

            <div class="d-flex gap-2">

                <i class="bi bi-shield-check fs-5"></i>

                <div>

                    <h6 class="fw-bold">
                        Keamanan Akun
                    </h6>

                    <p class="small mb-0">
                        Akun petugas baru otomatis aktif.
                        Password disimpan dalam bentuk hash
                        dan tidak ditampilkan kembali
                        oleh sistem.
                    </p>

                </div>

            </div>

        </div>

    </div>

</div>

<?php

require __DIR__ . '/../layouts/dashboard_footer.php';

?>