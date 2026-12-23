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
    'Menunggu Verifikasi' => 'warning text-dark',
    'Terverifikasi' => 'success',
    'Ditolak' => 'danger'
];

$statusPembayaran = $pembayaran['status_pembayaran'];

$warna = $warnaStatus[$statusPembayaran]
    ?? 'secondary';

$idPembayaran = (int) $pembayaran['id_pembayaran'];

$catatanLama = $old['catatan_verifikasi'] ?? '';

$aksiLama = $old['aksi'] ?? '';

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap
                justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">
                Detail Verifikasi Pembayaran
            </h4>

            <p class="text-muted mb-0">
                Periksa informasi dan bukti transfer pelanggan.
            </p>

        </div>

        <a
            href="index.php?page=verifikasi-pembayaran"
            class="btn btn-outline-secondary"
        >

            <i class="bi bi-arrow-left me-2"></i>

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

        <!-- Kolom informasi pembayaran -->
        <div class="col-lg-8">

            <!-- Informasi penyewaan -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-calendar-check
                                  text-success me-2"></i>

                        Informasi Penyewaan

                    </h5>

                    <div class="row g-3">

                        <div class="col-md-6">

                            <small class="text-muted">
                                Kode Penyewaan
                            </small>

                            <div class="fw-semibold text-success">

                                <?= $escape(
                                    $pembayaran['kode_penyewaan']
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Nama Pelanggan
                            </small>

                            <div class="fw-semibold">

                                <?= $escape(
                                    $pembayaran['nama_pelanggan']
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
                                Status Penyewaan
                            </small>

                            <div class="fw-semibold">

                                <?= $escape(
                                    $penyewaan['status_penyewaan']
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Jenis Pembayaran
                            </small>

                            <div class="fw-semibold">

                                <?= $escape(
                                    $pembayaran['jenis_pembayaran']
                                ) ?>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

            <!-- Informasi pembayaran -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-credit-card
                                  text-success me-2"></i>

                        Informasi Pembayaran

                    </h5>

                    <div class="row g-3">

                        <div class="col-md-6">

                            <small class="text-muted">
                                ID Pembayaran
                            </small>

                            <div class="fw-semibold">
                                #<?= $idPembayaran ?>
                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Status Pembayaran
                            </small>

                            <div>

                                <span
                                    class="badge bg-<?= $escape($warna) ?>"
                                >

                                    <?= $escape($statusPembayaran) ?>

                                </span>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Nama Pengirim
                            </small>

                            <div class="fw-semibold">

                                <?= $escape(
                                    $pembayaran['nama_pengirim']
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Bank Pengirim
                            </small>

                            <div class="fw-semibold">

                                <?= $escape(
                                    $pembayaran['bank_pengirim']
                                    ?: '-'
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Tanggal Transfer
                            </small>

                            <div class="fw-semibold">

                                <?= date(
                                    'd/m/Y H:i',
                                    strtotime(
                                        $pembayaran['tanggal_transfer']
                                    )
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Tanggal Pengunggahan
                            </small>

                            <div class="fw-semibold">

                                <?= date(
                                    'd/m/Y H:i',
                                    strtotime(
                                        $pembayaran['tanggal_pengunggahan']
                                    )
                                ) ?>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

            <!-- Bukti pembayaran -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-image
                                  text-success me-2"></i>

                        Bukti Transfer

                    </h5>

                    <?php if ($buktiTersedia): ?>

                        <div class="text-center
                                    border rounded bg-light p-3">

                            <img
                                src="index.php?page=verifikasi-pembayaran-bukti&id=<?= $idPembayaran ?>"
                                alt="Bukti transfer pelanggan"
                                class="img-fluid rounded"
                                style="max-height: 500px;
                                       object-fit: contain;"
                            >

                        </div>

                        <div class="text-center mt-3">

                            <a
                                href="index.php?page=verifikasi-pembayaran-bukti&id=<?= $idPembayaran ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn btn-outline-success"
                            >

                                <i class="bi bi-arrows-fullscreen me-2">
                                </i>

                                Lihat Bukti Ukuran Penuh

                            </a>

                        </div>

                    <?php else: ?>

                        <div class="alert alert-warning mb-0">

                            <i class="bi bi-exclamation-triangle me-2">
                            </i>

                            File bukti transfer tidak tersedia.

                        </div>

                    <?php endif; ?>

                </div>

            </div>

            <!-- Informasi hasil verifikasi -->
            <?php if (
                $statusPembayaran !== 'Menunggu Verifikasi'
            ): ?>

                <div class="card border-0 shadow-sm">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">

                            <i class="bi bi-clock-history
                                      text-success me-2"></i>

                            Hasil Verifikasi

                        </h5>

                        <div class="row g-3">

                            <div class="col-md-6">

                                <small class="text-muted">
                                    Petugas Verifikasi
                                </small>

                                <div class="fw-semibold">

                                    <?= $escape(
                                        $pembayaran[
                                            'nama_petugas_verifikasi'
                                        ] ?? '-'
                                    ) ?>

                                </div>

                            </div>

                            <div class="col-md-6">

                                <small class="text-muted">
                                    Tanggal Verifikasi
                                </small>

                                <div class="fw-semibold">

                                    <?= !empty(
                                        $pembayaran['tanggal_verifikasi']
                                    )
                                        ? date(
                                            'd/m/Y H:i',
                                            strtotime(
                                                $pembayaran['tanggal_verifikasi']
                                            )
                                        )
                                        : '-' ?>

                                </div>

                            </div>

                            <div class="col-12">

                                <small class="text-muted">
                                    Catatan Verifikasi
                                </small>

                                <div class="border rounded
                                            bg-light p-3 mt-2">

                                    <?= nl2br(
                                        $escape(
                                            $pembayaran[
                                                'catatan_verifikasi'
                                            ] ?: '-'
                                        )
                                    ) ?>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endif; ?>

        </div>

        <!-- Kolom keputusan pembayaran -->
        <div class="col-lg-4">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">
                        Ringkasan Pembayaran
                    </h5>

                    <small class="text-muted">

                        <?= $pembayaran['jenis_pembayaran']
                            === 'Denda'
                            ? 'Total Tagihan Denda'
                            : 'Total Tagihan Sewa' ?>

                    </small>

                    <h3 class="fw-bold text-success mb-3">

                        <?= $rupiah($totalTagihan) ?>

                    </h3>

                    <?php if (
                        $pembayaran['jenis_pembayaran']
                        === 'Denda'
                    ): ?>

                        <small class="text-muted">

                            Total Denda Terverifikasi

                        </small>

                        <h5 class="fw-semibold
                                   text-success mb-3">

                            <?= $rupiah($totalDibayar) ?>

                        </h5>

                    <?php endif; ?>

                    <small class="text-muted">
                        Nominal Pembayaran
                    </small>

                    <h4 class="fw-bold mb-3">

                        <?= $rupiah(
                            $pembayaran['jumlah_pembayaran']
                        ) ?>

                    </h4>

                    <!-- Pemeriksaan kesesuaian nominal -->
                    <?php if ($nominalSesuai): ?>

                        <div class="alert alert-success small">

                            <i class="bi bi-check-circle me-2"></i>

                            Nominal pembayaran memenuhi
                            ketentuan tagihan.

                        </div>

                    <?php else: ?>

                        <div class="alert alert-danger small">

                            <i class="bi bi-exclamation-circle me-2">
                            </i>

                            Nominal pembayaran tidak memenuhi
                            ketentuan tagihan.

                        </div>

                    <?php endif; ?>

                    <hr>

                    <!-- Form keputusan pembayaran -->
                    <?php if ($bolehVerifikasi): ?>

                        <h5 class="fw-bold mb-3">
                            Keputusan Pembayaran
                        </h5>

                        <div class="alert alert-warning small">

                            <i class="bi bi-info-circle me-2"></i>

                            Pastikan dana benar-benar diterima
                            pada rekening tujuan sebelum
                            menyetujui pembayaran.

                        </div>

                        <!-- Form persetujuan -->
                        <form
                            action="index.php?page=verifikasi-pembayaran-proses"
                            method="POST"
                            onsubmit="return confirm('Setujui pembayaran ini? Pastikan transfer sudah diterima.');"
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
                                name="id_pembayaran"
                                value="<?= $idPembayaran ?>"
                            >

                            <div class="mb-3">

                                <label
                                    for="catatan_persetujuan"
                                    class="form-label"
                                >
                                    Catatan Persetujuan (Opsional)
                                </label>

                                <textarea
                                    id="catatan_persetujuan"
                                    name="catatan_verifikasi"
                                    rows="3"
                                    maxlength="1000"
                                    class="form-control
                                        <?= $aksiLama === 'verifikasi'
                                            && isset(
                                                $errors['catatan_verifikasi']
                                            )
                                            ? 'is-invalid'
                                            : '' ?>"
                                    placeholder="Masukkan catatan jika diperlukan..."
                                ><?= $escape(
                                    $aksiLama === 'verifikasi'
                                        ? $catatanLama
                                        : ''
                                ) ?></textarea>

                                <?php if (
                                    $aksiLama === 'verifikasi'
                                    && isset(
                                        $errors['catatan_verifikasi']
                                    )
                                ): ?>

                                    <div class="invalid-feedback">

                                        <?= $escape(
                                            $errors['catatan_verifikasi']
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <button
                                type="submit"
                                class="btn btn-success w-100"
                                <?= !$nominalSesuai
                                    || !$buktiTersedia
                                    ? 'disabled'
                                    : '' ?>
                            >

                                <i class="bi bi-check-circle me-2"></i>

                                Verifikasi Pembayaran

                            </button>

                        </form>

                        <hr class="my-4">

                        <!-- Form penolakan -->
                        <form
                            action="index.php?page=verifikasi-pembayaran-tolak"
                            method="POST"
                            onsubmit="return confirm('Tolak pembayaran ini?');"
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
                                name="id_pembayaran"
                                value="<?= $idPembayaran ?>"
                            >

                            <div class="mb-3">

                                <label
                                    for="alasan_penolakan"
                                    class="form-label"
                                >

                                    Alasan Penolakan

                                    <span class="text-danger">*</span>

                                </label>

                                <textarea
                                    id="alasan_penolakan"
                                    name="catatan_verifikasi"
                                    rows="4"
                                    maxlength="1000"
                                    required
                                    class="form-control
                                        <?= $aksiLama === 'tolak'
                                            && isset(
                                                $errors['catatan_verifikasi']
                                            )
                                            ? 'is-invalid'
                                            : '' ?>"
                                    placeholder="Masukkan alasan penolakan pembayaran..."
                                ><?= $escape(
                                    $aksiLama === 'tolak'
                                        ? $catatanLama
                                        : ''
                                ) ?></textarea>

                                <?php if (
                                    $aksiLama === 'tolak'
                                    && isset(
                                        $errors['catatan_verifikasi']
                                    )
                                ): ?>

                                    <div class="invalid-feedback">

                                        <?= $escape(
                                            $errors['catatan_verifikasi']
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <button
                                type="submit"
                                class="btn btn-outline-danger w-100"
                            >

                                <i class="bi bi-x-circle me-2"></i>

                                Tolak Pembayaran

                            </button>

                        </form>

                    <?php elseif (
                        $statusPembayaran === 'Terverifikasi'
                    ): ?>

                        <div class="alert alert-success mb-0">

                            <i class="bi bi-check-circle me-2"></i>

                            Pembayaran telah terverifikasi.
                            Penyewaan dapat dilanjutkan
                            ke proses alokasi unit inventaris
                            apabila memenuhi persyaratan.

                        </div>

                    <?php elseif (
                        $statusPembayaran === 'Ditolak'
                    ): ?>

                        <div class="alert alert-danger mb-0">

                            <i class="bi bi-x-circle me-2"></i>

                            Pembayaran telah ditolak.
                            Pelanggan dapat mengunggah ulang
                            bukti pembayaran selama penyewaan
                            masih berstatus Dikonfirmasi.

                        </div>

                    <?php else: ?>

                        <div class="alert alert-secondary mb-0">

                            Pembayaran tidak dapat diproses
                            pada status penyewaan saat ini.

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>

<?php

require __DIR__ . '/../layouts/dashboard_footer.php';

?>