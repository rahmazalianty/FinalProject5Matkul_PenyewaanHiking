<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>


<!-- Sambutan Petugas Gudang -->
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

                Kelola inventaris, penyerahan,
                pengembalian, dan pemeriksaan
                kondisi peralatan hiking melalui
                dashboard ini.

            </p>

            <div class="rentara-welcome-divider"></div>

        </div>

        <div class="col-md-3 text-center
                    d-none d-md-block">

            <div class="rentara-welcome-icon">

                <i class="bi bi-box-seam"></i>

            </div>

        </div>

    </div>

</div>



<!-- Judul Statistik -->
<div class="mb-3">

    <h4 class="content-title">

        Ringkasan Inventaris

    </h4>

    <p class="content-subtitle mb-0">

        Informasi unit inventaris dan status
        operasional peralatan hiking.

    </p>

</div>

<?php

// Daftar kartu statistik Petugas Gudang
$statCards = [

    [
        'label' => 'Total Unit Inventaris',
        'icon' => 'bi-box-seam-fill',
        'value' => $stats['total_unit']
    ],

    [
        'label' => 'Unit Berstatus Siap',
        'icon' => 'bi-check-circle-fill',
        'value' => $stats['unit_siap']
    ],

    [
        'label' => 'Unit Dalam Perawatan',
        'icon' => 'bi-tools',
        'value' => $stats['unit_perawatan']
    ],

    [
        'label' => 'Unit Sedang Disewakan',
        'icon' => 'bi-box-arrow-up',
        'value' => $stats['unit_disewakan']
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

<?php

// Mengambil jumlah unit berdasarkan status operasional
$totalUnit = (int) $stats['total_unit'];

$unitSiap = (int) $stats['unit_siap'];

$unitPerawatan = (int) $stats['unit_perawatan'];

// Status lainnya mencakup Hilang dan Tidak Aktif
$unitLainnya = max(
    0,
    $totalUnit - $unitSiap - $unitPerawatan
);

// Data ringkasan operasional
$inventarisStatus = [

    [
        'label' => 'Berstatus Siap',
        'value' => $unitSiap,
        'color' => 'success'
    ],

    [
        'label' => 'Dalam Perawatan',
        'value' => $unitPerawatan,
        'color' => 'warning'
    ],

    [
        'label' => 'Status Lainnya',
        'value' => $unitLainnya,
        'color' => 'secondary'
    ]

];

?>

<!-- Panel Ringkasan Operasional -->
<div class="dashboard-panel mb-4">

    <h5 class="dashboard-panel-title mb-1">

        <i class="bi bi-bar-chart me-2"></i>

        Ringkasan Operasional Inventaris

    </h5>

    <p class="content-subtitle mb-4">

        Distribusi unit berdasarkan status
        operasional dalam database.

    </p>

    <?php if ($totalUnit === 0): ?>

        <div class="text-center py-4">

            <i class="bi bi-inbox text-secondary"
               style="font-size: 48px;">
            </i>

            <h6 class="mt-3 text-secondary">

                Belum ada unit inventaris.

            </h6>

            <p class="small text-secondary mb-0">

                Data akan muncul setelah unit
                inventaris ditambahkan.

            </p>

        </div>

    <?php else: ?>

        <?php foreach (
            $inventarisStatus as $item
        ): ?>

            <?php

            // Menghitung persentase setiap status
            $percentage = (
                $item['value'] / $totalUnit
            ) * 100;

            $percentage = round($percentage, 1);

            ?>

            <div class="mb-4">

                <div class="d-flex
                            justify-content-between
                            align-items-center
                            flex-wrap gap-2 mb-2">

                    <span class="fw-semibold">

                        <?= htmlspecialchars(
                            $item['label'],
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>

                    </span>

                    <small class="text-secondary">

                        <?= $item['value']; ?> unit

                        (<?= number_format(
                            $percentage,
                            1,
                            ',',
                            '.'
                        ); ?>%)

                    </small>

                </div>

                <div class="progress"
                     style="height: 12px;"
                     role="progressbar"
                     aria-label="<?= htmlspecialchars(
                         $item['label'],
                         ENT_QUOTES,
                         'UTF-8'
                     ); ?>"
                     aria-valuenow="<?= $percentage; ?>"
                     aria-valuemin="0"
                     aria-valuemax="100">

                    <div class="progress-bar
                                bg-<?= $item['color']; ?>"
                         style="width: <?= $percentage; ?>%;">

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

    <div class="alert alert-light border
                small mb-0">

        <i class="bi bi-info-circle me-2"></i>

        Status Siap menunjukkan kondisi operasional
        unit, bukan jaminan ketersediaan unit
        untuk tanggal penyewaan tertentu.

        Unit yang sedang disewakan ditampilkan
        secara terpisah berdasarkan status alokasi.

    </div>

</div>

<!-- Informasi Hak Akses Petugas Gudang -->
<div class="dashboard-panel">

    <h5 class="dashboard-panel-title">

        <i class="bi bi-person-badge me-2"></i>

        Informasi Hak Akses

    </h5>

    <p class="text-secondary">

        Kamu login sebagai Petugas Gudang.
        Berikut tanggung jawab utama dalam sistem.

    </p>

    <?php

    $gudangAccess = [

        'Mengelola data unit inventaris',

        'Melakukan alokasi unit untuk penyewaan',

        'Memeriksa kondisi sebelum penyerahan',

        'Melakukan penyerahan peralatan',

        'Memproses pengembalian peralatan',

        'Memeriksa kondisi setelah pengembalian',

        'Membuat laporan kerusakan dan kehilangan',

        'Mengajukan denda berdasarkan hasil pemeriksaan'

    ];

    ?>

    <div class="row g-3">

        <?php foreach ($gudangAccess as $access): ?>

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