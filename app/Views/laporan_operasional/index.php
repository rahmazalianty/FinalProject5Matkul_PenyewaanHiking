<?php

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$rupiah = static fn($value): string =>
    'Rp' . number_format((float) $value, 2, ',', '.');

$formatTanggal = static fn($value): string =>
    empty($value)
        ? '-'
        : date('d/m/Y', strtotime($value));

$filter = $laporan['filter'];

$ringkasanPenyewaan = $laporan['ringkasan_penyewaan'];
$ringkasanPendapatan = $laporan['ringkasan_pendapatan'];
$ringkasanInventaris = $laporan['ringkasan_inventaris'];

$daftarPenyewaan = $laporan['daftar_penyewaan'];
$daftarKategori = $laporan['daftar_kategori'];
$daftarInventaris = $laporan['daftar_inventaris'];
$daftarPembayaran = $laporan['daftar_pembayaran'];

$daftarStatus = [
    'Menunggu',
    'Dikonfirmasi',
    'Aktif',
    'Dikembalikan',
    'Selesai',
    'Ditolak',
    'Dibatalkan'
];

$daftarJenisPembayaran = [
    'Sewa',
    'Denda'
];

$daftarStatusPembayaran = [
    'Menunggu Verifikasi',
    'Terverifikasi',
    'Ditolak'
];

$warnaStatus = [
    'Menunggu' => 'warning text-dark',
    'Dikonfirmasi' => 'primary',
    'Aktif' => 'success',
    'Dikembalikan' => 'info text-dark',
    'Selesai' => 'success',
    'Ditolak' => 'danger',
    'Dibatalkan' => 'secondary',
    'Menunggu Verifikasi' => 'warning text-dark',
    'Terverifikasi' => 'success'
];

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="mb-4">

        <h4 class="fw-bold mb-1">
            Laporan Usaha & Operasional
        </h4>

        <p class="text-muted mb-0">
            Laporan penyewaan, inventaris,
            pembayaran, dan pendapatan terverifikasi.
        </p>

    </div>

    <!-- Peringatan filter -->
    <?php if (!empty($laporan['peringatan_filter'])): ?>

        <div class="alert alert-warning">

            <i class="bi bi-exclamation-triangle me-2"></i>

            <?= $escape($laporan['peringatan_filter']) ?>

        </div>

    <?php endif; ?>

    <!-- Filter laporan -->
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">

                <i class="bi bi-funnel text-success me-2"></i>

                Filter Laporan

            </h5>

            <form
                method="GET"
                action="index.php"
                class="row g-3 align-items-end"
            >

                <input
                    type="hidden"
                    name="page"
                    value="laporan-operasional"
                >

                <!-- Tanggal mulai -->
                <div class="col-md-4">

                    <label
                        for="tanggal_mulai"
                        class="form-label fw-semibold"
                    >
                        Tanggal Mulai
                    </label>

                    <input
                        type="date"
                        id="tanggal_mulai"
                        name="tanggal_mulai"
                        class="form-control"
                        value="<?= $escape(
                            $filter['tanggal_mulai']
                        ) ?>"
                    >

                </div>

                <!-- Tanggal selesai -->
                <div class="col-md-4">

                    <label
                        for="tanggal_selesai"
                        class="form-label fw-semibold"
                    >
                        Tanggal Selesai
                    </label>

                    <input
                        type="date"
                        id="tanggal_selesai"
                        name="tanggal_selesai"
                        class="form-control"
                        value="<?= $escape(
                            $filter['tanggal_selesai']
                        ) ?>"
                    >

                </div>

                <!-- Status penyewaan -->
                <div class="col-md-4">

                    <label
                        for="status"
                        class="form-label fw-semibold"
                    >
                        Status Penyewaan
                    </label>

                    <select
                        id="status"
                        name="status"
                        class="form-select"
                    >

                        <option value="">
                            Semua Status
                        </option>

                        <?php foreach (
                            $daftarStatus as $itemStatus
                        ): ?>

                            <option
                                value="<?= $escape($itemStatus) ?>"
                                <?= $filter['status'] === $itemStatus
                                    ? 'selected'
                                    : '' ?>
                            >

                                <?= $escape($itemStatus) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Kategori peralatan -->
                <div class="col-md-4">

                    <label
                        for="id_kategori"
                        class="form-label fw-semibold"
                    >
                        Kategori Peralatan
                    </label>

                    <select
                        id="id_kategori"
                        name="id_kategori"
                        class="form-select"
                    >

                        <option value="">
                            Semua Kategori
                        </option>

                        <?php foreach (
                            $daftarKategori as $kategori
                        ): ?>

                            <option
                                value="<?= (int) $kategori['id_kategori'] ?>"
                                <?= (string) $filter['id_kategori']
                                    === (string) $kategori['id_kategori']
                                    ? 'selected'
                                    : '' ?>
                            >

                                <?= $escape(
                                    $kategori['nama_kategori']
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Jenis pembayaran -->
                <div class="col-md-4">

                    <label
                        for="jenis_pembayaran"
                        class="form-label fw-semibold"
                    >
                        Jenis Pembayaran
                    </label>

                    <select
                        id="jenis_pembayaran"
                        name="jenis_pembayaran"
                        class="form-select"
                    >

                        <option value="">
                            Semua Jenis
                        </option>

                        <?php foreach (
                            $daftarJenisPembayaran as $jenis
                        ): ?>

                            <option
                                value="<?= $escape($jenis) ?>"
                                <?= $filter['jenis_pembayaran'] === $jenis
                                    ? 'selected'
                                    : '' ?>
                            >

                                <?= $escape($jenis) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Status pembayaran -->
                <div class="col-md-4">

                    <label
                        for="status_pembayaran"
                        class="form-label fw-semibold"
                    >
                        Status Pembayaran
                    </label>

                    <select
                        id="status_pembayaran"
                        name="status_pembayaran"
                        class="form-select"
                    >

                        <option value="">
                            Semua Status
                        </option>

                        <?php foreach (
                            $daftarStatusPembayaran as $itemStatus
                        ): ?>

                            <option
                                value="<?= $escape($itemStatus) ?>"
                                <?= $filter['status_pembayaran'] === $itemStatus
                                    ? 'selected'
                                    : '' ?>
                            >

                                <?= $escape($itemStatus) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Tombol filter -->
                <div class="col-12 d-flex gap-2">

                    <button
                        type="submit"
                        class="btn btn-success"
                    >

                        <i class="bi bi-funnel me-1"></i>

                        Tampilkan

                    </button>

                    <a
                        href="index.php?page=laporan-operasional"
                        class="btn btn-outline-secondary"
                    >

                        Reset

                    </a>

                </div>

            </form>

            <!-- Keterangan cakupan filter -->
            <div class="alert alert-light border small mt-3 mb-0">

                <i class="bi bi-info-circle me-1"></i>

                Filter periode penyewaan menggunakan tanggal
                pengajuan, pendapatan menggunakan tanggal
                verifikasi, dan detail pembayaran menggunakan
                tanggal transfer.

                Filter status penyewaan, kategori peralatan,
                jenis pembayaran, dan status pembayaran
                berlaku pada tabel detail masing-masing.

                Ringkasan inventaris menunjukkan kondisi
                inventaris saat ini.

            </div>

        </div>

    </div>

    <!-- Ringkasan pendapatan -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Pendapatan Sewa (Terverifikasi)
                    </small>

                    <h4 class="fw-bold text-success mt-1 mb-0">

                        <?= $rupiah(
                            $ringkasanPendapatan[
                                'total_pendapatan_sewa'
                            ]
                        ) ?>

                    </h4>

                    <small class="text-muted">

                        <?= (int) $ringkasanPendapatan[
                            'jumlah_pembayaran_sewa'
                        ] ?>

                        pembayaran

                    </small>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Pendapatan Denda (Terverifikasi)
                    </small>

                    <h4 class="fw-bold text-danger mt-1 mb-0">

                        <?= $rupiah(
                            $ringkasanPendapatan[
                                'total_pendapatan_denda'
                            ]
                        ) ?>

                    </h4>

                    <small class="text-muted">

                        <?= (int) $ringkasanPendapatan[
                            'jumlah_pembayaran_denda'
                        ] ?>

                        pembayaran

                    </small>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Total Pendapatan Terverifikasi
                    </small>

                    <h4 class="fw-bold text-primary mt-1 mb-0">

                        <?= $rupiah(
                            $ringkasanPendapatan['total_pendapatan']
                        ) ?>

                    </h4>

                    <small class="text-muted">
                        Sewa + Denda
                    </small>

                </div>

            </div>

        </div>

    </div>

    <!-- Ringkasan penyewaan dan inventaris -->
    <div class="row g-4 mb-4">

        <!-- Ringkasan penyewaan -->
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

                                <?php

                                $labelPenyewaan = [
                                    'total_transaksi' => 'Total Transaksi',
                                    'total_menunggu' => 'Menunggu',
                                    'total_dikonfirmasi' => 'Dikonfirmasi',
                                    'total_aktif' => 'Aktif',
                                    'total_dikembalikan' => 'Dikembalikan',
                                    'total_selesai' => 'Selesai',
                                    'total_ditolak' => 'Ditolak',
                                    'total_dibatalkan' => 'Dibatalkan'
                                ];

                                ?>

                                <?php foreach (
                                    $labelPenyewaan as $key => $label
                                ): ?>

                                    <tr>

                                        <td>
                                            <?= $escape($label) ?>
                                        </td>

                                        <td class="text-end fw-semibold">

                                            <?= (int) (
                                                $ringkasanPenyewaan[$key] ?? 0
                                            ) ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

        <!-- Ringkasan inventaris -->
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

                                <?php

                                $labelInventaris = [
                                    'total_unit' => 'Total Unit Inventaris',
                                    'unit_siap' => 'Unit Siap',
                                    'unit_disewakan' => 'Unit Sedang Disewakan',
                                    'unit_perawatan' => 'Unit Perawatan',
                                    'unit_hilang' => 'Unit Hilang',
                                    'unit_tidak_aktif' => 'Unit Tidak Aktif',
                                    'kondisi_baik' => 'Kondisi Baik',
                                    'kondisi_rusak_ringan' => 'Kondisi Rusak Ringan',
                                    'kondisi_rusak_berat' => 'Kondisi Rusak Berat'
                                ];

                                ?>

                                <?php foreach (
                                    $labelInventaris as $key => $label
                                ): ?>

                                    <tr>

                                        <td>
                                            <?= $escape($label) ?>
                                        </td>

                                        <td class="text-end fw-semibold">

                                            <?= (int) (
                                                $ringkasanInventaris[$key] ?? 0
                                            ) ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Detail transaksi penyewaan -->
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">

                <i class="bi bi-list-ul text-success me-2"></i>

                Detail Transaksi Penyewaan

            </h5>

            <p class="text-muted small">

                Jumlah transaksi ditampilkan:

                <?= count($daftarPenyewaan) ?>

            </p>

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">

                        <tr>

                            <th>Kode Penyewaan</th>
                            <th>Pelanggan</th>
                            <th>Tgl Pengajuan</th>
                            <th>Periode Sewa</th>
                            <th>Status</th>

                            <th class="text-end">
                                Total Biaya Sewa
                            </th>

                            <th class="text-end">
                                Sewa Terverifikasi
                            </th>

                            <th class="text-end">
                                Denda Terverifikasi
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($daftarPenyewaan)): ?>

                            <tr>

                                <td
                                    colspan="8"
                                    class="text-center text-muted py-4"
                                >

                                    Tidak ada data penyewaan
                                    untuk filter yang dipilih.

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach (
                                $daftarPenyewaan as $item
                            ): ?>

                                <?php

                                $badge = $warnaStatus[
                                    $item['status_penyewaan']
                                ] ?? 'secondary';

                                ?>

                                <tr>

                                    <td class="fw-semibold text-success">

                                        <?= $escape(
                                            $item['kode_penyewaan']
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= $escape(
                                            $item['nama_pelanggan']
                                        ) ?>

                                    </td>

                                    <td class="text-nowrap">

                                        <?= $formatTanggal(
                                            $item['tanggal_pengajuan']
                                        ) ?>

                                    </td>

                                    <td class="text-nowrap">

                                        <?= $formatTanggal(
                                            $item['tanggal_mulai']
                                        ) ?>

                                        -

                                        <?= $formatTanggal(
                                            $item['tanggal_selesai']
                                        ) ?>

                                    </td>

                                    <td>

                                        <span class="badge bg-<?= $escape($badge) ?>">

                                            <?= $escape(
                                                $item['status_penyewaan']
                                            ) ?>

                                        </span>

                                    </td>

                                    <td class="text-end text-nowrap fw-semibold">

                                        <?= $rupiah(
                                            $item['total_biaya_sewa']
                                        ) ?>

                                    </td>

                                    <td class="text-end text-nowrap">

                                        <?= $rupiah(
                                            $item['sewa_terverifikasi']
                                        ) ?>

                                    </td>

                                    <td class="text-end text-nowrap">

                                        <?= $rupiah(
                                            $item['denda_terverifikasi']
                                        ) ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <!-- Detail laporan inventaris -->
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">

                <i class="bi bi-box-seam text-success me-2"></i>

                Detail Inventaris Peralatan

            </h5>

            <p class="text-muted small">

                Jumlah jenis peralatan ditampilkan:

                <?= count($daftarInventaris) ?>

            </p>

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">

                        <tr>

                            <th rowspan="2">Peralatan</th>
                            <th rowspan="2">Kategori</th>

                            <th rowspan="2" class="text-center">
                                Total Unit
                            </th>

                            <th colspan="3" class="text-center">
                                Kondisi Unit
                            </th>

                            <th colspan="4" class="text-center">
                                Status Operasional
                            </th>

                        </tr>

                        <tr>

                            <th class="text-center">Baik</th>
                            <th class="text-center">Rusak Ringan</th>
                            <th class="text-center">Rusak Berat</th>
                            <th class="text-center">Siap</th>
                            <th class="text-center">Perawatan</th>
                            <th class="text-center">Hilang</th>
                            <th class="text-center">Tidak Aktif</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($daftarInventaris)): ?>

                            <tr>

                                <td
                                    colspan="10"
                                    class="text-center text-muted py-4"
                                >

                                    Tidak ada data inventaris
                                    untuk kategori yang dipilih.

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach (
                                $daftarInventaris as $item
                            ): ?>

                                <tr>

                                    <td class="fw-semibold">

                                        <?= $escape(
                                            $item['nama_peralatan']
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= $escape(
                                            $item['nama_kategori']
                                        ) ?>

                                    </td>

                                    <td class="text-center fw-semibold">

                                        <?= (int) $item['total_unit'] ?>

                                    </td>

                                    <td class="text-center text-success">

                                        <?= (int) $item['kondisi_baik'] ?>

                                    </td>

                                    <td class="text-center">

                                        <?= (int) $item['kondisi_rusak_ringan'] ?>

                                    </td>

                                    <td class="text-center text-danger">

                                        <?= (int) $item['kondisi_rusak_berat'] ?>

                                    </td>

                                    <td class="text-center text-success">

                                        <?= (int) $item['unit_siap'] ?>

                                    </td>

                                    <td class="text-center">

                                        <?= (int) $item['unit_perawatan'] ?>

                                    </td>

                                    <td class="text-center text-danger">

                                        <?= (int) $item['unit_hilang'] ?>

                                    </td>

                                    <td class="text-center">

                                        <?= (int) $item['unit_tidak_aktif'] ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <!-- Detail laporan pembayaran -->
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">

                <i class="bi bi-wallet2 text-success me-2"></i>

                Detail Pembayaran

            </h5>

            <p class="text-muted small">

                Jumlah pembayaran ditampilkan:

                <?= count($daftarPembayaran) ?>

                . Hanya pembayaran terverifikasi
                yang dihitung sebagai pendapatan.

            </p>

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">

                        <tr>

                            <th>Kode Penyewaan</th>
                            <th>Pelanggan</th>
                            <th>Jenis Pembayaran</th>
                            <th>Tanggal Transfer</th>
                            <th>Tanggal Unggah</th>
                            <th>Tanggal Verifikasi</th>
                            <th class="text-end">Nominal</th>
                            <th>Status</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($daftarPembayaran)): ?>

                            <tr>

                                <td
                                    colspan="8"
                                    class="text-center text-muted py-4"
                                >

                                    Tidak ada data pembayaran
                                    untuk filter yang dipilih.

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach (
                                $daftarPembayaran as $item
                            ): ?>

                                <?php

                                $badge = $warnaStatus[
                                    $item['status_pembayaran']
                                ] ?? 'secondary';

                                ?>

                                <tr>

                                    <td class="fw-semibold text-success">

                                        <?= $escape(
                                            $item['kode_penyewaan']
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= $escape(
                                            $item['nama_pelanggan']
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= $escape(
                                            $item['jenis_pembayaran']
                                        ) ?>

                                    </td>

                                    <td class="text-nowrap">

                                        <?= $formatTanggal(
                                            $item['tanggal_transfer']
                                        ) ?>

                                    </td>

                                    <td class="text-nowrap">

                                        <?= $formatTanggal(
                                            $item['tanggal_pengunggahan']
                                        ) ?>

                                    </td>

                                    <td class="text-nowrap">

                                        <?= $formatTanggal(
                                            $item['tanggal_verifikasi']
                                        ) ?>

                                    </td>

                                    <td class="text-end text-nowrap fw-semibold">

                                        <?= $rupiah(
                                            $item['jumlah_pembayaran']
                                        ) ?>

                                    </td>

                                    <td>

                                        <span class="badge bg-<?= $escape($badge) ?>">

                                            <?= $escape(
                                                $item['status_pembayaran']
                                            ) ?>

                                        </span>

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

<?php

require __DIR__ . '/../layouts/dashboard_footer.php';

?>