<?php

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$warnaStatus = [
    'Dalam Masa Sewa' => 'success',
    'Jatuh Tempo Hari Ini' => 'warning text-dark',
    'Terlambat' => 'danger',
    'Data Tidak Valid' => 'secondary'
];

// Menghitung statistik berdasarkan hasil pencarian.
$totalPenyewaan = count($daftarPenyewaan);

$totalDalamMasaSewa = 0;

$totalJatuhTempo = 0;

$totalTerlambat = 0;

foreach ($daftarPenyewaan as $item) {

    switch ($item['status_pengembalian']) {

        case 'Dalam Masa Sewa':
            $totalDalamMasaSewa++;
            break;

        case 'Jatuh Tempo Hari Ini':
            $totalJatuhTempo++;
            break;

        case 'Terlambat':
            $totalTerlambat++;
            break;
    }
}

$kartuStatistik = [
    [
        'judul' => 'Penyewaan Aktif',
        'jumlah' => $totalPenyewaan,
        'ikon' => 'bi-calendar-check',
        'warna' => 'primary'
    ],
    [
        'judul' => 'Dalam Masa Sewa',
        'jumlah' => $totalDalamMasaSewa,
        'ikon' => 'bi-clock',
        'warna' => 'success'
    ],
    [
        'judul' => 'Jatuh Tempo Hari Ini',
        'jumlah' => $totalJatuhTempo,
        'ikon' => 'bi-calendar-event',
        'warna' => 'warning'
    ],
    [
        'judul' => 'Terlambat',
        'jumlah' => $totalTerlambat,
        'ikon' => 'bi-exclamation-circle',
        'warna' => 'danger'
    ]
];

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="mb-4">

        <h4 class="fw-bold mb-1">
            Pengembalian Peralatan
        </h4>

        <p class="text-muted mb-0">
            Kelola pengembalian dan pemeriksaan
            kondisi peralatan setelah penyewaan.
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

    <!-- Statistik pengembalian -->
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

                                    <?= $escape(
                                        $kartu['judul']
                                    ) ?>

                                </small>

                                <h3 class="fw-bold mt-2 mb-0">

                                    <?= (int) $kartu['jumlah'] ?>

                                </h3>

                            </div>

                            <div
                                class="rounded-circle p-3
                                    bg-<?= $escape(
                                        $kartu['warna']
                                    ) ?>
                                    bg-opacity-10"
                            >

                                <i class="bi
                                    <?= $escape($kartu['ikon']) ?>
                                    fs-4
                                    text-<?= $escape(
                                        $kartu['warna']
                                    ) ?>">
                                </i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <!-- Daftar penyewaan aktif -->
    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-4">

                <i class="bi bi-box-arrow-in-down
                          text-success me-2"></i>

                Daftar Penyewaan Aktif

            </h5>

            <!-- Form pencarian -->
            <form
                action="index.php"
                method="GET"
                class="row g-3 mb-4"
            >

                <input
                    type="hidden"
                    name="page"
                    value="pengembalian"
                >

                <div class="col-md-8">

                    <label
                        for="keyword"
                        class="form-label"
                    >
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
                            placeholder="Cari kode penyewaan atau nama pelanggan..."
                            maxlength="150"
                            value="<?= $escape($keyword) ?>"
                        >

                    </div>

                </div>

                <div class="col-md-4 d-flex
                            align-items-end gap-2">

                    <button
                        type="submit"
                        class="btn btn-success"
                    >

                        <i class="bi bi-search me-1"></i>

                        Cari

                    </button>

                    <a
                        href="index.php?page=pengembalian"
                        class="btn btn-outline-secondary"
                    >

                        Reset

                    </a>

                </div>

            </form>

            <!-- Informasi jumlah transaksi -->
            <p class="text-muted small">

                Menampilkan
                <?= count($daftarPenyewaan) ?>
                transaksi penyewaan aktif.

            </p>

            <?php if (empty($daftarPenyewaan)): ?>

                <!-- Kondisi data kosong -->
                <div class="text-center py-5">

                    <i class="bi bi-box-arrow-in-down
                              display-4 text-secondary">
                    </i>

                    <h5 class="fw-bold mt-3">
                        Belum Ada Penyewaan Aktif
                    </h5>

                    <p class="text-muted mb-0">

                        Tidak terdapat penyewaan aktif
                        atau transaksi yang sesuai
                        dengan pencarian.

                    </p>

                </div>

            <?php else: ?>

                <!-- Tabel pengembalian -->
                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>No.</th>
                                <th>Kode Penyewaan</th>
                                <th>Pelanggan</th>
                                <th>Periode Sewa</th>
                                <th>Jumlah Unit</th>
                                <th>Keterlambatan</th>
                                <th>Status</th>
                                <th>Aksi</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $daftarPenyewaan as $index => $item
                            ): ?>

                                <?php

                                $status =
                                    $item['status_pengembalian'];

                                $warna =
                                    $warnaStatus[$status]
                                    ?? 'secondary';

                                $jumlahHariTerlambat = (int) (
                                    $item['jumlah_hari_terlambat']
                                );

                                ?>

                                <tr>

                                    <!-- Nomor -->
                                    <td>

                                        <?= $index + 1 ?>

                                    </td>

                                    <!-- Kode penyewaan -->
                                    <td>

                                        <div class="fw-semibold
                                                    text-success">

                                            <?= $escape(
                                                $item['kode_penyewaan']
                                            ) ?>

                                        </div>

                                        <small class="text-muted">

                                            Penyewaan Aktif

                                        </small>

                                    </td>

                                    <!-- Pelanggan -->
                                    <td>

                                        <?= $escape(
                                            $item['nama_pelanggan']
                                        ) ?>

                                    </td>

                                    <!-- Periode penyewaan -->
                                    <td class="text-nowrap">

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

                                    </td>

                                    <!-- Jumlah unit -->
                                    <td>

                                        <div class="fw-semibold">

                                            <?= (int) $item['total_unit'] ?>
                                            unit

                                        </div>

                                        <small class="text-muted">

                                            <?= (int) $item['total_diserahkan'] ?>
                                            belum kembali

                                        </small>

                                    </td>

                                    <!-- Keterlambatan -->
                                    <td>

                                        <?php if (
                                            $jumlahHariTerlambat > 0
                                        ): ?>

                                            <span class="text-danger
                                                         fw-semibold">

                                                <?= $jumlahHariTerlambat ?>
                                                hari

                                            </span>

                                        <?php else: ?>

                                            <span class="text-success">

                                                0 hari

                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <!-- Status pengembalian -->
                                    <td>

                                        <span class="badge bg-<?= $escape(
                                            $warna
                                        ) ?>">

                                            <?= $escape($status) ?>

                                        </span>

                                    </td>

                                    <!-- Tombol aksi -->
                                    <td>

                                        <a
                                            href="index.php?page=pengembalian-detail&id=<?= (int) $item['id_penyewaan'] ?>"
                                            class="btn btn-sm
                                                text-nowrap
                                                <?= $status === 'Data Tidak Valid'
                                                    ? 'btn-outline-secondary'
                                                    : 'btn-success' ?>"
                                        >

                                            <i class="bi
                                                <?= $status === 'Data Tidak Valid'
                                                    ? 'bi-eye'
                                                    : 'bi-box-arrow-in-down' ?>
                                                me-1">
                                            </i>

                                            <?= $status === 'Data Tidak Valid'
                                                ? 'Detail'
                                                : 'Proses' ?>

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

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>