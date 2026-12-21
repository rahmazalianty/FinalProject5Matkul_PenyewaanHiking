<?php

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

// Menentukan warna badge kesiapan.
$warnaStatus = [
    'Siap Diperiksa' => 'success',
    'Alokasi Belum Lengkap' => 'warning text-dark',
    'Menunggu Jadwal' => 'info text-dark',
    'Periode Berakhir' => 'secondary',
    'Data Tidak Valid' => 'danger'
];

// Menghitung statistik berdasarkan hasil pencarian.
$totalPenyewaan = count($daftarPenyewaan);

$totalSiap = 0;
$totalBelumLengkap = 0;
$totalMenunggu = 0;

foreach ($daftarPenyewaan as $item) {

    switch ($item['status_kesiapan']) {

        case 'Siap Diperiksa':
            $totalSiap++;
            break;

        case 'Alokasi Belum Lengkap':
            $totalBelumLengkap++;
            break;

        case 'Menunggu Jadwal':
            $totalMenunggu++;
            break;
    }
}

$kartuStatistik = [
    [
        'judul' => 'Total Penyewaan',
        'jumlah' => $totalPenyewaan,
        'ikon' => 'bi-calendar-check',
        'warna' => 'primary'
    ],
    [
        'judul' => 'Siap Diperiksa',
        'jumlah' => $totalSiap,
        'ikon' => 'bi-clipboard-check',
        'warna' => 'success'
    ],
    [
        'judul' => 'Alokasi Belum Lengkap',
        'jumlah' => $totalBelumLengkap,
        'ikon' => 'bi-box-seam',
        'warna' => 'warning'
    ],
    [
        'judul' => 'Menunggu Jadwal',
        'jumlah' => $totalMenunggu,
        'ikon' => 'bi-clock-history',
        'warna' => 'info'
    ]
];

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="mb-4">

        <h4 class="fw-bold mb-1">
            Penyerahan Peralatan
        </h4>

        <p class="text-muted mb-0">
            Periksa kondisi unit inventaris sebelum
            diserahkan kepada pelanggan.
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

    <!-- Statistik penyerahan -->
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

                            <div class="rounded-circle p-3
                                        bg-<?= $escape(
                                            $kartu['warna']
                                        ) ?>
                                        bg-opacity-10">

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

    <!-- Daftar penyerahan -->
    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-4">

                <i class="bi bi-clipboard-check
                          text-success me-2"></i>

                Daftar Penyewaan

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
                    value="penyerahan"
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
                        href="index.php?page=penyerahan"
                        class="btn btn-outline-secondary"
                    >
                        Reset
                    </a>

                </div>

            </form>

            <!-- Informasi jumlah data -->
            <p class="text-muted small">

                Menampilkan
                <?= count($daftarPenyewaan) ?>
                transaksi penyewaan.

            </p>

            <?php if (empty($daftarPenyewaan)): ?>

                <!-- Kondisi data kosong -->
                <div class="text-center py-5">

                    <i class="bi bi-clipboard
                              display-4 text-secondary">
                    </i>

                    <h5 class="fw-bold mt-3">
                        Belum Ada Penyewaan
                    </h5>

                    <p class="text-muted mb-0">

                        Tidak ada penyewaan yang memenuhi
                        persyaratan awal penyerahan
                        atau sesuai dengan pencarian.

                    </p>

                </div>

            <?php else: ?>

                <!-- Tabel daftar penyewaan -->
                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>No.</th>
                                <th>Kode Penyewaan</th>
                                <th>Pelanggan</th>
                                <th>Periode Sewa</th>
                                <th>Alokasi Unit</th>
                                <th>Status Kesiapan</th>
                                <th>Aksi</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $daftarPenyewaan as $index => $item
                            ): ?>

                                <?php

                                $totalUnit = (int) (
                                    $item['total_unit']
                                );

                                $totalDialokasikan = (int) (
                                    $item['total_dialokasikan']
                                );

                                $status =
                                    $item['status_kesiapan'];

                                $warna = $warnaStatus[$status]
                                    ?? 'secondary';

                                $bolehPenyerahan = (bool) $item['boleh_penyerahan'];

                                $persentase = $totalUnit > 0
                                    ? min(
                                        100,
                                        max(
                                            0,
                                            (int) round(
                                                $totalDialokasikan
                                                / $totalUnit * 100
                                            )
                                        )
                                    )
                                    : 0;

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

                                        <small class="text-success">

                                            <i class="bi bi-check-circle">
                                            </i>

                                            Pembayaran terverifikasi

                                        </small>

                                    </td>

                                    <!-- Nama pelanggan -->
                                    <td>

                                        <?= $escape(
                                            $item['nama_pelanggan']
                                        ) ?>

                                    </td>

                                    <!-- Periode sewa -->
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

                                    <!-- Progres alokasi -->
                                    <td style="min-width: 130px;">

                                        <div class="small mb-2">

                                            <?= $totalDialokasikan ?>
                                            dari
                                            <?= $totalUnit ?>
                                            unit

                                        </div>

                                        <div
                                            class="progress"
                                            style="height: 7px;"
                                        >

                                            <div
                                                class="progress-bar bg-success"
                                                role="progressbar"
                                                style="width: <?= $persentase ?>%;"
                                                aria-label="Progres alokasi unit"
                                                aria-valuenow="<?= $persentase ?>"
                                                aria-valuemin="0"
                                                aria-valuemax="100"
                                            >
                                            </div>

                                        </div>

                                        <?php if (
                                            $item['sisa_unit'] > 0
                                        ): ?>

                                            <small class="text-muted">

                                                Sisa
                                                <?= (int) $item['sisa_unit'] ?>
                                                unit

                                            </small>

                                        <?php endif; ?>

                                    </td>

                                    <!-- Status kesiapan -->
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
                                            href="index.php?page=penyerahan-detail&id=<?= (int) $item['id_penyewaan'] ?>"
                                            class="btn btn-sm text-nowrap
                                                <?= $bolehPenyerahan
                                                    ? 'btn-success'
                                                    : 'btn-outline-secondary' ?>"
                                        >

                                            <i class="bi
                                                <?= $bolehPenyerahan
                                                    ? 'bi-clipboard-check'
                                                    : 'bi-eye' ?>
                                                me-1">
                                            </i>

                                            <?= $bolehPenyerahan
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

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>