<?php

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$formatRupiah = static fn($value): string =>
    'Rp' . number_format(
        (float) $value,
        2,
        ',',
        '.'
    );

$formatTanggal = static fn($value): string =>
    !empty($value)
        ? date('d/m/Y', strtotime($value))
        : '-';

$warnaStatus = [
    'Belum Lunas' => 'danger',
    'Menunggu Verifikasi' => 'warning text-dark',
    'Lunas' => 'success',
    'Tidak Ada Tagihan' => 'secondary'
];

require __DIR__
    . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="mb-4">

        <h4 class="fw-bold mb-1">

            Informasi Denda

        </h4>

        <p class="text-muted mb-0">

            Lihat rincian tagihan dan status
            pembayaran denda penyewaan Anda.

        </p>

    </div>

    <!-- Notifikasi -->
    <?php if (!empty($success)): ?>

        <div class="alert alert-success">

            <i class="bi bi-check-circle me-2"></i>

            <?= $escape($success) ?>

        </div>

    <?php endif; ?>

    <?php if (!empty($error)): ?>

        <div class="alert alert-danger">

            <i class="bi bi-exclamation-circle me-2"></i>

            <?= $escape($error) ?>

        </div>

    <?php endif; ?>

    <!-- Daftar tagihan denda -->
    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <div class="d-flex flex-wrap
                        justify-content-between
                        align-items-center gap-2 mb-4">

                <h5 class="fw-bold mb-0">

                    <i class="bi bi-wallet2
                              text-success me-2"></i>

                    Daftar Tagihan Denda

                </h5>

                <span class="badge bg-light text-dark">

                    <?= count($daftarDenda) ?> Transaksi

                </span>

            </div>

            <?php if (empty($daftarDenda)): ?>

                <div class="text-center py-5">

                    <i class="bi bi-shield-check
                              text-success fs-1"></i>

                    <h5 class="fw-bold mt-3">

                        Belum Ada Informasi Denda

                    </h5>

                    <p class="text-muted mb-4">

                        Anda belum memiliki transaksi
                        dengan keputusan denda.

                    </p>

                    <a href="index.php?page=penyewaan"
                       class="btn btn-outline-success">

                        <i class="bi bi-clock-history me-2"></i>

                        Lihat Riwayat Penyewaan

                    </a>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>Kode Penyewaan</th>

                                <th>Periode Sewa</th>

                                <th>Jumlah Denda</th>

                                <th>Total Tagihan</th>

                                <th>Total Dibayar</th>

                                <th>Sisa Tagihan</th>

                                <th>Status</th>

                                <th>Aksi</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $daftarDenda as $item
                            ): ?>

                                <tr>

                                    <!-- Kode penyewaan -->
                                    <td class="text-success
                                               fw-semibold">

                                        <?= $escape(
                                            $item['kode_penyewaan']
                                        ) ?>

                                    </td>

                                    <!-- Periode penyewaan -->
                                    <td class="text-nowrap">

                                        <?= $formatTanggal(
                                            $item['tanggal_mulai']
                                        ) ?>

                                        -

                                        <?= $formatTanggal(
                                            $item['tanggal_selesai']
                                        ) ?>

                                    </td>

                                    <!-- Jumlah denda -->
                                    <td>

                                        <?= (int) $item[
                                            'jumlah_denda'
                                        ] ?> denda

                                    </td>

                                    <!-- Total tagihan -->
                                    <td class="text-nowrap">

                                        <?= $formatRupiah(
                                            $item['total_tagihan_denda']
                                        ) ?>

                                    </td>

                                    <!-- Total pembayaran -->
                                    <td class="text-nowrap">

                                        <?= $formatRupiah(
                                            $item['total_dibayar']
                                        ) ?>

                                    </td>

                                    <!-- Sisa tagihan -->
                                    <td class="fw-bold text-nowrap <?=
                                        $item['sisa_tagihan'] !== '0.00'
                                            ? 'text-danger'
                                            : 'text-success' ?>">

                                        <?= $formatRupiah(
                                            $item['sisa_tagihan']
                                        ) ?>

                                    </td>

                                    <!-- Status tagihan -->
                                    <td>

                                        <span class="badge bg-<?= $escape(
                                            $warnaStatus[
                                                $item['status_tagihan']
                                            ] ?? 'secondary'
                                        ) ?>">

                                            <?= $escape(
                                                $item['status_tagihan']
                                            ) ?>

                                        </span>

                                    </td>

                                    <!-- Tombol aksi -->
                                    <td>

                                        <a
                                            href="index.php?page=denda-pelanggan-detail&id=<?= (int) $item['id_penyewaan'] ?>"
                                            class="btn btn-sm
                                                <?= $item['status_tagihan']
                                                    === 'Belum Lunas'
                                                    ? 'btn-success'
                                                    : 'btn-outline-success' ?>
                                                text-nowrap"
                                        >

                                            <?php if (
                                                $item['status_tagihan']
                                                === 'Belum Lunas'
                                            ): ?>

                                                <i class="bi bi-credit-card
                                                          me-1"></i>

                                                Bayar Denda

                                            <?php else: ?>

                                                <i class="bi bi-eye
                                                          me-1"></i>

                                                Detail

                                            <?php endif; ?>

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

require __DIR__
    . '/../layouts/dashboard_footer.php';