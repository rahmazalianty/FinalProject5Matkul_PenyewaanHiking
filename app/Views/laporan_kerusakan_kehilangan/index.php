<?php

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$formatWaktu = static fn($value): string =>
    !empty($value)
        ? date('d/m/Y H:i', strtotime($value))
        : '-';

$warnaStatus = [
    'Menunggu Verifikasi' => 'warning text-dark',
    'Perlu Revisi' => 'info text-dark',
    'Terverifikasi' => 'success',
    'Ditolak' => 'danger'
];

$warnaKondisi = [
    'Baik' => 'success',
    'Rusak Ringan' => 'warning text-dark',
    'Rusak Berat' => 'danger'
];

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="mb-4">

        <h4 class="fw-bold mb-1">

            <?= $isAdmin
                ? 'Verifikasi Laporan'
                : 'Kerusakan dan Kehilangan' ?>

        </h4>

        <p class="text-muted mb-0">

            <?= $isAdmin
                ? 'Periksa laporan kerusakan dan kehilangan peralatan.'
                : 'Catat dan pantau laporan kejadian pada unit inventaris.' ?>

        </p>

    </div>

    <!-- Notifikasi -->
    <?php if (!empty($success)): ?>

        <div class="alert alert-success">

            <i class="bi bi-check-circle me-2"></i>

            <?= $escape($success) ?>

        </div>

    <?php endif; ?>

    <?php if (!empty($error)): ?>

        <div class="alert alert-danger">

            <i class="bi bi-exclamation-circle me-2"></i>

            <?= $escape($error) ?>

        </div>

    <?php endif; ?>

    <!-- Statistik laporan -->
    <?php

    $kartuStatistik = [
        [
            'label' => 'Total Laporan',
            'key' => 'total_laporan',
            'icon' => 'bi-clipboard-data',
            'color' => 'primary'
        ],
        [
            'label' => 'Menunggu Verifikasi',
            'key' => 'total_menunggu',
            'icon' => 'bi-hourglass-split',
            'color' => 'warning'
        ],
        [
            'label' => 'Perlu Revisi',
            'key' => 'total_perlu_revisi',
            'icon' => 'bi-pencil-square',
            'color' => 'info'
        ],
        [
            'label' => 'Terverifikasi',
            'key' => 'total_terverifikasi',
            'icon' => 'bi-check-circle',
            'color' => 'success'
        ],
        [
            'label' => 'Ditolak',
            'key' => 'total_ditolak',
            'icon' => 'bi-x-circle',
            'color' => 'danger'
        ]
    ];

    ?>

    <div class="row row-cols-1 row-cols-md-2
                row-cols-xl-5 g-3 mb-4">

        <?php foreach ($kartuStatistik as $kartu): ?>

            <div class="col">

                <div class="card border-0 shadow-sm h-100">

                    <div class="card-body p-3">

                        <div class="d-flex
                                    justify-content-between
                                    align-items-center gap-2">

                            <div>

                                <small class="text-muted">

                                    <?= $escape($kartu['label']) ?>

                                </small>

                                <h3 class="fw-bold mb-0 mt-2">

                                    <?= (int) (
                                        $statistik[$kartu['key']]
                                        ?? 0
                                    ) ?>

                                </h3>

                            </div>

                            <div class="rounded-circle p-3
                                        bg-<?= $escape(
                                            $kartu['color']
                                        ) ?> bg-opacity-10">

                                <i class="bi <?= $escape(
                                    $kartu['icon']
                                ) ?> text-<?= $escape(
                                    $kartu['color']
                                ) ?> fs-4"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <!-- Kandidat laporan Petugas Gudang -->
    <?php if (!$isAdmin): ?>

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-2">

                    <i class="bi bi-exclamation-triangle
                              text-warning me-2"></i>

                    Unit yang Dapat Dilaporkan

                </h5>

                <p class="text-muted small mb-4">

                    Unit rusak atau hilang yang belum
                    memiliki laporan kejadian sejenis.

                </p>

                <?php if (empty($kandidatLaporan)): ?>

                    <div class="text-center py-4 text-muted">

                        <i class="bi bi-clipboard-check
                                  fs-1 text-success"></i>

                        <p class="mt-3 mb-0">

                            Tidak ada unit yang perlu dilaporkan.

                        </p>

                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table align-middle">

                            <thead class="table-light">

                                <tr>

                                    <th>Kode Penyewaan</th>
                                    <th>Unit</th>
                                    <th>Pelanggan</th>
                                    <th>Kondisi Sebelum</th>
                                    <th>Kondisi Setelah</th>
                                    <th>Jenis Laporan</th>
                                    <th>Aksi</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach (
                                    $kandidatLaporan as $item
                                ): ?>

                                    <tr>

                                        <td>

                                            <?= $escape(
                                                $item['kode_penyewaan']
                                            ) ?>

                                        </td>

                                        <td>

                                            <div class="fw-semibold">

                                                <?= $escape(
                                                    $item['kode_unit']
                                                ) ?>

                                            </div>

                                            <small class="text-muted">

                                                <?= $escape(
                                                    $item['nama_peralatan']
                                                ) ?>

                                            </small>

                                        </td>

                                        <td>

                                            <?= $escape(
                                                $item['nama_pelanggan']
                                            ) ?>

                                        </td>

                                        <td>

                                            <span class="badge bg-<?= $escape(
                                                $warnaKondisi[
                                                    $item['kondisi_sebelum']
                                                    ?? ''
                                                ] ?? 'secondary'
                                            ) ?>">

                                                <?= $escape(
                                                    $item['kondisi_sebelum']
                                                    ?? '-'
                                                ) ?>

                                            </span>

                                        </td>

                                        <td>

                                            <?php if (
                                                $item['status_pengembalian']
                                                === 'Hilang'
                                            ): ?>

                                                <span class="badge bg-danger">
                                                    Hilang
                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-<?= $escape(
                                                    $warnaKondisi[
                                                        $item['kondisi_setelah']
                                                        ?? ''
                                                    ] ?? 'secondary'
                                                ) ?>">

                                                    <?= $escape(
                                                        $item['kondisi_setelah']
                                                        ?? '-'
                                                    ) ?>

                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <?= $escape(
                                                $item['jenis_laporan']
                                            ) ?>

                                        </td>

                                        <td>

                                            <a
                                                href="index.php?page=laporan-kerusakan-create&id=<?= (int) $item['id_detail_pengembalian'] ?>"
                                                class="btn btn-success btn-sm text-nowrap"
                                            >

                                                <i class="bi bi-plus-circle me-1"></i>

                                                Buat Laporan

                                            </a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    <?php endif; ?>

    <!-- Daftar laporan -->
    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-4">

                <i class="bi bi-clipboard-check
                          text-success me-2"></i>

                Daftar Laporan

            </h5>

            <!-- Pencarian dan filter -->
            <form method="GET" class="row g-3 mb-4">

                <input
                    type="hidden"
                    name="page"
                    value="laporan-kerusakan"
                >

                <div class="col-lg-5">

                    <label class="form-label">

                        Pencarian

                    </label>

                    <input
                        type="search"
                        name="keyword"
                        class="form-control"
                        value="<?= $escape($keyword) ?>"
                        placeholder="Cari transaksi, pelanggan, atau unit..."
                        maxlength="150"
                    >

                </div>

                <div class="col-lg-3">

                    <label class="form-label">

                        Jenis Laporan

                    </label>

                    <select
                        name="jenis_laporan"
                        class="form-select"
                    >

                        <option value="">
                            Semua Jenis
                        </option>

                        <?php foreach ($daftarJenis as $jenis): ?>

                            <option
                                value="<?= $escape($jenis) ?>"
                                <?= $jenisLaporan === $jenis
                                    ? 'selected'
                                    : '' ?>
                            >

                                <?= $escape($jenis) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-lg-2">

                    <label class="form-label">

                        Status

                    </label>

                    <select
                        name="status_laporan"
                        class="form-select"
                    >

                        <option value="">
                            Semua Status
                        </option>

                        <?php foreach ($daftarStatus as $status): ?>

                            <option
                                value="<?= $escape($status) ?>"
                                <?= $statusLaporan === $status
                                    ? 'selected'
                                    : '' ?>
                            >

                                <?= $escape($status) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-lg-2 d-flex
                            align-items-end gap-2">

                    <button
                        type="submit"
                        class="btn btn-success"
                    >

                        <i class="bi bi-search me-1"></i>

                        Cari

                    </button>

                    <a
                        href="index.php?page=laporan-kerusakan"
                        class="btn btn-outline-secondary"
                    >

                        Reset

                    </a>

                </div>

            </form>

            <p class="text-muted small mb-3">

                Menampilkan <?= count($daftarLaporan) ?> laporan.

            </p>

            <?php if (empty($daftarLaporan)): ?>

                <div class="text-center py-5 text-muted">

                    <i class="bi bi-clipboard fs-1"></i>

                    <p class="mt-3 mb-0">

                        Belum ada laporan yang ditemukan.

                    </p>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>No.</th>
                                <th>Kode Penyewaan</th>
                                <th>Unit</th>
                                <th>Jenis Laporan</th>

                                <?php if ($isAdmin): ?>

                                    <th>Petugas Pelapor</th>

                                <?php endif; ?>

                                <th>Tanggal Laporan</th>
                                <th>Status</th>
                                <th>Aksi</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $daftarLaporan as $index => $item
                            ): ?>

                                <tr>

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>

                                    <td>

                                        <span class="text-success fw-semibold">

                                            <?= $escape(
                                                $item['kode_penyewaan']
                                            ) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <div class="fw-semibold">

                                            <?= $escape(
                                                $item['kode_unit']
                                            ) ?>

                                        </div>

                                        <small class="text-muted">

                                            <?= $escape(
                                                $item['nama_peralatan']
                                            ) ?>

                                        </small>

                                    </td>

                                    <td>

                                        <span class="badge bg-<?= $item['jenis_laporan']
                                            === 'Kehilangan'
                                            ? 'danger'
                                            : 'warning text-dark' ?>">

                                            <?= $escape(
                                                $item['jenis_laporan']
                                            ) ?>

                                        </span>

                                    </td>

                                    <?php if ($isAdmin): ?>

                                        <td>

                                            <?= $escape(
                                                $item[
                                                    'nama_petugas_pelapor'
                                                ]
                                            ) ?>

                                        </td>

                                    <?php endif; ?>

                                    <td>

                                        <?= $formatWaktu(
                                            $item['tanggal_laporan']
                                        ) ?>

                                    </td>

                                    <td>

                                        <span class="badge bg-<?= $escape(
                                            $warnaStatus[
                                                $item['status_laporan']
                                            ] ?? 'secondary'
                                        ) ?>">

                                            <?= $escape(
                                                $item['status_laporan']
                                            ) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <a
                                            href="index.php?page=laporan-kerusakan-detail&id=<?= (int) $item['id_laporan'] ?>"
                                            class="btn btn-outline-success btn-sm text-nowrap"
                                        >

                                            <i class="bi bi-eye me-1"></i>

                                            Detail

                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php

require __DIR__ . '/../layouts/dashboard_footer.php';