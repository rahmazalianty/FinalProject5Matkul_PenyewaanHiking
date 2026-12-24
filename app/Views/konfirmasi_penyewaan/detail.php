<?php

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$rupiah = static fn($value): string =>
    'Rp' . number_format(
        (float) $value,
        2,
        ',',
        '.'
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

$idPenyewaan = (int) $penyewaan['id_penyewaan'];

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
                Detail Pengajuan Penyewaan
            </h4>

            <p class="text-muted mb-0">
                Periksa informasi pengajuan pelanggan.
            </p>

        </div>

        <a
            href="index.php?page=konfirmasi-penyewaan"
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

    <div class="row g-4">

        <div class="col-lg-8">

            <!-- Informasi pengajuan -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <div class="d-flex flex-wrap
                                justify-content-between
                                align-items-center gap-2 mb-4">

                        <h5 class="fw-bold mb-0">

                            <i class="bi bi-receipt
                                      text-success me-2"></i>

                            Informasi Pengajuan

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
                                Catatan Pelanggan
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

                                            <?= $rupiah(
                                                $item['harga_sewa_per_hari']
                                            ) ?>

                                        </td>

                                        <td>

                                            <?= (int) $item['durasi_hari'] ?>
                                            hari

                                        </td>

                                        <td class="fw-semibold text-nowrap">

                                            <?= $rupiah(
                                                $item['subtotal']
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

                                        <?= $rupiah($totalBiaya) ?>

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

                            Belum ada riwayat status.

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

        <!-- Kolom informasi pelanggan dan keputusan -->
        <div class="col-lg-4">

            <!-- Informasi pelanggan -->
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

            <!-- Keputusan pengajuan -->
            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-3">

                        Keputusan Pengajuan

                    </h5>

                    <p class="text-muted mb-1">
                        Total Biaya Sewa
                    </p>

                    <h3 class="fw-bold text-success mb-4">

                        <?= $rupiah($totalBiaya) ?>

                    </h3>

                    <?php if ($status === 'Menunggu'): ?>

                        <div class="alert alert-warning small">

                            <i class="bi bi-info-circle me-1"></i>

                            Sistem akan memeriksa ulang
                            ketersediaan peralatan sebelum
                            pengajuan dikonfirmasi.

                        </div>

                        <!-- Form konfirmasi -->
                        <form
                            action="index.php?page=konfirmasi-penyewaan-konfirmasi"
                            method="POST"
                            onsubmit="return confirm('Konfirmasi pengajuan penyewaan ini?');"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= $escape(
                                    Session::csrfToken()
                                ) ?>"
                            >

                            <input
                                type="hidden"
                                name="id_penyewaan"
                                value="<?= $idPenyewaan ?>"
                            >

                            <button
                                type="submit"
                                class="btn btn-success w-100"
                            >

                                <i class="bi bi-check-circle me-2"></i>

                                Konfirmasi Penyewaan

                            </button>

                        </form>

                        <hr class="my-4">

                        <!-- Form penolakan -->
                        <form
                            action="index.php?page=konfirmasi-penyewaan-tolak"
                            method="POST"
                            onsubmit="return confirm('Tolak pengajuan penyewaan ini?');"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= $escape(
                                    Session::csrfToken()
                                ) ?>"
                            >

                            <input
                                type="hidden"
                                name="id_penyewaan"
                                value="<?= $idPenyewaan ?>"
                            >

                            <div class="mb-3">

                                <label
                                    for="alasan"
                                    class="form-label fw-semibold"
                                >

                                    Alasan Penolakan

                                    <span class="text-danger">*</span>

                                </label>

                                <textarea
                                    name="alasan"
                                    id="alasan"
                                    class="form-control <?= isset(
                                        $errors['alasan']
                                    ) ? 'is-invalid' : '' ?>"
                                    rows="4"
                                    placeholder="Masukkan alasan penolakan..."
                                    required
                                ><?= $escape($old['alasan'] ?? '') ?></textarea>

                                <?php if (
                                    isset($errors['alasan'])
                                ): ?>

                                    <div class="invalid-feedback">

                                        <?= $escape(
                                            $errors['alasan']
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <button
                                type="submit"
                                class="btn btn-outline-danger w-100"
                            >

                                <i class="bi bi-x-circle me-2"></i>

                                Tolak Penyewaan

                            </button>

                        </form>

                    <?php else: ?>

                        <div class="alert alert-light border mb-0">

                            <i class="bi bi-info-circle me-1"></i>

                            Pengajuan ini sudah tidak berstatus
                            Menunggu sehingga tidak dapat
                            dikonfirmasi atau ditolak kembali.

                        </div>

                    <?php endif; ?>

                </div>

            </div>

            <?php if ($penyewaan['status_penyewaan'] === 'Dikembalikan'): ?>
                <div class="card mt-3">
                    <div class="card-body">
                        <h5 class="card-title">Penyelesaian Transaksi</h5>

                            <?php if (!empty($kelayakanPenyelesaian['boleh_selesai'])): ?>

                                <p class="text-success mb-3">
                                    Validasi sistem untuk penyelesaian
                                    transaksi telah terpenuhi.
                                </p>

                                <div class="alert alert-warning small mb-3">

                                    <i class="bi bi-exclamation-triangle me-1"></i>

                                    <strong>Perhatian!</strong>

                                    Pastikan seluruh kejadian keterlambatan,
                                    kerusakan, dan kehilangan telah ditinjau
                                    serta laporan dan denda telah diproses
                                    apabila diperlukan.

                                    Setelah transaksi selesai, pengajuan
                                    laporan dan denda baru tidak dapat dilakukan.

                                </div>

                                <form
                                    method="POST"
                                    action="index.php?page=konfirmasi-penyewaan-selesaikan"
                                    onsubmit="return confirm('Pastikan seluruh kejadian pengembalian telah ditinjau. Apakah Anda yakin ingin menyelesaikan transaksi ini?');"
                                >
                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars(Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
                                >
                                <input
                                    type="hidden"
                                    name="id_penyewaan"
                                    value="<?= (int) $penyewaan['id_penyewaan'] ?>"
                                >
                                <button type="submit" class="btn btn-success">
                                    Selesaikan Transaksi
                                </button>
                            </form>
                        <?php else: ?>
                            <p class="text-danger mb-2">
                                Transaksi belum dapat diselesaikan karena:
                            </p>
                            <ul class="mb-0">
                                <?php foreach (($kelayakanPenyelesaian['kendala'] ?? []) as $itemKendala): ?>
                                    <li><?= htmlspecialchars($itemKendala, ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>

    </div>

</div>

<?php

require __DIR__ . '/../layouts/dashboard_footer.php';

?>