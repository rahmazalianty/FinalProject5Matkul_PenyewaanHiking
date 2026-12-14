<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>

<?php

// Warna badge berdasarkan kondisi fisik.
$warnaKondisi = [
    'Baik' => 'success',
    'Rusak Ringan' => 'warning',
    'Rusak Berat' => 'danger'
];

// Warna badge berdasarkan status operasional.
$warnaStatus = [
    'Siap' => 'success',
    'Perawatan' => 'warning',
    'Hilang' => 'danger',
    'Tidak Aktif' => 'secondary'
];

// Informasi kartu statistik.
$kartuStatistik = [
    [
        'label' => 'Total Unit',
        'jumlah' => $statistik['total_unit'],
        'ikon' => 'bi-boxes',
        'warna' => 'primary'
    ],
    [
        'label' => 'Unit Siap',
        'jumlah' => $statistik['unit_siap'],
        'ikon' => 'bi-check-circle',
        'warna' => 'success'
    ],
    [
        'label' => 'Perawatan',
        'jumlah' => $statistik['unit_perawatan'],
        'ikon' => 'bi-tools',
        'warna' => 'warning'
    ],
    [
        'label' => 'Unit Hilang',
        'jumlah' => $statistik['unit_hilang'],
        'ikon' => 'bi-exclamation-triangle',
        'warna' => 'danger'
    ],
    [
        'label' => 'Tidak Aktif',
        'jumlah' => $statistik['unit_nonaktif'],
        'ikon' => 'bi-slash-circle',
        'warna' => 'secondary'
    ]
];

?>

<!-- Judul halaman -->
<div class="d-flex flex-wrap
            justify-content-between
            align-items-center gap-3 mb-4">

    <div>

        <h2 class="fw-bold mb-1"
            style="color: #234D35;">

            Unit Inventaris

        </h2>

        <p class="text-secondary mb-0">

            Kelola unit fisik, kondisi, dan status
            operasional peralatan hiking.

        </p>

    </div>

    <a href="index.php?page=unit-inventaris-create"
       class="btn btn-success">

        <i class="bi bi-plus-circle me-2"></i>

        Tambah Unit

    </a>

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


<!-- Statistik inventaris -->
<div class="row row-cols-1
            row-cols-sm-2
            row-cols-xl-5
            g-3 mb-4">

    <?php foreach ($kartuStatistik as $kartu): ?>

        <div class="col">

            <div class="card border-0
                        shadow-sm h-100 rounded-4">

                <div class="card-body p-3">

                    <div class="d-flex
                                align-items-center
                                gap-3">

                        <div class="rounded-3 p-3
                                    bg-<?= $kartu['warna'] ?>-subtle
                                    text-<?= $kartu['warna'] ?>">

                            <i class="bi <?= $kartu['ikon'] ?> fs-4">
                            </i>

                        </div>

                        <div>

                            <p class="text-secondary
                                      small mb-1">

                                <?= $kartu['label'] ?>

                            </p>

                            <h3 class="fw-bold mb-0">

                                <?= number_format(
                                    (int) $kartu['jumlah'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>

                            </h3>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    <?php endforeach; ?>

</div>


<!-- Informasi status inventaris -->
<div class="alert alert-light border
            d-flex align-items-start gap-2 mb-4">

    <i class="bi bi-info-circle
              text-success fs-5">
    </i>

    <small class="text-secondary">

        Status <strong>Siap</strong> menunjukkan bahwa
        unit siap secara operasional.

        Ketersediaan untuk tanggal penyewaan tertentu
        tetap bergantung pada status master peralatan,
        kategori, dan jadwal alokasi unit.

    </small>

</div>


<!-- Pencarian dan filter -->
<div class="card border-0 shadow-sm
            rounded-4 mb-4">

    <div class="card-header bg-white
                border-0 pt-4 px-4">

        <h6 class="fw-bold mb-0">

            <i class="bi bi-funnel
                      text-success me-2">
            </i>

            Pencarian dan Filter

        </h6>

    </div>

    <div class="card-body p-4">

        <form method="GET"
              action="index.php">

            <input type="hidden"
                   name="page"
                   value="unit-inventaris">

            <div class="row g-3">

                <!-- Kata kunci -->
                <div class="col-lg-4 col-md-6">

                    <label for="keyword"
                           class="form-label fw-semibold">

                        Kata Kunci

                    </label>

                    <input type="text"
                           class="form-control"
                           id="keyword"
                           name="keyword"
                           maxlength="150"
                           placeholder="Kode unit, peralatan, merek..."
                           value="<?= htmlspecialchars(
                               $keyword,
                               ENT_QUOTES,
                               'UTF-8'
                           ) ?>">

                </div>


                <!-- Filter peralatan -->
                <div class="col-lg-3 col-md-6">

                    <label for="id_peralatan"
                           class="form-label fw-semibold">

                        Peralatan

                    </label>

                    <select class="form-select"
                            id="id_peralatan"
                            name="id_peralatan">

                        <option value="">

                            Semua Peralatan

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

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <!-- Filter kondisi -->
                <div class="col-lg-2 col-md-6">

                    <label for="kondisi_unit"
                           class="form-label fw-semibold">

                        Kondisi

                    </label>

                    <select class="form-select"
                            id="kondisi_unit"
                            name="kondisi_unit">

                        <option value="">

                            Semua Kondisi

                        </option>

                        <?php foreach (
                            $daftarKondisi as $pilihan
                        ): ?>

                            <option
                                value="<?= htmlspecialchars(
                                    $pilihan,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                                <?= $kondisi === $pilihan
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

                </div>


                <!-- Filter status -->
                <div class="col-lg-3 col-md-6">

                    <label for="status_operasional"
                           class="form-label fw-semibold">

                        Status Operasional

                    </label>

                    <select class="form-select"
                            id="status_operasional"
                            name="status_operasional">

                        <option value="">

                            Semua Status

                        </option>

                        <?php foreach (
                            $daftarStatus as $pilihan
                        ): ?>

                            <option
                                value="<?= htmlspecialchars(
                                    $pilihan,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                                <?= $status === $pilihan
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

                </div>


                <!-- Tombol filter -->
                <div class="col-12
                            d-flex flex-wrap gap-2">

                    <button type="submit"
                            class="btn btn-success">

                        <i class="bi bi-search me-1"></i>

                        Cari

                    </button>

                    <a href="index.php?page=unit-inventaris"
                       class="btn btn-outline-secondary">

                        <i class="bi bi-arrow-clockwise me-1">
                        </i>

                        Reset

                    </a>

                </div>

            </div>

        </form>

    </div>

</div>


<!-- Daftar unit inventaris -->
<div class="card border-0
            shadow-sm rounded-4">

    <div class="card-header bg-white
                border-0 px-4 py-3">

        <div class="d-flex flex-wrap
                    justify-content-between
                    align-items-center gap-2">

            <h5 class="fw-bold mb-0">

                <i class="bi bi-box-seam
                          text-success me-2">
                </i>

                Daftar Unit Inventaris

            </h5>

            <span class="text-secondary small">

                <?= count($daftarUnit) ?> unit ditampilkan

            </span>

        </div>

    </div>


    <div class="card-body p-0">

        <div class="table-responsive">

            <table class="table table-hover
                          align-middle mb-0">

                <thead class="table-light">

                    <tr>

                        <th class="ps-4">No.</th>

                        <th>Kode Unit</th>

                        <th>Peralatan</th>

                        <th>Kondisi</th>

                        <th>Status Operasional</th>

                        <th>Tanggal Pengadaan</th>

                        <th>Riwayat Alokasi</th>

                        <th class="text-center pe-4">

                            Aksi

                        </th>

                    </tr>

                </thead>

                <tbody>

                    <?php if (empty($daftarUnit)): ?>

                        <tr>

                            <td colspan="8"
                                class="text-center py-5">

                                <i class="bi bi-inbox
                                          display-5
                                          text-secondary">
                                </i>

                                <h6 class="fw-semibold
                                           mt-3 mb-1">

                                    Unit inventaris tidak ditemukan

                                </h6>

                                <p class="text-secondary mb-0">

                                    Tambahkan unit baru atau
                                    sesuaikan pencarian dan filter.

                                </p>

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach (
                            $daftarUnit as $nomor => $unit
                        ): ?>

                            <?php

                            $idUnit = (int) $unit['id_unit'];

                            $jumlahAlokasi =
                                (int) $unit['jumlah_alokasi'];

                            $kondisiUnit =
                                $unit['kondisi_unit'];

                            $statusUnit =
                                $unit['status_operasional'];

                            $badgeKondisi =
                                $warnaKondisi[$kondisiUnit]
                                ?? 'secondary';

                            $badgeStatus =
                                $warnaStatus[$statusUnit]
                                ?? 'secondary';

                            ?>

                            <tr>

                                <!-- Nomor -->
                                <td class="ps-4">

                                    <?= $nomor + 1 ?>

                                </td>


                                <!-- Kode unit -->
                                <td>

                                    <span class="fw-bold"
                                          style="color: #234D35;">

                                        <?= htmlspecialchars(
                                            $unit['kode_unit'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </span>

                                    <div class="small text-secondary">

                                        ID: <?= $idUnit ?>

                                    </div>

                                </td>


                                <!-- Master peralatan -->
                                <td>

                                    <div class="fw-semibold">

                                        <?= htmlspecialchars(
                                            $unit['nama_peralatan'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </div>

                                    <div class="small text-secondary">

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

                                    </div>

                                    <?php if (
                                        (int) $unit['status_peralatan'] !== 1
                                        || (int) $unit['status_kategori'] !== 1
                                    ): ?>

                                        <span class="small text-danger">

                                            <i class="bi bi-info-circle">
                                            </i>

                                            Master atau kategori nonaktif

                                        </span>

                                    <?php endif; ?>

                                </td>


                                <!-- Kondisi fisik -->
                                <td>

                                    <span class="badge rounded-pill
                                                 bg-<?= $badgeKondisi ?>-subtle
                                                 text-<?= $badgeKondisi ?>">

                                        <?= htmlspecialchars(
                                            $kondisiUnit,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </span>

                                </td>


                                <!-- Status operasional -->
                                <td>

                                    <span class="badge rounded-pill
                                                 bg-<?= $badgeStatus ?>-subtle
                                                 text-<?= $badgeStatus ?>">

                                        <?= htmlspecialchars(
                                            $statusUnit,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </span>

                                </td>


                                <!-- Tanggal pengadaan -->
                                <td class="text-nowrap">

                                    <?php if (
                                        !empty($unit['tanggal_pengadaan'])
                                    ): ?>

                                        <?= htmlspecialchars(
                                            date(
                                                'd/m/Y',
                                                strtotime(
                                                    $unit['tanggal_pengadaan']
                                                )
                                            ),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    <?php else: ?>

                                        <span class="text-secondary">

                                            -

                                        </span>

                                    <?php endif; ?>

                                </td>


                                <!-- Jumlah riwayat alokasi -->
                                <td>

                                    <?= $jumlahAlokasi ?>

                                    <small class="text-secondary">

                                        alokasi

                                    </small>

                                </td>


                                <!-- Tombol aksi -->
                                <td class="pe-4">

                                    <div class="d-flex flex-wrap
                                                justify-content-center
                                                gap-2">

                                        <!-- Detail -->
                                        <a href="index.php?page=unit-inventaris-detail&id=<?= $idUnit ?>"
                                           class="btn btn-sm
                                                  btn-outline-success"
                                           title="Detail unit"
                                           aria-label="Detail unit">

                                            <i class="bi bi-eye"></i>

                                        </a>


                                        <!-- Edit -->
                                        <a href="index.php?page=unit-inventaris-edit&id=<?= $idUnit ?>"
                                           class="btn btn-sm
                                                  btn-outline-primary"
                                           title="Edit unit"
                                           aria-label="Edit unit">

                                            <i class="bi bi-pencil-square">
                                            </i>

                                        </a>


                                        <!-- Hard Delete -->
                                        <?php if (
                                            $jumlahAlokasi === 0
                                        ): ?>

                                            <form method="POST"
                                                  action="index.php?page=unit-inventaris-delete"
                                                  class="m-0"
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
                                                        class="btn btn-sm
                                                               btn-outline-danger"
                                                        title="Hapus unit"
                                                        aria-label="Hapus unit">

                                                    <i class="bi bi-trash">
                                                    </i>

                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <button type="button"
                                                    class="btn btn-sm
                                                           btn-outline-secondary"
                                                    title="Unit memiliki riwayat alokasi"
                                                    aria-label="Unit tidak dapat dihapus"
                                                    disabled>

                                                <i class="bi bi-lock">
                                                </i>

                                            </button>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <div class="card-footer bg-white
                border-0 px-4 py-3">

        <small class="text-secondary">

            <i class="bi bi-shield-check me-1"></i>

            Unit yang memiliki riwayat alokasi tidak
            dapat dihapus secara permanen.

        </small>

    </div>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>