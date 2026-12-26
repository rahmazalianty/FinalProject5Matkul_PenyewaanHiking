<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>

<!-- Sambutan Admin -->

<!-- Sambutan Admin -->
<div class="rentara-dashboard-welcome mb-4">

    <div class="row align-items-center">

        <div class="col-md-9">

            <p class="rentara-welcome-label">

                RENTARA MANAGEMENT SYSTEM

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

                Pantau dan kelola aktivitas usaha
                penyewaan alat hiking melalui
                dashboard ini.

            </p>

            <div class="rentara-welcome-divider"></div>

        </div>

        <div class="col-md-3 text-center
                    d-none d-md-block">

            <div class="rentara-welcome-icon">

                <i class="bi bi-shield-check"></i>

            </div>

        </div>

    </div>

</div>



<!-- Judul Statistik -->
<div class="mb-3">

    <h4 class="content-title">

        Ringkasan Usaha

    </h4>

    <p class="content-subtitle mb-0">

        Informasi terkini berdasarkan data sistem.

    </p>

</div>

<?php

// Daftar kartu statistik Admin
$statCards = [

    [
        'label' => 'Pengguna Aktif',
        'icon' => 'bi-people-fill',
        'value' => $stats['total_pengguna']
    ],

    [
        'label' => 'Jenis Peralatan Aktif',
        'icon' => 'bi-backpack-fill',
        'value' => $stats['total_peralatan']
    ],

    [
        'label' => 'Total Unit Inventaris',
        'icon' => 'bi-box-seam-fill',
        'value' => $stats['total_unit']
    ],

    [
        'label' => 'Total Penyewaan',
        'icon' => 'bi-calendar-check-fill',
        'value' => $stats['total_penyewaan']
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

<!-- Panel Penyewaan Terbaru -->
<div class="dashboard-panel mb-4">

    <div class="mb-3">

        <h5 class="dashboard-panel-title mb-1">

            <i class="bi bi-clock-history me-2"></i>

            Penyewaan Terbaru

        </h5>

        <p class="content-subtitle mb-0">

            Lima transaksi penyewaan terbaru.

        </p>

    </div>

    <?php if (empty($penyewaanTerbaru)): ?>

        <!-- Tampilan ketika belum ada transaksi -->
        <div class="text-center py-5">

            <i class="bi bi-inbox text-secondary"
               style="font-size: 48px;">
            </i>

            <h6 class="mt-3 text-secondary">

                Belum ada transaksi penyewaan.

            </h6>

            <p class="small text-secondary mb-0">

                Data akan muncul setelah pelanggan
                mengajukan penyewaan.

            </p>

        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="table table-hover
                          align-middle mb-0">

                <thead class="table-light">

                    <tr>

                        <th>No.</th>
                        <th>Kode Penyewaan</th>
                        <th>Pelanggan</th>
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

                        // Warna status penyewaan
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

                                <?= htmlspecialchars(
                                    $item['nama_lengkap'],
                                    ENT_QUOTES,
                                    'UTF-8'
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

<!-- Informasi Hak Akses Admin -->
<div class="dashboard-panel">

    <h5 class="dashboard-panel-title">

        <i class="bi bi-shield-check me-2"></i>

        Informasi Hak Akses

    </h5>

    <p class="text-secondary">

        Kamu login sebagai Admin atau pemilik usaha.
        Berikut tanggung jawab utama Admin
        dalam sistem.

    </p>

    <div class="row g-3">

        <?php

        $adminAccess = [

            'Mengelola akun pengguna dan petugas',

            'Mengelola kategori dan data peralatan',

            'Memverifikasi laporan kerusakan dan kehilangan',

            'Menyetujui atau membebaskan denda',

            'Memantau transaksi dan laporan usaha'

        ];

        ?>

        <?php foreach ($adminAccess as $access): ?>

            <div class="col-md-6">

                <div class="d-flex
                            align-items-start gap-2">

                    <i class="bi bi-check-circle-fill
                              text-success">
                    </i>

                    <span>

                        <?= htmlspecialchars(
                            $access,
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>

                    </span>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>
