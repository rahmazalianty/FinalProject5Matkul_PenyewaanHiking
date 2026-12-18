<?php

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$warnaStatus = [
    'Menunggu' => 'warning text-dark',
    'Dikonfirmasi' => 'primary',
    'Aktif' => 'success',
    'Dikembalikan' => 'info text-dark',
    'Selesai' => 'success',
    'Ditolak' => 'danger',
    'Dibatalkan' => 'secondary'
];

$kartuStatistik = [
    [
        'judul' => 'Total Pengajuan',
        'jumlah' => $statistik['total_pengajuan'],
        'ikon' => 'bi-clipboard-data',
        'warna' => 'primary'
    ],
    [
        'judul' => 'Menunggu Konfirmasi',
        'jumlah' => $statistik['total_menunggu'],
        'ikon' => 'bi-clock-history',
        'warna' => 'warning'
    ],
    [
        'judul' => 'Dikonfirmasi',
        'jumlah' => $statistik['total_dikonfirmasi'],
        'ikon' => 'bi-check-circle',
        'warna' => 'success'
    ],
    [
        'judul' => 'Ditolak',
        'jumlah' => $statistik['total_ditolak'],
        'ikon' => 'bi-x-circle',
        'warna' => 'danger'
    ]
];

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="mb-4">

        <h4 class="fw-bold mb-1">
            Pengajuan Penyewaan
        </h4>

        <p class="text-muted mb-0">
            Kelola dan periksa pengajuan penyewaan pelanggan.
        </p>

    </div>

    <!-- Pesan keberhasilan -->
    <?php if (!empty($success)): ?>

        <div class="alert alert-success">

            <i class="bi bi-check-circle me-2"></i>

            <?= $escape($success) ?>

        </div>

    <?php endif; ?>

    <!-- Pesan kesalahan -->
    <?php if (!empty($error)): ?>

        <div class="alert alert-danger">

            <i class="bi bi-exclamation-circle me-2"></i>

            <?= $escape($error) ?>

        </div>

    <?php endif; ?>

    <!-- Statistik pengajuan -->
    <div class="row g-3 mb-4">

        <?php foreach ($kartuStatistik as $kartu): ?>

            <div class="col-sm-6 col-xl-3">

                <div class="card border-0 shadow-sm h-100">

                    <div class="card-body p-3">

                        <div class="d-flex
                                    justify-content-between
                                    align-items-center">

                            <div>

                                <small class="text-muted">

                                    <?= $escape($kartu['judul']) ?>

                                </small>

                                <h3 class="fw-bold mt-2 mb-0">

                                    <?= (int) $kartu['jumlah'] ?>

                                </h3>

                            </div>

                            <div
                                class="rounded-circle p-3
                                       bg-<?= $escape($kartu['warna']) ?>
                                       bg-opacity-10"
                            >

                                <i class="bi <?= $escape($kartu['ikon']) ?>
                                          fs-4
                                          text-<?= $escape($kartu['warna']) ?>">
                                </i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <!-- Daftar pengajuan -->
    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-4">

                Daftar Pengajuan Penyewaan

            </h5>

            <!-- Form pencarian dan filter -->
            <form
                action="index.php"
                method="GET"
                class="row g-3 mb-4"
            >

                <input
                    type="hidden"
                    name="page"
                    value="konfirmasi-penyewaan"
                >

                <div class="col-md-6">

                    <label class="form-label" for="keyword">
                        Pencarian
                    </label>

                    <div class="input-group">

                        <span class="input-group-text bg-white">

                            <i class="bi bi-search"></i>

                        </span>

                        <input
                            type="text"
                            name="keyword"
                            id="keyword"
                            class="form-control"
                            placeholder="Cari kode atau nama pelanggan..."
                            maxlength="150"
                            value="<?= $escape($keyword) ?>"
                        >

                    </div>

                </div>

                <div class="col-md-3">

                    <label class="form-label" for="status">
                        Status Penyewaan
                    </label>

                    <select
                        name="status"
                        id="status"
                        class="form-select"
                    >

                        <option value="">
                            Semua Status
                        </option>

                        <?php foreach (
                            $daftarStatus as $pilihan
                        ): ?>

                            <option
                                value="<?= $escape($pilihan) ?>"
                                <?= $status === $pilihan
                                    ? 'selected'
                                    : '' ?>
                            >

                                <?= $escape($pilihan) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-md-3 d-flex align-items-end gap-2">

                    <button
                        type="submit"
                        class="btn btn-success"
                    >

                        <i class="bi bi-funnel me-1"></i>
                        Filter

                    </button>

                    <a
                        href="index.php?page=konfirmasi-penyewaan"
                        class="btn btn-outline-secondary"
                    >
                        Reset
                    </a>

                </div>

            </form>

            <!-- Informasi jumlah hasil -->
            <p class="text-muted small">

                Menampilkan
                <?= count($daftarPengajuan) ?>
                pengajuan penyewaan.

            </p>

            <?php if (empty($daftarPengajuan)): ?>

                <div class="text-center py-5">

                    <i class="bi bi-clipboard-x
                              display-4 text-secondary"></i>

                    <h5 class="fw-bold mt-3">
                        Tidak Ada Pengajuan
                    </h5>

                    <p class="text-muted mb-0">

                        Belum ada pengajuan penyewaan
                        atau tidak ada data yang sesuai
                        dengan pencarian.

                    </p>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>Kode Penyewaan</th>
                                <th>Pelanggan</th>
                                <th>Tanggal Pengajuan</th>
                                <th>Periode Sewa</th>
                                <th>Peralatan</th>
                                <th>Total Biaya</th>
                                <th>Status</th>
                                <th>Aksi</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $daftarPengajuan as $item
                            ): ?>

                                <?php

                                $statusItem = $item['status_penyewaan'];

                                $warna = $warnaStatus[$statusItem]
                                    ?? 'secondary';

                                ?>

                                <tr>

                                    <!-- Kode penyewaan -->
                                    <td>

                                        <span class="fw-semibold text-success">

                                            <?= $escape(
                                                $item['kode_penyewaan']
                                            ) ?>

                                        </span>

                                    </td>

                                    <!-- Pelanggan -->
                                    <td>

                                        <div class="fw-semibold">

                                            <?= $escape(
                                                $item['nama_pelanggan']
                                            ) ?>

                                        </div>

                                        <small class="text-muted">

                                            <?= $escape(
                                                $item['telepon_pelanggan']
                                            ) ?>

                                        </small>

                                    </td>

                                    <!-- Tanggal pengajuan -->
                                    <td>

                                        <?= date(
                                            'd/m/Y',
                                            strtotime(
                                                $item['tanggal_pengajuan']
                                            )
                                        ) ?>

                                    </td>

                                    <!-- Periode sewa -->
                                    <td>

                                        <div class="text-nowrap">

                                            <?= date(
                                                'd/m/Y',
                                                strtotime(
                                                    $item['tanggal_mulai']
                                                )
                                            ) ?>

                                            -

                                            <?= date(
                                                'd/m/Y',
                                                strtotime(
                                                    $item['tanggal_selesai']
                                                )
                                            ) ?>

                                        </div>

                                        <small class="text-muted">

                                            <?= (int) $item['durasi_hari'] ?>
                                            hari

                                        </small>

                                    </td>

                                    <!-- Jumlah peralatan -->
                                    <td>

                                        <div>

                                            <?= (int) $item['total_jenis_peralatan'] ?>
                                            jenis

                                        </div>

                                        <small class="text-muted">

                                            <?= (int) $item['total_unit'] ?>
                                            unit

                                        </small>

                                    </td>

                                    <!-- Total biaya -->
                                    <td class="fw-semibold text-nowrap">

                                        Rp<?= number_format(
                                            (float) $item['total_biaya_sewa'],
                                            2,
                                            ',',
                                            '.'
                                        ) ?>

                                    </td>

                                    <!-- Status -->
                                    <td>

                                        <span class="badge bg-<?= $escape($warna) ?>">

                                            <?= $escape($statusItem) ?>

                                        </span>

                                    </td>

                                    <!-- Aksi -->
                                    <td>

                                        <a
                                            href="index.php?page=konfirmasi-penyewaan-detail&id=<?= (int) $item['id_penyewaan'] ?>"
                                            class="btn btn-sm text-nowrap
                                                <?= $statusItem === 'Menunggu'
                                                    ? 'btn-success'
                                                    : 'btn-outline-secondary' ?>"
                                        >

                                            <i class="bi bi-eye me-1"></i>

                                            <?= $statusItem === 'Menunggu'
                                                ? 'Periksa'
                                                : 'Detail' ?>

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

?>