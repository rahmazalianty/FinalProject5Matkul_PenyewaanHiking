<?php

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$warnaStatus = [
    'Menunggu Verifikasi' => 'warning text-dark',
    'Terverifikasi' => 'success',
    'Ditolak' => 'danger'
];

$kartuStatistik = [
    [
        'judul' => 'Total Pembayaran',
        'jumlah' => $statistik['total_pembayaran'],
        'ikon' => 'bi-credit-card',
        'warna' => 'primary'
    ],
    [
        'judul' => 'Menunggu Verifikasi',
        'jumlah' => $statistik['total_menunggu'],
        'ikon' => 'bi-hourglass-split',
        'warna' => 'warning'
    ],
    [
        'judul' => 'Terverifikasi',
        'jumlah' => $statistik['total_terverifikasi'],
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
            Verifikasi Pembayaran
        </h4>

        <p class="text-muted mb-0">
            Periksa dan verifikasi bukti pembayaran
            penyewaan pelanggan.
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

    <!-- Statistik pembayaran -->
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
                                       bg-<?= $escape($kartu['warna']) ?>
                                       bg-opacity-10"
                            >

                                <i class="bi
                                          <?= $escape($kartu['ikon']) ?>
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

    <!-- Daftar pembayaran -->
    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-4">

                <i class="bi bi-credit-card text-success me-2"></i>

                Daftar Pembayaran Pelanggan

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
                    value="verifikasi-pembayaran"
                >

                <!-- Pencarian -->
                <div class="col-md-6">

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
                            placeholder="Cari kode, pelanggan, atau pengirim..."
                            maxlength="150"
                            value="<?= $escape($keyword) ?>"
                        >

                    </div>

                </div>

                <!-- Filter status -->
                <div class="col-md-3">

                    <label
                        for="status"
                        class="form-label"
                    >
                        Status Pembayaran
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

                <!-- Tombol filter -->
                <div class="col-md-3 d-flex
                            align-items-end gap-2">

                    <button
                        type="submit"
                        class="btn btn-success"
                    >

                        <i class="bi bi-funnel me-1"></i>

                        Filter

                    </button>

                    <a
                        href="index.php?page=verifikasi-pembayaran"
                        class="btn btn-outline-secondary"
                    >
                        Reset
                    </a>

                </div>

            </form>

            <!-- Jumlah data -->
            <p class="text-muted small">

                Menampilkan
                <?= count($daftarPembayaran) ?>
                data pembayaran.

            </p>

            <!-- Kondisi data kosong -->
            <?php if (empty($daftarPembayaran)): ?>

                <div class="text-center py-5">

                    <i class="bi bi-credit-card
                              display-4 text-secondary">
                    </i>

                    <h5 class="fw-bold mt-3">
                        Tidak Ada Pembayaran
                    </h5>

                    <p class="text-muted mb-0">

                        Belum ada pembayaran pelanggan
                        atau tidak ada data yang sesuai
                        dengan pencarian.

                    </p>

                </div>

            <?php else: ?>

                <!-- Tabel pembayaran -->
                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th>No.</th>
                                <th>Kode Penyewaan</th>
                                <th>Pelanggan</th>
                                <th>Pengirim</th>
                                <th>Nominal</th>
                                <th>Tanggal Transfer</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $daftarPembayaran as $index => $item
                            ): ?>

                                <?php

                                $statusItem =
                                    $item['status_pembayaran'];

                                $warna =
                                    $warnaStatus[$statusItem]
                                    ?? 'secondary';

                                ?>

                                <tr>

                                    <!-- Nomor -->
                                    <td>

                                        <?= $index + 1 ?>

                                    </td>

                                    <!-- Kode penyewaan -->
                                    <td>

                                        <span class="fw-semibold
                                                     text-success">

                                            <?= $escape(
                                                $item['kode_penyewaan']
                                            ) ?>

                                        </span>

                                        <span class="badge mt-1 bg-<?=
                                            $item['jenis_pembayaran']
                                                === 'Denda'
                                                ? 'warning text-dark'
                                                : 'primary' ?>">

                                            <?= $escape(
                                                $item['jenis_pembayaran']
                                            ) ?>

                                        </span>

                                    </td>

                                    <!-- Nama pelanggan -->
                                    <td>

                                        <?= $escape(
                                            $item['nama_pelanggan']
                                        ) ?>

                                    </td>

                                    <!-- Informasi pengirim -->
                                    <td>

                                        <div class="fw-semibold">

                                            <?= $escape(
                                                $item['nama_pengirim']
                                            ) ?>

                                        </div>

                                        <small class="text-muted">

                                            <?= $escape(
                                                $item['bank_pengirim']
                                                ?: '-'
                                            ) ?>

                                        </small>

                                    </td>

                                    <!-- Jumlah pembayaran -->
                                    <td class="fw-semibold text-nowrap">

                                        Rp<?= number_format(
                                            (float) $item['jumlah_pembayaran'],
                                            2,
                                            ',',
                                            '.'
                                        ) ?>

                                    </td>

                                    <!-- Tanggal transfer -->
                                    <td class="text-nowrap">

                                        <?= date(
                                            'd/m/Y',
                                            strtotime(
                                                $item['tanggal_transfer']
                                            )
                                        ) ?>

                                        <div class="small text-muted">

                                            <?= date(
                                                'H:i',
                                                strtotime(
                                                    $item['tanggal_transfer']
                                                )
                                            ) ?>

                                        </div>

                                    </td>

                                    <!-- Status pembayaran -->
                                    <td>

                                        <span
                                            class="badge bg-<?= $escape($warna) ?>"
                                        >

                                            <?= $escape($statusItem) ?>

                                        </span>

                                    </td>

                                    <!-- Tombol aksi -->
                                    <td>

                                        <a
                                            href="index.php?page=verifikasi-pembayaran-detail&id=<?= (int) $item['id_pembayaran'] ?>"
                                            class="btn btn-sm text-nowrap
                                                <?= $statusItem ===
                                                    'Menunggu Verifikasi'
                                                    ? 'btn-success'
                                                    : 'btn-outline-secondary' ?>"
                                        >

                                            <i class="bi bi-eye me-1"></i>

                                            <?= $statusItem ===
                                                'Menunggu Verifikasi'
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