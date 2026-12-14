<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>

<?php

$idPeralatan = (int) (
    $old['id_peralatan'] ?? 0
);

$kodeUnit = $old['kode_unit'] ?? '';

$kondisiUnit = $old['kondisi_unit']
    ?? 'Baik';

$statusOperasional = $old['status_operasional']
    ?? 'Siap';

$tanggalPengadaan = $old['tanggal_pengadaan']
    ?? '';

$catatan = $old['catatan'] ?? '';

?>

<!-- Judul halaman -->
<div class="d-flex flex-wrap
            justify-content-between
            align-items-center gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1"
            style="color: #234D35;">

            Tambah Unit Inventaris

        </h2>

        <p class="text-secondary mb-0">

            Daftarkan unit fisik baru
            berdasarkan master peralatan.

        </p>

    </div>

    <a href="index.php?page=unit-inventaris"
       class="btn btn-outline-secondary">

        <i class="bi bi-arrow-left me-2"></i>

        Kembali

    </a>

</div>


<!-- Pesan kesalahan -->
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


<!-- Informasi peralatan aktif -->
<?php if (empty($daftarPeralatan)): ?>

    <div class="alert alert-warning">

        <i class="bi bi-exclamation-triangle me-2"></i>

        Belum tersedia master peralatan aktif.

        Hubungi Admin untuk menambahkan atau
        mengaktifkan master peralatan dan kategorinya.

    </div>

<?php endif; ?>


<div class="row g-4">

    <!-- Formulir utama -->
    <div class="col-lg-8">

        <form method="POST"
              action="index.php?page=unit-inventaris-store">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars(
                       Session::csrfToken(),
                       ENT_QUOTES,
                       'UTF-8'
                   ) ?>">


            <!-- Informasi identitas unit -->
            <div class="card border-0 shadow-sm
                        rounded-4 mb-4">

                <div class="card-header bg-white
                            border-0 px-4 pt-4">

                    <h5 class="fw-bold mb-0">

                        <i class="bi bi-box-seam
                                  text-success me-2">
                        </i>

                        Identitas Unit

                    </h5>

                </div>

                <div class="card-body p-4">

                    <div class="row g-3">

                        <!-- Master peralatan -->
                        <div class="col-12">

                            <label for="id_peralatan"
                                   class="form-label fw-semibold">

                                Master Peralatan

                                <span class="text-danger">*</span>

                            </label>

                            <select
                                class="form-select <?= isset(
                                    $errors['id_peralatan']
                                ) ? 'is-invalid' : '' ?>"
                                id="id_peralatan"
                                name="id_peralatan"
                                required>

                                <option value="">

                                    Pilih Master Peralatan

                                </option>

                                <?php foreach (
                                    $daftarPeralatan as $item
                                ): ?>

                                    <option
                                        value="<?= (int) $item['id_peralatan'] ?>"
                                        <?= $idPeralatan ===
                                            (int) $item['id_peralatan']
                                            ? 'selected'
                                            : '' ?>>

                                        <?= htmlspecialchars(
                                            $item['nama_peralatan'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                        -

                                        <?= htmlspecialchars(
                                            $item['merek'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                        (<?= htmlspecialchars(
                                            $item['nama_kategori'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>)

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <?php if (
                                isset($errors['id_peralatan'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= htmlspecialchars(
                                        $errors['id_peralatan'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php endif; ?>

                            <div class="form-text">

                                Hanya peralatan dan kategori
                                aktif yang dapat dipilih.

                            </div>

                        </div>


                        <!-- Kode unit -->
                        <div class="col-md-6">

                            <label for="kode_unit"
                                   class="form-label fw-semibold">

                                Kode Unit

                                <span class="text-danger">*</span>

                            </label>

                            <input type="text"
                                   class="form-control <?= isset(
                                       $errors['kode_unit']
                                   ) ? 'is-invalid' : '' ?>"
                                   id="kode_unit"
                                   name="kode_unit"
                                   minlength="3"
                                   maxlength="50"
                                   pattern="[A-Za-z0-9\-]{3,50}"
                                   placeholder="Contoh: TND-004"
                                   style="text-transform: uppercase;"
                                   value="<?= htmlspecialchars(
                                       $kodeUnit,
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>"
                                   required>

                            <?php if (
                                isset($errors['kode_unit'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= htmlspecialchars(
                                        $errors['kode_unit'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php endif; ?>

                            <div class="form-text">

                                Kode unik, 3–50 karakter.
                                Gunakan huruf, angka,
                                atau tanda hubung.

                            </div>

                        </div>


                        <!-- Tanggal pengadaan -->
                        <div class="col-md-6">

                            <label for="tanggal_pengadaan"
                                   class="form-label fw-semibold">

                                Tanggal Pengadaan

                            </label>

                            <input type="date"
                                   class="form-control <?= isset(
                                       $errors['tanggal_pengadaan']
                                   ) ? 'is-invalid' : '' ?>"
                                   id="tanggal_pengadaan"
                                   name="tanggal_pengadaan"
                                   min="1000-01-01"
                                   max="<?= date('Y-m-d') ?>"
                                   value="<?= htmlspecialchars(
                                       $tanggalPengadaan,
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>">

                            <?php if (
                                isset($errors['tanggal_pengadaan'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= htmlspecialchars(
                                        $errors['tanggal_pengadaan'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php endif; ?>

                            <div class="form-text">

                                Opsional. Tidak boleh
                                melebihi tanggal hari ini.

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- Kondisi dan status operasional -->
            <div class="card border-0 shadow-sm
                        rounded-4 mb-4">

                <div class="card-header bg-white
                            border-0 px-4 pt-4">

                    <h5 class="fw-bold mb-0">

                        <i class="bi bi-clipboard-check
                                  text-success me-2">
                        </i>

                        Kondisi dan Status Operasional

                    </h5>

                </div>

                <div class="card-body p-4">

                    <div class="row g-3">

                        <!-- Kondisi fisik -->
                        <div class="col-md-6">

                            <label for="kondisi_unit"
                                   class="form-label fw-semibold">

                                Kondisi Unit

                                <span class="text-danger">*</span>

                            </label>

                            <select
                                class="form-select <?= isset(
                                    $errors['kondisi_unit']
                                ) ? 'is-invalid' : '' ?>"
                                id="kondisi_unit"
                                name="kondisi_unit"
                                required>

                                <?php foreach (
                                    $daftarKondisi as $pilihan
                                ): ?>

                                    <option
                                        value="<?= htmlspecialchars(
                                            $pilihan,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                        <?= $kondisiUnit === $pilihan
                                            ? 'selected'
                                            : '' ?>>

                                        <?= htmlspecialchars(
                                            $pilihan,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <?php if (
                                isset($errors['kondisi_unit'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= htmlspecialchars(
                                        $errors['kondisi_unit'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php endif; ?>

                        </div>


                        <!-- Status operasional -->
                        <div class="col-md-6">

                            <label for="status_operasional"
                                   class="form-label fw-semibold">

                                Status Operasional

                                <span class="text-danger">*</span>

                            </label>

                            <select
                                class="form-select <?= isset(
                                    $errors['status_operasional']
                                ) ? 'is-invalid' : '' ?>"
                                id="status_operasional"
                                name="status_operasional"
                                required>

                                <?php foreach (
                                    $daftarStatus as $pilihan
                                ): ?>

                                    <option
                                        value="<?= htmlspecialchars(
                                            $pilihan,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                        <?= $statusOperasional === $pilihan
                                            ? 'selected'
                                            : '' ?>>

                                        <?= htmlspecialchars(
                                            $pilihan,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <?php if (
                                isset($errors['status_operasional'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= htmlspecialchars(
                                        $errors['status_operasional'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php endif; ?>

                        </div>


                        <!-- Informasi aturan kondisi -->
                        <div class="col-12">

                            <div class="alert alert-light
                                        border mb-0">

                                <small class="text-secondary">

                                    <i class="bi bi-info-circle
                                              text-success me-1">
                                    </i>

                                    Unit dengan kondisi Rusak Berat
                                    tidak diperbolehkan memiliki
                                    status operasional Siap.

                                </small>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- Catatan tambahan -->
            <div class="card border-0 shadow-sm
                        rounded-4 mb-4">

                <div class="card-header bg-white
                            border-0 px-4 pt-4">

                    <h5 class="fw-bold mb-0">

                        <i class="bi bi-journal-text
                                  text-success me-2">
                        </i>

                        Catatan Tambahan

                    </h5>

                </div>

                <div class="card-body p-4">

                    <label for="catatan"
                           class="form-label fw-semibold">

                        Catatan Unit

                    </label>

                    <textarea
                        class="form-control <?= isset(
                            $errors['catatan']
                        ) ? 'is-invalid' : '' ?>"
                        id="catatan"
                        name="catatan"
                        rows="4"
                        maxlength="1000"
                        placeholder="Masukkan informasi tambahan mengenai unit..."><?= htmlspecialchars(
                            $catatan,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?></textarea>

                    <?php if (
                        isset($errors['catatan'])
                    ): ?>

                        <div class="invalid-feedback">

                            <?= htmlspecialchars(
                                $errors['catatan'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </div>

                    <?php endif; ?>

                    <div class="form-text">

                        Opsional. Maksimal 1.000 karakter.

                    </div>

                </div>

            </div>


            <!-- Tombol penyimpanan -->
            <div class="card border-0 shadow-sm
                        rounded-4">

                <div class="card-body p-4">

                    <div class="d-flex flex-wrap
                                justify-content-between
                                align-items-center gap-3">

                        <small class="text-secondary">

                            <span class="text-danger">*</span>

                            Wajib diisi.

                        </small>

                        <div class="d-flex flex-wrap gap-2">

                            <a href="index.php?page=unit-inventaris"
                               class="btn btn-outline-secondary">

                                Batal

                            </a>

                            <button type="submit"
                                    class="btn btn-success"
                                    <?= empty($daftarPeralatan)
                                        ? 'disabled'
                                        : '' ?>>

                                <i class="bi bi-save me-2"></i>

                                Simpan Unit

                            </button>

                        </div>

                    </div>

                </div>

            </div>

        </form>

    </div>


    <!-- Informasi pendukung -->
    <div class="col-lg-4">

        <!-- Panduan kode unit -->
        <div class="card border-0 shadow-sm
                    rounded-4 mb-4">

            <div class="card-body p-4">

                <div class="rounded-4
                            bg-success-subtle
                            text-success
                            d-flex
                            align-items-center
                            justify-content-center mb-4"
                     style="height: 120px;">

                    <i class="bi bi-upc-scan"
                       style="font-size: 4rem;">
                    </i>

                </div>

                <h5 class="fw-bold"
                    style="color: #234D35;">

                    Panduan Kode Unit

                </h5>

                <p class="text-secondary small">

                    Setiap unit fisik harus mempunyai
                    kode identitas yang berbeda.

                </p>

                <div class="border rounded-3 p-3 mb-3">

                    <div class="fw-bold text-success">

                        TND-004

                    </div>

                    <small class="text-secondary">

                        Contoh kode unit tenda.

                    </small>

                </div>

                <div class="border rounded-3 p-3 mb-3">

                    <div class="fw-bold text-success">

                        CRR-003

                    </div>

                    <small class="text-secondary">

                        Contoh kode unit carrier.

                    </small>

                </div>

                <div class="border rounded-3 p-3">

                    <div class="fw-bold text-success">

                        SLP-002

                    </div>

                    <small class="text-secondary">

                        Contoh kode unit sleeping bag.

                    </small>

                </div>

                <hr>

                <small class="text-secondary">

                    Kode akan otomatis disimpan
                    menggunakan huruf kapital.

                </small>

            </div>

        </div>


        <!-- Panduan status operasional -->
        <div class="card border-0 shadow-sm
                    rounded-4">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-3"
                    style="color: #234D35;">

                    Panduan Status

                </h5>

                <div class="mb-3">

                    <span class="badge bg-success-subtle
                                 text-success mb-2">

                        Siap

                    </span>

                    <p class="small text-secondary mb-0">

                        Unit siap secara operasional.
                        Jadwal penyewaan tetap harus diperiksa.

                    </p>

                </div>

                <div class="mb-3">

                    <span class="badge bg-warning-subtle
                                 text-warning-emphasis mb-2">

                        Perawatan

                    </span>

                    <p class="small text-secondary mb-0">

                        Unit sedang menjalani perawatan
                        dan tidak dapat dialokasikan.

                    </p>

                </div>

                <div class="mb-3">

                    <span class="badge bg-danger-subtle
                                 text-danger mb-2">

                        Hilang

                    </span>

                    <p class="small text-secondary mb-0">

                        Unit dinyatakan hilang dan tidak
                        dapat digunakan untuk penyewaan.

                    </p>

                </div>

                <div>

                    <span class="badge bg-secondary-subtle
                                 text-secondary mb-2">

                        Tidak Aktif

                    </span>

                    <p class="small text-secondary mb-0">

                        Unit tidak digunakan dalam
                        operasional penyewaan.

                    </p>

                </div>

            </div>

        </div>

    </div>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>