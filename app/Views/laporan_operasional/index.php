<?php

$escape = static fn($value): string =>
    htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$rupiah = static fn($value): string =>
    'Rp' . number_format((float) $value, 2, ',', '.');

$filter = $laporan['filter'];
$ringkasanPenyewaan = $laporan['ringkasan_penyewaan'];
$ringkasanPendapatan = $laporan['ringkasan_pendapatan'];
$ringkasanInventaris = $laporan['ringkasan_inventaris'];
$daftarPenyewaan = $laporan['daftar_penyewaan'];

$daftarStatus = [
    'Menunggu',
    'Dikonfirmasi',
    'Aktif',
    'Dikembalikan',
    'Selesai',
    'Ditolak',
    'Dibatalkan'
];

$warnaStatus = [
    'Menunggu' => 'warning text-dark',
    'Dikonfirmasi' => 'primary',
    'Aktif' => 'success',
    'Dikembalikan' => 'info text-dark',
    'Selesai' => 'success',
    'Ditolak' => 'danger',
    'Dibatalkan' => 'secondary'
];

require __DIR__ . '/../layouts/dashboard_header.php';
?>

<div class="container-fluid px-0">

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Laporan Usaha & Operasional</h4>
        <p class="text-muted mb-0">
            Ringkasan penyewaan, inventaris, dan pendapatan terverifikasi (sewa dan denda dipisahkan).
        </p>
    </div>

    <?php if (!empty($laporan['peringatan_filter'])): ?>
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <?= $escape($laporan['peringatan_filter']) ?>
        </div>
    <?php endif; ?>

    <!-- Filter -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <form method="GET" action="index.php" class="row g-3 align-items-end">
                <input type="hidden" name="page" value="laporan-operasional">

                <div class="col-md-3">
                    <label for="tanggal_mulai" class="form-label fw-semibold">Tanggal Mulai</label>
                    <input
                        type="date"
                        id="tanggal_mulai"
                        name="tanggal_mulai"
                        class="form-control"
                        value="<?= $escape($filter['tanggal_mulai']) ?>"
                    >
                </div>

                <div class="col-md-3">
                    <label for="tanggal_selesai" class="form-label fw-semibold">Tanggal Selesai</label>
                    <input
                        type="date"
                        id="tanggal_selesai"
                        name="tanggal_selesai"
                        class="form-control"
                        value="<?= $escape($filter['tanggal_selesai']) ?>"
                    >
                </div>

                <div class="col-md-3">
                    <label for="status" class="form-label fw-semibold">Status Penyewaan</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <?php foreach ($daftarStatus as $itemStatus): ?>
                            <option
                                value="<?= $escape($itemStatus) ?>"
                                <?= $filter['status'] === $itemStatus ? 'selected' : '' ?>
                            >
                                <?= $escape($itemStatus) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-success flex-grow-1">
                        <i class="bi bi-funnel me-1"></i> Tampilkan
                    </button>
                    <a href="index.php?page=laporan-operasional" class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Ringkasan Pendapatan Terverifikasi -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Pendapatan Sewa (Terverifikasi)</small>
                    <h4 class="fw-bold text-success mt-1 mb-0">
                        <?= $rupiah($ringkasanPendapatan['total_pendapatan_sewa']) ?>
                    </h4>
                    <small class="text-muted">
                        <?= (int) $ringkasanPendapatan['jumlah_pembayaran_sewa'] ?> transaksi
                    </small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Pendapatan Denda (Terverifikasi)</small>
                    <h4 class="fw-bold text-danger mt-1 mb-0">
                        <?= $rupiah($ringkasanPendapatan['total_pendapatan_denda']) ?>
                    </h4>
                    <small class="text-muted">
                        <?= (int) $ringkasanPendapatan['jumlah_pembayaran_denda'] ?> transaksi
                    </small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Total Pendapatan Bersih (Terverifikasi)</small>
                    <h4 class="fw-bold text-primary mt-1 mb-0">
                        <?= $rupiah($ringkasanPendapatan['total_pendapatan']) ?>
                    </h4>
                    <small class="text-muted">
                        Sewa + Denda
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- Ringkasan Penyewaan & Inventaris -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">
                        <i class="bi bi-calendar-check text-success me-2"></i>
                        Ringkasan Penyewaan
                    </h5>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <tbody>
                                <tr><td>Total Transaksi</td><td class="text-end fw-semibold"><?= (int) $ringkasanPenyewaan['total_transaksi'] ?></td></tr>
                                <tr><td>Menunggu</td><td class="text-end"><?= (int) $ringkasanPenyewaan['total_menunggu'] ?></td></tr>
                                <tr><td>Dikonfirmasi</td><td class="text-end"><?= (int) $ringkasanPenyewaan['total_dikonfirmasi'] ?></td></tr>
                                <tr><td>Aktif</td><td class="text-end"><?= (int) $ringkasanPenyewaan['total_aktif'] ?></td></tr>
                                <tr><td>Dikembalikan</td><td class="text-end"><?= (int) $ringkasanPenyewaan['total_dikembalikan'] ?></td></tr>
                                <tr><td>Selesai</td><td class="text-end fw-semibold text-success"><?= (int) $ringkasanPenyewaan['total_selesai'] ?></td></tr>
                                <tr><td>Ditolak</td><td class="text-end"><?= (int) $ringkasanPenyewaan['total_ditolak'] ?></td></tr>
                                <tr><td>Dibatalkan</td><td class="text-end"><?= (int) $ringkasanPenyewaan['total_dibatalkan'] ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">
                        <i class="bi bi-box-seam text-success me-2"></i>
                        Ringkasan Inventaris Saat Ini
                    </h5>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <tbody>
                                <tr><td>Total Unit Inventaris</td><td class="text-end fw-semibold"><?= (int) $ringkasanInventaris['total_unit'] ?></td></tr>
                                <tr><td>Unit Siap</td><td class="text-end text-success"><?= (int) $ringkasanInventaris['unit_siap'] ?></td></tr>
                                <tr><td>Unit Sedang Disewakan</td><td class="text-end"><?= (int) $ringkasanInventaris['unit_disewakan'] ?></td></tr>
                                <tr><td>Unit Perawatan</td><td class="text-end"><?= (int) $ringkasanInventaris['unit_perawatan'] ?></td></tr>
                                <tr><td>Unit Hilang</td><td class="text-end text-danger"><?= (int) $ringkasanInventaris['unit_hilang'] ?></td></tr>
                                <tr><td>Kondisi Baik</td><td class="text-end"><?= (int) $ringkasanInventaris['kondisi_baik'] ?></td></tr>
                                <tr><td>Kondisi Rusak Ringan</td><td class="text-end"><?= (int) $ringkasanInventaris['kondisi_rusak_ringan'] ?></td></tr>
                                <tr><td>Kondisi Rusak Berat</td><td class="text-end"><?= (int) $ringkasanInventaris['kondisi_rusak_berat'] ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Daftar Transaksi -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">
                <i class="bi bi-list-ul text-success me-2"></i>
                Detail Transaksi Penyewaan
            </h5>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Pelanggan</th>
                            <th>Tgl Pengajuan</th>
                            <th>Periode Sewa</th>
                            <th>Status</th>
                            <th class="text-end">Sewa Terverifikasi</th>
                            <th class="text-end">Denda Terverifikasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftarPenyewaan)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Tidak ada data penyewaan untuk filter yang dipilih.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftarPenyewaan as $item): ?>
                                <?php $badge = $warnaStatus[$item['status_penyewaan']] ?? 'secondary'; ?>
                                <tr>
                                    <td class="fw-semibold text-success">
                                        <?= $escape($item['kode_penyewaan']) ?>
                                    </td>
                                    <td><?= $escape($item['nama_pelanggan']) ?></td>
                                    <td class="text-nowrap">
                                        <?= date('d/m/Y', strtotime($item['tanggal_pengajuan'])) ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <?= date('d/m/Y', strtotime($item['tanggal_mulai'])) ?>
                                        -
                                        <?= date('d/m/Y', strtotime($item['tanggal_selesai'])) ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $escape($badge) ?>">
                                            <?= $escape($item['status_penyewaan']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <?= $rupiah($item['sewa_terverifikasi']) ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <?= $rupiah($item['denda_terverifikasi']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>