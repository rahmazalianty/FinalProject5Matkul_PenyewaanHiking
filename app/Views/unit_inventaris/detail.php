<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>

<?php

$idUnit = (int) $unit['id_unit'];

$jumlahAlokasi = (int) $unit['jumlah_alokasi'];

$jumlahAlokasiAktif =
    (int) $unit['jumlah_alokasi_aktif'];

$kondisiUnit = $unit['kondisi_unit'];

$statusUnit = $unit['status_operasional'];

$kondisiPilihan = $old['kondisi_unit']
    ?? $kondisiUnit;

$statusPilihan = $old['status_operasional']
    ?? $statusUnit;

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

$badgeKondisi = $warnaKondisi[$kondisiUnit]
    ?? 'secondary';

$badgeStatus = $warnaStatus[$statusUnit]
    ?? 'secondary';

$masterAktif =
    (int) $unit['status_peralatan'] === 1;

$kategoriAktif =
    (int) $unit['status_kategori'] === 1;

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

            Detail Unit Inventaris

        </h2>

        <p class="text-secondary mb-0">

            Informasi lengkap unit fisik
            dan status operasional peralatan.

        </p>

    </div>

    <div class="d-flex flex-wrap gap-2">

        <a href="index.php?page=unit-inventaris"
           class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left me-2"></i>

            Kembali

        </a>

        <a href="index.php?page=unit-inventaris-edit&id=<?= $idUnit ?>"
           class="btn btn-success">

            <i class="bi bi-pencil-square me-2"></i>

            Edit Unit

        </a>

    </div>

</div>


<!-- Pesan keberhasilan -->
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


<!-- Peringatan master nonaktif -->
<?php if (!$masterAktif || !$kategoriAktif): ?>

    <div class="alert alert-warning">

        <i class="bi bi-exclamation-triangle me-2"></i>

        Master peralatan atau kategori unit ini
        sedang nonaktif.

        Unit tidak dapat digunakan untuk
        pengajuan penyewaan baru selama
        master atau kategorinya nonaktif.

    </div>

<?php endif; ?>


<div class="row g-4">

    <!-- Informasi utama -->
    <div class="col-lg-8">

        <!-- Identitas unit -->
        <div class="card border-0 shadow-sm
                    rounded-4 mb-4">

            <div class="card-header bg-white
                        border-0 px-4 pt-4">

                <h5 class="fw-bold mb-0">

                    <i class="bi bi-upc-scan
                              text-success me-2">
                    </i>

                    Identitas Unit

                </h5>

            </div>

            <div class="card-body p-4">

                <div class="row g-4">

                    <div class="col-md-6">

                        <small class="text-secondary">

                            Kode Unit

                        </small>

                        <h3 class="fw-bold mt-1 mb-0"
                            style="color: #234D35;">

                            <?= htmlspecialchars(
                                $unit['kode_unit'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </h3>

                    </div>

                    <div class="col-md-6">

                        <small class="text-secondary">

                            ID Unit

                        </small>

                        <div class="fw-semibold mt-1">

                            #<?= $idUnit ?>

                        </div>

                    </div>

                    <div class="col-md-6">

                        <small class="text-secondary">

                            Nama Peralatan

                        </small>

                        <div class="fw-semibold mt-1">

                            <?= htmlspecialchars(
                                $unit['nama_peralatan'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </div>

                    </div>

                    <div class="col-md-6">

                        <small class="text-secondary">

                            Kategori

                        </small>

                        <div class="fw-semibold mt-1">

                            <?= htmlspecialchars(
                                $unit['nama_kategori'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </div>

                    </div>

                    <div class="col-md-6">

                        <small class="text-secondary">

                            Merek

                        </small>

                        <div class="fw-semibold mt-1">

                            <?= htmlspecialchars(
                                $unit['merek'] ?? '-',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </div>

                    </div>

                    <div class="col-md-6">

                        <small class="text-secondary">

                            Tanggal Pengadaan

                        </small>

                        <div class="fw-semibold mt-1">

                            <?php if (
                                !empty(
                                    $unit['tanggal_pengadaan']
                                )
                            ): ?>

                                <?= date(
                                    'd/m/Y',
                                    strtotime(
                                        $unit['tanggal_pengadaan']
                                    )
                                ) ?>

                            <?php else: ?>

                                Belum diisi

                            <?php endif; ?>

                        </div>

                    </div>

                    <div class="col-md-6">

                        <small class="text-secondary">

                            Kondisi Fisik

                        </small>

                        <div class="mt-2">

                            <span class="badge rounded-pill
                                         bg-<?= $badgeKondisi ?>-subtle
                                         text-<?= $badgeKondisi ?>">

                                <?= htmlspecialchars(
                                    $kondisiUnit,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </span>

                        </div>

                    </div>

                    <div class="col-md-6">

                        <small class="text-secondary">

                            Status Operasional

                        </small>

                        <div class="mt-2">

                            <span class="badge rounded-pill
                                         bg-<?= $badgeStatus ?>-subtle
                                         text-<?= $badgeStatus ?>">

                                <?= htmlspecialchars(
                                    $statusUnit,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </span>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- Catatan unit -->
        <div class="card border-0 shadow-sm
                    rounded-4 mb-4">

            <div class="card-header bg-white
                        border-0 px-4 pt-4">

                <h5 class="fw-bold mb-0">

                    <i class="bi bi-journal-text
                              text-success me-2">
                    </i>

                    Catatan Unit

                </h5>

            </div>

            <div class="card-body p-4">

                <?php if (!empty($unit['catatan'])): ?>

                    <p class="text-secondary mb-0">

                        <?= nl2br(
                            htmlspecialchars(
                                $unit['catatan'],
                                ENT_QUOTES,
                                'UTF-8'
                            )
                        ) ?>

                    </p>

                <?php else: ?>

                    <p class="text-secondary
                              fst-italic mb-0">

                        Belum ada catatan tambahan.

                    </p>

                <?php endif; ?>

            </div>

        </div>


        <!-- Perubahan kondisi dan status -->
        <div class="card border-0 shadow-sm
                    rounded-4 mb-4">

            <div class="card-header bg-white
                        border-0 px-4 pt-4">

                <h5 class="fw-bold mb-0">

                    <i class="bi bi-clipboard-check
                              text-success me-2">
                    </i>

                    Perbarui Kondisi dan Status

                </h5>

            </div>

            <div class="card-body p-4">

                <?php if ($jumlahAlokasiAktif > 0): ?>

                    <div class="alert alert-warning">

                        <i class="bi bi-lock me-2"></i>

                        Unit masih memiliki

                        <strong>
                            <?= $jumlahAlokasiAktif ?>
                            alokasi aktif.
                        </strong>

                        Perubahan kondisi dan status
                        melalui menu ini tidak diperbolehkan.

                    </div>

                <?php endif; ?>


                <form method="POST"
                      action="index.php?page=unit-inventaris-update-kondisi-status">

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

                    <fieldset
                        <?= $jumlahAlokasiAktif > 0
                            ? 'disabled'
                            : '' ?>>

                        <div class="row g-3">

                            <!-- Pilihan kondisi -->
                            <div class="col-md-6">

                                <label for="kondisi_unit"
                                       class="form-label fw-semibold">

                                    Kondisi Unit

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
                                            <?= $kondisiPilihan === $pilihan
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
                                    isset(
                                        $errors['kondisi_unit']
                                    )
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


                            <!-- Pilihan status -->
                            <div class="col-md-6">

                                <label for="status_operasional"
                                       class="form-label fw-semibold">

                                    Status Operasional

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
                                            <?= $statusPilihan === $pilihan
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
                                    isset(
                                        $errors['status_operasional']
                                    )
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


                            <!-- Informasi aturan -->
                            <div class="col-12">

                                <div class="alert alert-light
                                            border mb-0">

                                    <small class="text-secondary">

                                        <i class="bi bi-info-circle
                                                  text-success me-1">
                                        </i>

                                        Unit dengan kondisi
                                        Rusak Berat tidak boleh
                                        berstatus Siap.

                                        Status Siap bukan jaminan
                                        ketersediaan pada tanggal
                                        penyewaan tertentu.

                                    </small>

                                </div>

                            </div>


                            <!-- Tombol simpan -->
                            <div class="col-12
                                        d-flex justify-content-end">

                                <button type="submit"
                                        class="btn btn-success">

                                    <i class="bi bi-save me-2"></i>

                                    Simpan Kondisi dan Status

                                </button>

                            </div>

                        </div>

                    </fieldset>

                </form>

            </div>

        </div>


        <!-- Informasi waktu pencatatan -->
        <div class="card border-0 shadow-sm
                    rounded-4">

            <div class="card-header bg-white
                        border-0 px-4 pt-4">

                <h5 class="fw-bold mb-0">

                    <i class="bi bi-clock-history
                              text-success me-2">
                    </i>

                    Informasi Pencatatan

                </h5>

            </div>

            <div class="card-body p-4">

                <div class="row g-3">

                    <div class="col-md-6">

                        <small class="text-secondary">

                            Dibuat Pada

                        </small>

                        <div class="fw-semibold mt-1">

                            <?= date(
                                'd/m/Y H:i',
                                strtotime(
                                    $unit['dibuat_pada']
                                )
                            ) ?> WIB

                        </div>

                    </div>

                    <div class="col-md-6">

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

            </div>

        </div>

    </div>


    <!-- Informasi pendukung -->
    <div class="col-lg-4">

        <!-- Ringkasan master peralatan -->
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
                         style="height: 220px;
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

                    Master Peralatan

                </small>

                <h5 class="fw-bold mt-1"
                    style="color: #234D35;">

                    <?= htmlspecialchars(
                        $unit['nama_peralatan'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </h5>

                <p class="text-secondary small">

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

                        Status Peralatan

                    </small>

                    <span class="badge
                        <?= $masterAktif
                            ? 'bg-success-subtle text-success'
                            : 'bg-secondary-subtle text-secondary' ?>">

                        <?= $masterAktif
                            ? 'Aktif'
                            : 'Nonaktif' ?>

                    </span>

                </div>

                <div class="d-flex
                            justify-content-between
                            align-items-center">

                    <small class="text-secondary">

                        Status Kategori

                    </small>

                    <span class="badge
                        <?= $kategoriAktif
                            ? 'bg-success-subtle text-success'
                            : 'bg-secondary-subtle text-secondary' ?>">

                        <?= $kategoriAktif
                            ? 'Aktif'
                            : 'Nonaktif' ?>

                    </span>

                </div>

                <hr>

                <small class="text-secondary">

                    Foto dan informasi master
                    peralatan dikelola oleh Admin.

                </small>

            </div>

        </div>


        <!-- Ringkasan alokasi -->
        <div class="card border-0 shadow-sm
                    rounded-4 mb-4">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-3"
                    style="color: #234D35;">

                    <i class="bi bi-calendar-check me-2">
                    </i>

                    Ringkasan Alokasi

                </h5>

                <div class="row g-3">

                    <div class="col-6">

                        <div class="border rounded-3
                                    text-center p-3">

                            <h3 class="fw-bold mb-1">

                                <?= $jumlahAlokasi ?>

                            </h3>

                            <small class="text-secondary">

                                Total Alokasi

                            </small>

                        </div>

                    </div>

                    <div class="col-6">

                        <div class="border rounded-3
                                    text-center p-3">

                            <h3 class="fw-bold
                                       text-success mb-1">

                                <?= $jumlahAlokasiAktif ?>

                            </h3>

                            <small class="text-secondary">

                                Alokasi Aktif

                            </small>

                        </div>

                    </div>

                </div>

                <hr>

                <small class="text-secondary">

                    Alokasi aktif merupakan alokasi
                    dengan status Dipesan atau Diserahkan.

                </small>

            </div>

        </div>


        <!-- Penghapusan unit -->
        <div class="card border border-danger-subtle
                    shadow-sm rounded-4">

            <div class="card-body p-4">

                <h5 class="fw-bold text-danger mb-3">

                    <i class="bi bi-trash me-2"></i>

                    Hapus Unit

                </h5>

                <?php if ($jumlahAlokasi === 0): ?>

                    <p class="small text-secondary">

                        Unit ini belum memiliki riwayat
                        alokasi sehingga dapat dihapus
                        secara permanen.

                        Data yang dihapus tidak dapat
                        dikembalikan melalui aplikasi.

                    </p>

                    <form method="POST"
                          action="index.php?page=unit-inventaris-delete"
                          onsubmit="return confirm('Yakin ingin menghapus unit ini secara permanen?');">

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

                        <button type="submit"
                                class="btn btn-outline-danger
                                       w-100">

                            <i class="bi bi-trash me-2"></i>

                            Hapus Permanen

                        </button>

                    </form>

                <?php else: ?>

                    <div class="alert alert-light
                                border mb-3">

                        <small class="text-secondary">

                            <i class="bi bi-lock me-1"></i>

                            Unit memiliki riwayat alokasi
                            sehingga tidak dapat dihapus.

                            Gunakan status Tidak Aktif
                            apabila unit sudah tidak
                            digunakan dan tidak memiliki
                            alokasi aktif.

                        </small>

                    </div>

                    <button type="button"
                            class="btn btn-outline-secondary
                                   w-100"
                            disabled>

                        <i class="bi bi-lock me-2"></i>

                        Penghapusan Dibatasi

                    </button>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>