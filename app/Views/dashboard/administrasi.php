<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>


<!-- Sambutan Petugas Administrasi -->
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

                Kelola transaksi penyewaan,
                konfirmasi pengajuan, dan verifikasi
                pembayaran pelanggan melalui
                dashboard ini.

            </p>

            <div class="rentara-welcome-divider"></div>

        </div>

        <div class="col-md-3 text-center
                    d-none d-md-block">

            <div class="rentara-welcome-icon">

                <i class="bi bi-clipboard-check"></i>

            </div>

        </div>

    </div>

</div>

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

            Lima transaksi penyewaan terbaru
            yang tercatat dalam sistem.

        </p>

    </div>

    <?php if (empty($penyewaanTerbaru)): ?>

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

                                <?= htmlspecialchars(
                                    $item['nama_lengkap'],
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

<!-- Informasi Hak Akses Petugas Administrasi -->
<div class="dashboard-panel">

    <h5 class="dashboard-panel-title">

        <i class="bi bi-person-badge me-2"></i>

        Informasi Hak Akses

    </h5>

    <p class="text-secondary">

        Kamu login sebagai Petugas Administrasi.
        Berikut tanggung jawab utama dalam sistem.

    </p>

    <div class="row g-3">

        <?php

        $administrasiAccess = [

            'Mengelola data transaksi penyewaan',

            'Memeriksa dan mengonfirmasi pengajuan penyewaan',

            'Memverifikasi bukti pembayaran sewa',

            'Memverifikasi bukti pembayaran denda',

            'Melihat data pelanggan untuk keperluan administrasi',

            'Memantau status transaksi penyewaan'

        ];

        ?>

        <?php foreach (
            $administrasiAccess as $access
        ): ?>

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