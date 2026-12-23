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

$status = $penyewaan['status_penyewaan'];

$warna = $warnaStatus[$status] ?? 'secondary';

$totalBiaya = array_sum(
    array_column($detailPeralatan, 'subtotal')
);

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">
                Detail Penyewaan
            </h4>

            <p class="text-muted mb-0">
                Informasi lengkap transaksi penyewaan Anda.
            </p>

        </div>

        <a
            href="index.php?page=penyewaan"
            class="btn btn-outline-secondary"
        >

            <i class="bi bi-arrow-left me-1"></i>

            Kembali

        </a>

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

    <!-- Informasi status -->
    <?php if ($status === 'Menunggu'): ?>

        <div class="alert alert-warning">

            <i class="bi bi-clock-history me-2"></i>

            Pengajuan Anda sedang menunggu konfirmasi
            dari Petugas Administrasi.

        </div>

    <?php elseif ($status === 'Dikonfirmasi'): ?>

        <div class="alert alert-success">

            <i class="bi bi-check-circle me-2"></i>

            Pengajuan penyewaan Anda telah dikonfirmasi.

        </div>

    <?php elseif ($status === 'Ditolak'): ?>

        <div class="alert alert-danger">

            <i class="bi bi-x-circle me-2"></i>

            Pengajuan penyewaan Anda ditolak.
            Silakan lihat riwayat status untuk informasi lebih lanjut.

        </div>

    <?php endif; ?>

    <div class="row g-4">

        <div class="col-lg-8">

            <!-- Informasi penyewaan -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <div class="d-flex flex-wrap
                                justify-content-between
                                align-items-center gap-2 mb-4">

                        <h5 class="fw-bold mb-0">

                            <i class="bi bi-receipt
                                      text-success me-2"></i>

                            Informasi Penyewaan

                        </h5>

                        <span class="badge bg-<?= $escape($warna) ?>">

                            <?= $escape($status) ?>

                        </span>

                    </div>

                    <div class="row g-4">

                        <div class="col-md-6">

                            <small class="text-muted">
                                Kode Penyewaan
                            </small>

                            <div class="fw-semibold text-success">

                                <?= $escape(
                                    $penyewaan['kode_penyewaan']
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Tanggal Pengajuan
                            </small>

                            <div class="fw-semibold">

                                <?= date(
                                    'd/m/Y H:i',
                                    strtotime(
                                        $penyewaan['tanggal_pengajuan']
                                    )
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Tanggal Mulai
                            </small>

                            <div class="fw-semibold">

                                <?= date(
                                    'd/m/Y',
                                    strtotime(
                                        $penyewaan['tanggal_mulai']
                                    )
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Tanggal Selesai
                            </small>

                            <div class="fw-semibold">

                                <?= date(
                                    'd/m/Y',
                                    strtotime(
                                        $penyewaan['tanggal_selesai']
                                    )
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Durasi Penyewaan
                            </small>

                            <div class="fw-semibold">

                                <?= (int) $penyewaan['durasi_hari'] ?>

                                hari

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Petugas Konfirmasi
                            </small>

                            <div class="fw-semibold">

                                <?= $escape(
                                    $penyewaan['nama_petugas_konfirmasi']
                                        ?? '-'
                                ) ?>

                            </div>

                        </div>

                        <div class="col-12">

                            <small class="text-muted">
                                Catatan Penyewaan
                            </small>

                            <div class="mt-1">

                                <?= nl2br(
                                    $escape(
                                        $penyewaan['catatan'] ?? '-'
                                    )
                                ) ?>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

            <!-- Detail peralatan -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-backpack
                                  text-success me-2"></i>

                        Detail Peralatan

                    </h5>

                    <div class="table-responsive">

                        <table class="table align-middle">

                            <thead class="table-light">

                                <tr>

                                    <th>Peralatan</th>
                                    <th>Jumlah</th>
                                    <th>Harga/Hari</th>
                                    <th>Durasi</th>
                                    <th>Subtotal</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach (
                                    $detailPeralatan as $item
                                ): ?>

                                    <tr>

                                        <td>

                                            <div class="fw-semibold">

                                                <?= $escape(
                                                    $item['nama_peralatan']
                                                ) ?>

                                            </div>

                                            <small class="text-muted">

                                                <?= $escape(
                                                    $item['nama_kategori']
                                                ) ?>

                                            </small>

                                        </td>

                                        <td>

                                            <?= (int) $item['jumlah'] ?>

                                            unit

                                        </td>

                                        <td class="text-nowrap">

                                            Rp<?= number_format(
                                                (float) $item['harga_sewa_per_hari'],
                                                2,
                                                ',',
                                                '.'
                                            ) ?>

                                        </td>

                                        <td>

                                            <?= (int) $item['durasi_hari'] ?>

                                            hari

                                        </td>

                                        <td class="fw-semibold text-nowrap">

                                            Rp<?= number_format(
                                                (float) $item['subtotal'],
                                                2,
                                                ',',
                                                '.'
                                            ) ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                            <tfoot class="table-light">

                                <tr>

                                    <td colspan="4" class="fw-bold">

                                        Total Biaya Sewa

                                    </td>

                                    <td class="fw-bold text-success text-nowrap">

                                        Rp<?= number_format(
                                            $totalBiaya,
                                            2,
                                            ',',
                                            '.'
                                        ) ?>

                                    </td>

                                </tr>

                            </tfoot>

                        </table>

                    </div>

                </div>

            </div>

            <!-- Riwayat status -->
            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-clock-history
                                  text-success me-2"></i>

                        Riwayat Status

                    </h5>

                    <?php if (empty($riwayatStatus)): ?>

                        <p class="text-muted mb-0">
                            Belum ada riwayat perubahan status.
                        </p>

                    <?php else: ?>

                        <?php foreach (
                            $riwayatStatus as $riwayat
                        ): ?>

                            <div class="border-start border-success
                                        border-3 ps-3 pb-4">

                                <div class="d-flex flex-wrap
                                            align-items-center
                                            gap-2 mb-2">

                                    <span class="badge bg-<?= $escape(
                                        $warnaStatus[
                                            $riwayat['status_baru']
                                        ] ?? 'secondary'
                                    ) ?>">

                                        <?= $escape(
                                            $riwayat['status_baru']
                                        ) ?>

                                    </span>

                                    <small class="text-muted">

                                        <?= date(
                                            'd/m/Y H:i',
                                            strtotime(
                                                $riwayat['tanggal_perubahan']
                                            )
                                        ) ?>

                                    </small>

                                </div>

                                <div class="fw-semibold">

                                    <?= $escape(
                                        $riwayat['nama_pengubah']
                                            ?? 'Sistem'
                                    ) ?>

                                </div>

                                <?php if (
                                    !empty($riwayat['catatan'])
                                ): ?>

                                    <p class="text-muted small mb-0">

                                        <?= nl2br(
                                            $escape(
                                                $riwayat['catatan']
                                            )
                                        ) ?>

                                    </p>

                                <?php endif; ?>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- Informasi pelanggan -->
        <div class="col-lg-4">

            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-person
                                  text-success me-2"></i>

                        Informasi Pelanggan

                    </h5>

                    <div class="mb-3">

                        <small class="text-muted">
                            Nama Lengkap
                        </small>

                        <div class="fw-semibold">

                            <?= $escape(
                                $penyewaan['nama_pelanggan']
                            ) ?>

                        </div>

                    </div>

                    <div class="mb-3">

                        <small class="text-muted">
                            Email
                        </small>

                        <div class="text-break">

                            <?= $escape(
                                $penyewaan['email_pelanggan']
                            ) ?>

                        </div>

                    </div>

                    <div class="mb-3">

                        <small class="text-muted">
                            Nomor Telepon
                        </small>

                        <div>

                            <?= $escape(
                                $penyewaan['telepon_pelanggan']
                            ) ?>

                        </div>

                    </div>

                    <div>

                        <small class="text-muted">
                            Alamat
                        </small>

                        <div>

                            <?= nl2br(
                                $escape(
                                    $penyewaan['alamat_pelanggan']
                                        ?? '-'
                                )
                            ) ?>

                        </div>

                    </div>

                </div>

            </div>

            <!-- Ringkasan biaya -->
            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-3">

                        Ringkasan Biaya

                    </h5>

                    <p class="text-muted mb-1">
                        Total Biaya Sewa
                    </p>

                    <h3 class="fw-bold text-success">

                        Rp<?= number_format(
                            $totalBiaya,
                            2,
                            ',',
                            '.'
                        ) ?>

                    </h3>

                    <?php if ($status === 'Menunggu'): ?>

                        <div class="alert alert-light
                                    border small mt-3 mb-0">

                            Pembayaran dilakukan setelah
                            pengajuan penyewaan dikonfirmasi.

                        </div>

                    <?php elseif (
                        in_array(
                            $status,
                            [
                                'Dikonfirmasi',
                                'Aktif',
                                'Dikembalikan',
                                'Selesai'
                            ],
                            true
                        )
                    ): ?>

                        <a
                            href="index.php?page=pembayaran&id=<?= (int) $penyewaan['id_penyewaan'] ?>"
                            class="btn btn-success w-100 mt-3"
                        >
                            <i class="bi bi-credit-card me-2"></i>

                            <?= $status === 'Dikonfirmasi'
                                ? 'Pembayaran Penyewaan'
                                : 'Lihat Pembayaran' ?>
                        </a>

                        <a
                            href="index.php?page=denda-pelanggan-detail&id=<?= (int) $penyewaan['id_penyewaan'] ?>"
                            class="btn btn-outline-danger w-100 mt-2"
                        >
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            Lihat Denda
                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>

<?php

require __DIR__ . '/../layouts/dashboard_footer.php';

?>