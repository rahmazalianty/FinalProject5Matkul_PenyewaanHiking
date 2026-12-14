<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">
                Tambah Peralatan
            </h4>

            <p class="text-muted mb-0">
                Tambahkan data master peralatan hiking baru.
            </p>

        </div>

        <a href="index.php?page=peralatan"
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

    <?php if (empty($daftarKategori)): ?>

        <div class="alert alert-warning">

            <i class="bi bi-exclamation-triangle me-2"></i>

            Belum terdapat kategori aktif.
            Tambahkan atau aktifkan kategori terlebih dahulu.

            <a href="index.php?page=kategori"
               class="alert-link">

                Kelola Kategori

            </a>

        </div>

    <?php endif; ?>

    <div class="row g-4">

        <!-- Formulir tambah peralatan -->
        <div class="col-12 col-xl-8">

            <form method="POST"
                  action="index.php?page=peralatan-store"
                  enctype="multipart/form-data">

                <!-- CSRF Token -->
                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars(
                           Session::csrfToken(),
                           ENT_QUOTES,
                           'UTF-8'
                       ) ?>">

                <!-- Informasi peralatan -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-header bg-white py-3">

                        <h6 class="fw-bold mb-0">

                            <i class="bi bi-box-seam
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
                                       placeholder="Contoh: Tenda Dome 4P"
                                       value="<?= htmlspecialchars(
                                           (string) (
                                               $old['nama_peralatan'] ?? ''
                                           ),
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

                            <!-- Kategori peralatan -->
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
                                            <?= (int) ($old['id_kategori'] ?? 0)
                                                === (int) $kategori['id_kategori']
                                                ? 'selected'
                                                : '' ?>>

                                            <?= htmlspecialchars(
                                                $kategori['nama_kategori'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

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
                                    Hanya kategori aktif yang tersedia.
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
                                           (string) ($old['merek'] ?? ''),
                                           ENT_QUOTES,
                                           'UTF-8'
                                       ) ?>">

                                <?php if (
                                    isset($errors['merek'])
                                ): ?>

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
                                    maxlength="2000"
                                    placeholder="Masukkan deskripsi peralatan..."><?= htmlspecialchars(
                                        (string) ($old['deskripsi'] ?? ''),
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
                                    maxlength="2000"
                                    placeholder="Contoh: Kapasitas 4 orang, berat 3 kg..."><?= htmlspecialchars(
                                        (string) ($old['spesifikasi'] ?? ''),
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

                <!-- Upload foto peralatan -->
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

                            Upload Foto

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

                        <div class="form-text">

                            Opsional. Format JPG, JPEG, PNG,
                            atau WEBP dengan ukuran maksimal 2 MB.

                            Jika penyimpanan gagal, pilih
                            kembali file foto.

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
                                           placeholder="50000"
                                           value="<?= htmlspecialchars(
                                               (string) (
                                                   $old['harga_sewa_per_hari']
                                                   ?? ''
                                               ),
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
                                           placeholder="25000"
                                           value="<?= htmlspecialchars(
                                               (string) (
                                                   $old['denda_per_hari']
                                                   ?? '0'
                                               ),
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

                                Masukkan nominal tanpa pemisah ribuan.
                                Contoh: 50000 untuk Rp50.000.

                            </small>

                        </div>

                    </div>

                </div>

                <!-- Status awal dan tombol simpan -->
                <div class="card border-0 shadow-sm">

                    <div class="card-body p-4">

                        <label class="form-label fw-semibold">
                            Status Awal Peralatan
                        </label>

                        <div class="border rounded bg-light p-3">

                            <span class="text-success fw-semibold">

                                <i class="bi bi-check-circle me-1"></i>

                                Aktif

                            </span>

                        </div>

                        <div class="form-text">

                            Peralatan baru otomatis berstatus aktif.
                            Status dapat diubah melalui halaman detail.

                        </div>

                        <hr class="my-4">

                        <div class="d-flex flex-wrap
                                    justify-content-end gap-2">

                            <a href="index.php?page=peralatan"
                               class="btn btn-outline-secondary">

                                Batal

                            </a>

                            <button type="submit"
                                    class="btn btn-success"
                                    <?= empty($daftarKategori)
                                        ? 'disabled'
                                        : '' ?>>

                                <i class="bi bi-save me-1"></i>

                                Simpan Peralatan

                            </button>

                        </div>

                    </div>

                </div>

            </form>

        </div>

        <!-- Panduan pengisian -->
        <div class="col-12 col-xl-4">

            <div class="card border-0 shadow-sm mb-3">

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

                        <i class="bi bi-box-seam
                                  text-success fs-5">
                        </i>

                        <div>

                            <h6 class="fw-semibold mb-1">
                                Data Master Peralatan
                            </h6>

                            <p class="small text-muted mb-0">

                                Gunakan nama peralatan yang jelas
                                agar mudah ditemukan oleh pelanggan.

                            </p>

                        </div>

                    </div>

                    <div class="d-flex gap-3 mb-4">

                        <i class="bi bi-folder
                                  text-success fs-5">
                        </i>

                        <div>

                            <h6 class="fw-semibold mb-1">
                                Kategori
                            </h6>

                            <p class="small text-muted mb-0">

                                Pilih kategori yang sesuai dengan
                                jenis peralatan yang ditambahkan.

                            </p>

                        </div>

                    </div>

                    <div class="d-flex gap-3 mb-4">

                        <i class="bi bi-cash-stack
                                  text-success fs-5">
                        </i>

                        <div>

                            <h6 class="fw-semibold mb-1">
                                Harga Sewa dan Denda
                            </h6>

                            <p class="small text-muted mb-0">

                                Harga sewa dihitung per hari.
                                Tarif denda digunakan untuk
                                menghitung keterlambatan pengembalian.

                            </p>

                        </div>

                    </div>

                    <div class="d-flex gap-3">

                        <i class="bi bi-card-list
                                  text-success fs-5">
                        </i>

                        <div>

                            <h6 class="fw-semibold mb-1">
                                Spesifikasi
                            </h6>

                            <p class="small text-muted mb-0">

                                Cantumkan ukuran, kapasitas, bahan,
                                berat, atau informasi teknis lainnya.

                            </p>

                        </div>

                    </div>

                </div>

            </div>

            <!-- Informasi inventaris -->
            <div class="card border-0 shadow-sm mb-3">

                <div class="card-header bg-white py-3">

                    <h6 class="fw-bold mb-0">

                        <i class="bi bi-boxes
                                  text-success me-2">
                        </i>

                        Informasi Inventaris

                    </h6>

                </div>

                <div class="card-body">

                    <p class="small text-muted">

                        Formulir ini hanya digunakan untuk
                        menambahkan data master peralatan.

                    </p>

                    <p class="small text-muted mb-0">

                        Jumlah stok tidak diisi secara manual.
                        Petugas Gudang akan menambahkan
                        setiap unit fisik melalui menu
                        Pengelolaan Unit Inventaris.

                    </p>

                </div>

            </div>

            <div class="alert alert-light border mb-0">

                <small class="text-muted">

                    <i class="bi bi-exclamation-circle me-1"></i>

                    Kolom bertanda bintang
                    <span class="text-danger">*</span>
                    wajib diisi.

                </small>

            </div>

        </div>

    </div>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>