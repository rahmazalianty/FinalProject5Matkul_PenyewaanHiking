<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>

<?php

$idUnit = (int) $unit['id_unit'];

$jumlahAlokasi = (int) $unit['jumlah_alokasi'];

$jumlahAlokasiAktif =
    (int) $unit['jumlah_alokasi_aktif'];

$kodeTerkunci = $jumlahAlokasi > 0;

$kodeUnit = $kodeTerkunci
    ? $unit['kode_unit']
    : ($old['kode_unit'] ?? $unit['kode_unit']);

$tanggalPengadaan = $old['tanggal_pengadaan']
    ?? $unit['tanggal_pengadaan']
    ?? '';

$catatan = $old['catatan']
    ?? $unit['catatan']
    ?? '';

$warnaKondisi = [
    'Baik' => 'success',
    'Rusak Ringan' => 'warning',
    'Rusak Berat' => 'danger'
];

$warnaStatus = [
    'Siap' => 'success',
    'Perawatan' => 'warning',
    'Hilang' => 'danger',
    'Tidak Aktif' => 'secondary'
];

$badgeKondisi =
    $warnaKondisi[$unit['kondisi_unit']]
    ?? 'secondary';

$badgeStatus =
    $warnaStatus[$unit['status_operasional']]
    ?? 'secondary';

// Memeriksa foto master peralatan.
$lokasiFoto = (string) (
    $unit['lokasi_foto'] ?? ''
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

<!-- Judul halaman -->
<div class="d-flex flex-wrap
            justify-content-between
            align-items-center gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1"
            style="color: #234D35;">

            Edit Unit Inventaris

        </h2>

        <p class="text-secondary mb-0">

            Perbarui informasi administratif
            unit fisik peralatan.

        </p>

    </div>

    <a href="index.php?page=unit-inventaris-detail&id=<?= $idUnit ?>"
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


<!-- Informasi batasan perubahan -->
<?php if ($kodeTerkunci): ?>

    <div class="alert alert-warning">

        <i class="bi bi-lock me-2"></i>

        Unit ini telah memiliki riwayat alokasi.

        Kode unit tidak dapat diubah,
        tetapi tanggal pengadaan dan catatan
        masih dapat diperbarui.

    </div>

<?php endif; ?>


<div class="row g-4">

    <!-- Formulir edit -->
    <div class="col-lg-8">

        <form method="POST"
              action="index.php?page=unit-inventaris-update">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars(
                       Session::csrfToken(),
                       ENT_QUOTES,
                       'UTF-8'
                   ) ?>">

            <input type="hidden"
                   name="id_unit"
                   value="<?= $idUnit ?>">


            <!-- Identitas unit -->
            <div class="card border-0 shadow-sm
                        rounded-4 mb-4">

                <div class="card-header bg-white
                            border-0 px-4 pt-4">

                    <h5 class="fw-bold mb-0">

                        <i class="bi bi-pencil-square
                                  text-success me-2">
                        </i>

                        Informasi Unit

                    </h5>

                </div>

                <div class="card-body p-4">

                    <div class="row g-3">

                        <!-- Master peralatan -->
                        <div class="col-12">

                            <label for="master_peralatan"
                                   class="form-label fw-semibold">

                                Master Peralatan

                            </label>

                            <input type="text"
                                   class="form-control bg-light"
                                   id="master_peralatan"
                                   value="<?= htmlspecialchars(
                                       $unit['nama_peralatan']
                                       . ' - '
                                       . ($unit['merek'] ?? '-'),
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>"
                                   readonly>

                            <div class="form-text">

                                <i class="bi bi-lock me-1"></i>

                                Master peralatan tidak dapat
                                diubah setelah unit dibuat.

                            </div>

                        </div>


                        <!-- Kategori -->
                        <div class="col-12">

                            <label for="kategori"
                                   class="form-label fw-semibold">

                                Kategori

                            </label>

                            <input type="text"
                                   class="form-control bg-light"
                                   id="kategori"
                                   value="<?= htmlspecialchars(
                                       $unit['nama_kategori'],
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>"
                                   readonly>

                        </div>


                        <!-- Kode unit -->
                        <div class="col-md-6">

                            <label for="kode_unit"
                                   class="form-label fw-semibold">

                                Kode Unit

                                <span class="text-danger">*</span>

                            </label>

                            <input type="text"
                                   class="form-control
                                   <?= $kodeTerkunci
                                       ? 'bg-light'
                                       : '' ?>
                                   <?= isset($errors['kode_unit'])
                                       ? 'is-invalid'
                                       : '' ?>"
                                   id="kode_unit"
                                   name="kode_unit"
                                   minlength="3"
                                   maxlength="50"
                                   pattern="[A-Za-z0-9\-]{3,50}"
                                   style="text-transform: uppercase;"
                                   value="<?= htmlspecialchars(
                                       $kodeUnit,
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>"
                                   <?= $kodeTerkunci
                                       ? 'readonly'
                                       : '' ?>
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

                                <?php if ($kodeTerkunci): ?>

                                    <i class="bi bi-lock me-1"></i>

                                    Kode unit terkunci karena
                                    memiliki riwayat alokasi.

                                <?php else: ?>

                                    Kode unik, 3–50 karakter.
                                    Gunakan huruf, angka,
                                    atau tanda hubung.

                                <?php endif; ?>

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


            <!-- Informasi kondisi dan status -->
            <div class="card border-0 shadow-sm
                        rounded-4 mb-4">

                <div class="card-header bg-white
                            border-0 px-4 pt-4">

                    <h5 class="fw-bold mb-0">

                        <i class="bi bi-clipboard-check
                                  text-success me-2">
                        </i>

                        Kondisi dan Status Saat Ini

                    </h5>

                </div>

                <div class="card-body p-4">

                    <div class="row g-3 mb-3">

                        <div class="col-md-6">

                            <label class="form-label
                                          fw-semibold">

                                Kondisi Fisik

                            </label>

                            <div class="border rounded-3
                                        bg-light p-3">

                                <span class="badge rounded-pill
                                             bg-<?= $badgeKondisi ?>-subtle
                                             text-<?= $badgeKondisi ?>">

                                    <?= htmlspecialchars(
                                        $unit['kondisi_unit'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </span>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label
                                          fw-semibold">

                                Status Operasional

                            </label>

                            <div class="border rounded-3
                                        bg-light p-3">

                                <span class="badge rounded-pill
                                             bg-<?= $badgeStatus ?>-subtle
                                             text-<?= $badgeStatus ?>">

                                    <?= htmlspecialchars(
                                        $unit['status_operasional'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </span>

                            </div>

                        </div>

                    </div>

                    <div class="alert alert-light border mb-0">

                        <small class="text-secondary">

                            <i class="bi bi-info-circle
                                      text-success me-1">
                            </i>

                            Perubahan kondisi fisik dan
                            status operasional dilakukan
                            melalui halaman Detail Unit.

                            Simpan perubahan pada formulir ini
                            terlebih dahulu jika diperlukan.

                            <a href="index.php?page=unit-inventaris-detail&id=<?= $idUnit ?>"
                               class="text-success fw-semibold">

                                Buka Detail Unit

                            </a>

                        </small>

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

                            <a href="index.php?page=unit-inventaris-detail&id=<?= $idUnit ?>"
                               class="btn btn-outline-secondary">

                                Batal

                            </a>

                            <button type="submit"
                                    class="btn btn-success">

                                <i class="bi bi-save me-2"></i>

                                Simpan Perubahan

                            </button>

                        </div>

                    </div>

                </div>

            </div>

        </form>

    </div>


    <!-- Informasi pendukung -->
    <div class="col-lg-4">

        <!-- Ringkasan unit -->
        <div class="card border-0 shadow-sm
                    rounded-4 mb-4">

            <div class="card-body p-4">

                <?php if ($fotoTersedia): ?>

                    <img src="<?= htmlspecialchars(
                             $lokasiFoto,
                             ENT_QUOTES,
                             'UTF-8'
                         ) ?>"
                         alt="<?= htmlspecialchars(
                             $unit['nama_peralatan'],
                             ENT_QUOTES,
                             'UTF-8'
                         ) ?>"
                         class="img-fluid rounded-4
                                w-100 mb-3"
                         style="height: 180px;
                                object-fit: contain;
                                background-color: #E8EFE8;">

                <?php else: ?>

                    <div class="rounded-4
                                bg-success-subtle
                                text-success
                                d-flex align-items-center
                                justify-content-center mb-3"
                         style="height: 180px;">

                        <i class="bi bi-box-seam"
                           style="font-size: 4rem;">
                        </i>

                    </div>

                <?php endif; ?>

                <small class="text-secondary">

                    Kode Unit Saat Ini

                </small>

                <h4 class="fw-bold mt-1"
                    style="color: #234D35;">

                    <?= htmlspecialchars(
                        $unit['kode_unit'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </h4>

                <p class="fw-semibold mb-1">

                    <?= htmlspecialchars(
                        $unit['nama_peralatan'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </p>

                <p class="text-secondary small mb-3">

                    <?= htmlspecialchars(
                        $unit['merek'] ?? '-',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                    &middot;

                    <?= htmlspecialchars(
                        $unit['nama_kategori'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </p>

                <hr>

                <div class="d-flex
                            justify-content-between
                            align-items-center mb-3">

                    <small class="text-secondary">

                        Total Alokasi

                    </small>

                    <span class="fw-bold">

                        <?= $jumlahAlokasi ?>

                    </span>

                </div>

                <div class="d-flex
                            justify-content-between
                            align-items-center mb-3">

                    <small class="text-secondary">

                        Alokasi Aktif

                    </small>

                    <span class="fw-bold text-success">

                        <?= $jumlahAlokasiAktif ?>

                    </span>

                </div>

                <hr>

                <small class="text-secondary">

                    Terakhir Diperbarui

                </small>

                <div class="fw-semibold mt-1">

                    <?= date(
                        'd/m/Y H:i',
                        strtotime(
                            $unit['diperbarui_pada']
                        )
                    ) ?> WIB

                </div>

            </div>

        </div>


        <!-- Panduan perubahan data -->
        <div class="card border-0 shadow-sm
                    rounded-4">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-3"
                    style="color: #234D35;">

                    <i class="bi bi-info-circle me-2"></i>

                    Panduan Edit

                </h5>

                <div class="d-flex gap-2 mb-3">

                    <i class="bi bi-check-circle
                              text-success">
                    </i>

                    <small class="text-secondary">

                        Tanggal pengadaan dan catatan
                        dapat diperbarui.

                    </small>

                </div>

                <div class="d-flex gap-2 mb-3">

                    <i class="bi bi-shield-check
                              text-success">
                    </i>

                    <small class="text-secondary">

                        Kode unit hanya dapat diubah
                        jika belum memiliki riwayat
                        alokasi.

                    </small>

                </div>

                <div class="d-flex gap-2 mb-3">

                    <i class="bi bi-lock
                              text-secondary">
                    </i>

                    <small class="text-secondary">

                        Master peralatan tidak dapat
                        diganti setelah unit dibuat.

                    </small>

                </div>

                <div class="d-flex gap-2">

                    <i class="bi bi-arrow-repeat
                              text-success">
                    </i>

                    <small class="text-secondary">

                        Kondisi dan status operasional
                        diperbarui melalui halaman
                        Detail Unit.

                    </small>

                </div>

            </div>

        </div>

    </div>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>