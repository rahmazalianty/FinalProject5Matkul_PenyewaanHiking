<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>


<!-- Sambutan Pelanggan -->
<div class="rentara-dashboard-welcome mb-4">

    <div class="row align-items-center">

        <div class="col-md-9">

            <p class="rentara-welcome-label">

                EXPLORE MORE, WORRY LESS

            </p>

            <h3 class="rentara-welcome-title">

                Selamat datang,
                <?= htmlspecialchars(
                    $user['nama_lengkap'],
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>!

            </h3>

            <p class="rentara-welcome-description">

                Siap untuk petualangan berikutnya?
                Temukan peralatan hiking yang kamu
                butuhkan dan kelola penyewaanmu
                dengan mudah.

            </p>

            <a href="index.php#katalog"
               class="rentara-welcome-button">

                <i class="bi bi-backpack"></i>

                Lihat Katalog

                <i class="bi bi-arrow-right"></i>

            </a>

        </div>

        <div class="col-md-3 text-center
                    d-none d-md-block">

            <div class="rentara-welcome-icon">

                <i class="bi bi-compass"></i>

            </div>

        </div>

    </div>

</div>

<!-- Judul Statistik -->
<div class="mb-3">

    <h4 class="content-title">

        Ringkasan Penyewaan Saya

    </h4>

    <p class="content-subtitle mb-0">

        Informasi aktivitas penyewaan
        berdasarkan akun kamu.

    </p>

</div>

<?php

// Daftar kartu statistik Pelanggan
$statCards = [

    [
        'label' => 'Total Penyewaan',
        'icon' => 'bi-calendar-event',
        'value' => $stats['total_penyewaan']
    ],

    [
        'label' => 'Menunggu Konfirmasi',
        'icon' => 'bi-hourglass-split',
        'value' => $stats['menunggu_konfirmasi']
    ],

    [
        'label' => 'Penyewaan Aktif',
        'icon' => 'bi-backpack',
        'value' => $stats['penyewaan_aktif']
    ],

    [
        'label' => 'Penyewaan Selesai',
        'icon' => 'bi-check-circle-fill',
        'value' => $stats['penyewaan_selesai']
    ]

];

?>

<!-- Kartu Statistik -->
<div class="row g-3 mb-4">

    <?php foreach ($statCards as $card): ?>

        <div class="col-12 col-sm-6 col-xl-3">

            <div class="stat-card">

                <div class="stat-icon mb-3">

                    <i class="bi <?= htmlspecialchars(
                        $card['icon'],
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"></i>

                </div>

                <p class="stat-label">

                    <?= htmlspecialchars(
                        $card['label'],
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>

                </p>

                <h3 class="stat-value">

                    <?= number_format(
                        (int) $card['value'],
                        0,
                        ',',
                        '.'
                    ); ?>

                </h3>

            </div>

        </div>

    <?php endforeach; ?>

</div>

<!-- Panel Riwayat Penyewaan -->
<div class="dashboard-panel mb-4">

    <div class="mb-3">

        <h5 class="dashboard-panel-title mb-1">

            <i class="bi bi-clock-history me-2"></i>

            Riwayat Penyewaan Terbaru

        </h5>

        <p class="content-subtitle mb-0">

            Lima transaksi penyewaan terbaru milik kamu.

        </p>

    </div>

    <?php if (empty($penyewaanTerbaru)): ?>

        <!-- Tampilan jika belum ada transaksi -->
        <div class="text-center py-5">

            <i class="bi bi-inbox text-secondary"
               style="font-size: 48px;">
            </i>

            <h6 class="mt-3 text-secondary">

                Kamu belum memiliki transaksi penyewaan.

            </h6>

            <p class="small text-secondary">

                Jelajahi katalog dan temukan
                peralatan untuk petualanganmu.

            </p>

            <a href="index.php#katalog"
               class="btn btn-outline-success">

                <i class="bi bi-backpack me-2"></i>

                Jelajahi Peralatan

            </a>

        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="table table-hover
                          align-middle mb-0">

                <thead class="table-light">

                    <tr>

                        <th>No.</th>
                        <th>Kode Penyewaan</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Tanggal Mulai</th>
                        <th>Tanggal Selesai</th>
                        <th>Status</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach (
                        $penyewaanTerbaru as $index => $item
                    ): ?>

                        <?php

                        $statusColors = [
                            'Menunggu' => 'warning',
                            'Dikonfirmasi' => 'info',
                            'Aktif' => 'primary',
                            'Dikembalikan' => 'secondary',
                            'Selesai' => 'success',
                            'Ditolak' => 'danger',
                            'Dibatalkan' => 'dark'
                        ];

                        $status =
                            $item['status_penyewaan'];

                        $badgeColor =
                            $statusColors[$status]
                            ?? 'secondary';

                        ?>

                        <tr>

                            <td><?= $index + 1; ?></td>

                            <td class="fw-semibold">

                                <?= htmlspecialchars(
                                    $item['kode_penyewaan'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>

                            </td>

                            <td>

                                <?= date(
                                    'd/m/Y H:i',
                                    strtotime(
                                        $item['tanggal_pengajuan']
                                    )
                                ); ?>

                            </td>

                            <td>

                                <?= date(
                                    'd/m/Y',
                                    strtotime(
                                        $item['tanggal_mulai']
                                    )
                                ); ?>

                            </td>

                            <td>

                                <?= date(
                                    'd/m/Y',
                                    strtotime(
                                        $item['tanggal_selesai']
                                    )
                                ); ?>

                            </td>

                            <td>

                                <span class="badge
                                    text-bg-<?= $badgeColor; ?>">

                                    <?= htmlspecialchars(
                                        $status,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>

                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

<!-- Panduan Penyewaan -->
<div class="dashboard-panel">

    <h5 class="dashboard-panel-title mb-1">

        <i class="bi bi-info-circle me-2"></i>

        Panduan Penyewaan

    </h5>

    <p class="content-subtitle mb-4">

        Langkah mudah menyewa peralatan hiking.

    </p>

    <?php

    $panduan = [

        [
            'icon' => 'bi-backpack',
            'judul' => 'Pilih Peralatan',
            'deskripsi' => 'Jelajahi katalog dan pilih peralatan yang dibutuhkan.'
        ],

        [
            'icon' => 'bi-calendar-check',
            'judul' => 'Ajukan Penyewaan',
            'deskripsi' => 'Tentukan tanggal dan jumlah peralatan, lalu ajukan penyewaan.'
        ],

        [
            'icon' => 'bi-credit-card',
            'judul' => 'Lakukan Pembayaran',
            'deskripsi' => 'Setelah pengajuan dikonfirmasi, lakukan transfer dan unggah bukti pembayaran.'
        ],

        [
            'icon' => 'bi-box-seam',
            'judul' => 'Ambil dan Kembalikan',
            'deskripsi' => 'Setelah pembayaran terverifikasi, ambil peralatan sesuai jadwal dan kembalikan tepat waktu.'
        ]

    ];

    ?>

    <div class="row g-3">

        <?php foreach ($panduan as $index => $item): ?>

            <div class="col-sm-6 col-xl-3">

                <div class="border rounded-3 p-3 h-100">

                    <div class="stat-icon mb-3">

                        <i class="bi <?= htmlspecialchars(
                            $item['icon'],
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>"></i>

                    </div>

                    <h6 class="fw-bold">

                        <?= $index + 1; ?>.

                        <?= htmlspecialchars(
                            $item['judul'],
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>

                    </h6>

                    <p class="small text-secondary mb-0">

                        <?= htmlspecialchars(
                            $item['deskripsi'],
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>

                    </p>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>