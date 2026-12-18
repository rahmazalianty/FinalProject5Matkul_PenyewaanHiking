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

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">
                Riwayat Penyewaan
            </h4>

            <p class="text-muted mb-0">
                Pantau status dan riwayat penyewaan Anda.
            </p>

        </div>

        <a
            href="index.php?page=katalog"
            class="btn btn-success"
        >

            <i class="bi bi-plus-circle me-1"></i>

            Ajukan Penyewaan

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

    <!-- Daftar penyewaan -->
    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <div class="d-flex justify-content-between
                        align-items-center mb-4">

                <h5 class="fw-bold mb-0">
                    Daftar Penyewaan
                </h5>

                <span class="badge bg-light text-dark">

                    <?= count($daftarPenyewaan) ?> Transaksi

                </span>

            </div>

            <?php if (empty($daftarPenyewaan)): ?>

                <!-- Empty state -->
                <div class="text-center py-5">

                    <i class="bi bi-calendar2-x
                              display-4 text-secondary"></i>

                    <h5 class="fw-bold mt-3">
                        Belum Ada Penyewaan
                    </h5>

                    <p class="text-muted">
                        Anda belum memiliki riwayat penyewaan.
                        Silakan pilih peralatan melalui katalog.
                    </p>

                    <a
                        href="index.php?page=katalog"
                        class="btn btn-success"
                    >

                        <i class="bi bi-grid me-1"></i>

                        Lihat Katalog

                    </a>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>Kode Penyewaan</th>
                                <th>Tanggal Pengajuan</th>
                                <th>Periode Sewa</th>
                                <th>Peralatan</th>
                                <th>Total Biaya Sewa</th>
                                <th>Status</th>
                                <th>Aksi</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $daftarPenyewaan as $item
                            ): ?>

                                <?php

                                $status = $item['status_penyewaan'];

                                $warna = $warnaStatus[$status]
                                    ?? 'secondary';

                                ?>

                                <tr>

                                    <!-- Kode penyewaan -->
                                    <td>

                                        <span class="fw-semibold text-success">

                                            <?= $escape(
                                                $item['kode_penyewaan']
                                            ) ?>

                                        </span>

                                    </td>

                                    <!-- Tanggal pengajuan -->
                                    <td>

                                        <?= date(
                                            'd/m/Y',
                                            strtotime(
                                                $item['tanggal_pengajuan']
                                            )
                                        ) ?>

                                    </td>

                                    <!-- Periode penyewaan -->
                                    <td>

                                        <div class="text-nowrap">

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

                                        </div>

                                        <small class="text-muted">

                                            <?= (int) $item['durasi_hari'] ?>

                                            hari

                                        </small>

                                    </td>

                                    <!-- Jumlah peralatan -->
                                    <td>

                                        <div>

                                            <?= (int) $item['total_jenis_peralatan'] ?>

                                            jenis

                                        </div>

                                        <small class="text-muted">

                                            <?= (int) $item['total_unit'] ?>

                                            unit

                                        </small>

                                    </td>

                                    <!-- Total biaya -->
                                    <td class="fw-semibold text-nowrap">

                                        Rp<?= number_format(
                                            (float) $item['total_biaya_sewa'],
                                            2,
                                            ',',
                                            '.'
                                        ) ?>

                                    </td>

                                    <!-- Status penyewaan -->
                                    <td>

                                        <span class="badge bg-<?= $escape($warna) ?>">

                                            <?= $escape($status) ?>

                                        </span>

                                    </td>

                                    <!-- Tombol detail -->
                                    <td>

                                        <a
                                            href="index.php?page=penyewaan-detail&id=<?= (int) $item['id_penyewaan'] ?>"
                                            class="btn btn-sm btn-outline-success text-nowrap"
                                        >

                                            <i class="bi bi-eye me-1"></i>

                                            Detail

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