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

$idPenyewaan = (int) $penyewaan['id_penyewaan'];

$warnaStatus = [
    'Menunggu Verifikasi' => 'warning text-dark',
    'Terverifikasi' => 'success',
    'Ditolak' => 'danger'
];

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">
                Pembayaran Penyewaan
            </h4>

            <p class="text-muted mb-0">
                Unggah bukti transfer dan pantau
                status pembayaran Anda.
            </p>

        </div>

        <a
            href="index.php?page=penyewaan-detail&id=<?= $idPenyewaan ?>"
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

    <?php if (!empty($errors)): ?>

        <div class="alert alert-danger">

            <ul class="mb-0">

                <?php foreach ($errors as $pesanError): ?>

                    <li><?= $escape($pesanError) ?></li>

                <?php endforeach; ?>

            </ul>

        </div>

    <?php endif; ?>

    <div class="row g-4 mb-4">

        <div class="col-lg-7">

            <!-- Informasi pembayaran -->
            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-credit-card
                                  text-success me-2"></i>

                        Informasi Pembayaran

                    </h5>

                    <?php if ($bolehUnggah): ?>

                        <div class="alert alert-light border small">

                            <i class="bi bi-info-circle me-1"></i>

                            Lakukan transfer sesuai total tagihan
                            ke rekening resmi yang diberikan
                            oleh Petugas Administrasi.

                            Setelah itu, unggah bukti transfer
                            untuk diperiksa oleh petugas.

                        </div>

                        <form
                            action="index.php?page=pembayaran-store"
                            method="POST"
                            enctype="multipart/form-data"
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

                            <!-- Nama pengirim -->
                            <div class="mb-3">

                                <label
                                    for="nama_pengirim"
                                    class="form-label fw-semibold"
                                >
                                    Nama Pengirim
                                    <span class="text-danger">*</span>
                                </label>

                                <input
                                    type="text"
                                    name="nama_pengirim"
                                    id="nama_pengirim"
                                    class="form-control"
                                    maxlength="100"
                                    placeholder="Nama pemilik rekening pengirim"
                                    value="<?= $escape(
                                        $old['nama_pengirim'] ?? ''
                                    ) ?>"
                                    required
                                >

                            </div>

                            <!-- Bank pengirim -->
                            <div class="mb-3">

                                <label
                                    for="bank_pengirim"
                                    class="form-label fw-semibold"
                                >
                                    Bank Pengirim
                                </label>

                                <input
                                    type="text"
                                    name="bank_pengirim"
                                    id="bank_pengirim"
                                    class="form-control"
                                    maxlength="50"
                                    placeholder="Contoh: BRI, BCA, Mandiri"
                                    value="<?= $escape(
                                        $old['bank_pengirim'] ?? ''
                                    ) ?>"
                                >

                            </div>

                            <!-- Jumlah pembayaran -->
                            <div class="mb-3">

                                <label
                                    for="jumlah_pembayaran"
                                    class="form-label fw-semibold"
                                >
                                    Nominal Transfer
                                    <span class="text-danger">*</span>
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        Rp
                                    </span>

                                    <input
                                        type="number"
                                        name="jumlah_pembayaran"
                                        id="jumlah_pembayaran"
                                        class="form-control"
                                        min="0.01"
                                        max="9999999999.99"
                                        step="0.01"
                                        value="<?= $escape(
                                            $old['jumlah_pembayaran']
                                                ?? $totalTagihan
                                        ) ?>"
                                        required
                                    >

                                </div>

                                <small class="text-muted">
                                    Nominal harus sesuai dengan total tagihan.
                                </small>

                            </div>

                            <!-- Tanggal transfer -->
                            <div class="mb-3">

                                <label
                                    for="tanggal_transfer"
                                    class="form-label fw-semibold"
                                >
                                    Tanggal dan Waktu Transfer
                                    <span class="text-danger">*</span>
                                </label>

                                <input
                                    type="datetime-local"
                                    name="tanggal_transfer"
                                    id="tanggal_transfer"
                                    class="form-control"
                                    max="<?= date('Y-m-d\TH:i') ?>"
                                    value="<?= $escape(
                                        $old['tanggal_transfer']
                                            ?? date('Y-m-d\TH:i')
                                    ) ?>"
                                    required
                                >

                            </div>

                            <!-- Bukti transfer -->
                            <div class="mb-4">

                                <label
                                    for="bukti_transfer"
                                    class="form-label fw-semibold"
                                >
                                    Bukti Transfer
                                    <span class="text-danger">*</span>
                                </label>

                                <input
                                    type="file"
                                    name="bukti_transfer"
                                    id="bukti_transfer"
                                    class="form-control"
                                    accept="image/jpeg,image/png,image/webp"
                                    required
                                >

                                <small class="text-muted">

                                    Format JPG, JPEG, PNG, atau WEBP.
                                    Maksimal 5 MB.

                                </small>

                                <img
                                    id="previewBukti"
                                    alt="Pratinjau bukti transfer"
                                    class="img-fluid rounded border mt-3 d-none"
                                    style="max-height: 280px;"
                                >

                            </div>

                            <button
                                type="submit"
                                class="btn btn-success w-100 py-2"
                            >

                                <i class="bi bi-cloud-upload me-2"></i>

                                Unggah Bukti Pembayaran

                            </button>

                        </form>

                    <?php else: ?>

                        <div class="alert alert-light border mb-0">

                            <i class="bi bi-info-circle me-2"></i>

                            <?= $escape($pesan) ?>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- Ringkasan tagihan -->
        <div class="col-lg-5">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        Ringkasan Tagihan

                    </h5>

                    <div class="mb-3">

                        <small class="text-muted">
                            Kode Penyewaan
                        </small>

                        <div class="fw-semibold text-success">

                            <?= $escape(
                                $penyewaan['kode_penyewaan']
                            ) ?>

                        </div>

                    </div>

                    <div class="mb-3">

                        <small class="text-muted">
                            Status Penyewaan
                        </small>

                        <div class="fw-semibold">

                            <?= $escape(
                                $penyewaan['status_penyewaan']
                            ) ?>

                        </div>

                    </div>

                    <div class="mb-3">

                        <small class="text-muted">
                            Periode Penyewaan
                        </small>

                        <div class="fw-semibold">

                            <?= date(
                                'd/m/Y',
                                strtotime($penyewaan['tanggal_mulai'])
                            ) ?>

                            -

                            <?= date(
                                'd/m/Y',
                                strtotime($penyewaan['tanggal_selesai'])
                            ) ?>

                        </div>

                    </div>

                    <hr>

                    <p class="text-muted mb-1">
                        Total Tagihan Sewa
                    </p>

                    <h3 class="fw-bold text-success mb-4">

                        <?= $rupiah($totalTagihan) ?>

                    </h3>

                    <div class="mb-3">

                        <small class="text-muted">
                            Status Pembayaran
                        </small>

                        <div class="mt-2">

                            <?php if ($pembayaranAktif !== null): ?>

                                <?php

                                $status = $pembayaranAktif[
                                    'status_pembayaran'
                                ];

                                $warna = $warnaStatus[$status]
                                    ?? 'secondary';

                                ?>

                                <span class="badge bg-<?= $escape($warna) ?>">

                                    <?= $escape($status) ?>

                                </span>

                            <?php elseif (!empty($riwayatPembayaran)): ?>

                                <span class="badge bg-danger">
                                    Ditolak
                                </span>

                            <?php else: ?>

                                <span class="badge bg-secondary">
                                    Belum Bayar
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>

                    <div class="alert alert-light border small mb-0">

                        <i class="bi bi-shield-check me-1"></i>

                        Pembayaran diperiksa secara manual
                        oleh Petugas Administrasi.

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Riwayat pembayaran -->
    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-4">

                <i class="bi bi-clock-history
                          text-success me-2"></i>

                Riwayat Pembayaran

            </h5>

            <?php if (empty($riwayatPembayaran)): ?>

                <div class="text-center py-4">

                    <i class="bi bi-receipt
                              display-5 text-secondary"></i>

                    <p class="text-muted mt-3 mb-0">
                        Belum ada riwayat pembayaran.
                    </p>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>Tanggal Transfer</th>
                                <th>Pengirim</th>
                                <th>Nominal</th>
                                <th>Status</th>
                                <th>Catatan Verifikasi</th>
                                <th>Bukti Transfer</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $riwayatPembayaran as $item
                            ): ?>

                                <?php

                                $statusItem = $item['status_pembayaran'];

                                $warna = $warnaStatus[$statusItem]
                                    ?? 'secondary';

                                ?>

                                <tr>

                                    <td class="text-nowrap">

                                        <?= date(
                                            'd/m/Y H:i',
                                            strtotime(
                                                $item['tanggal_transfer']
                                            )
                                        ) ?>

                                    </td>

                                    <td>

                                        <div class="fw-semibold">

                                            <?= $escape(
                                                $item['nama_pengirim']
                                            ) ?>

                                        </div>

                                        <small class="text-muted">

                                            <?= $escape(
                                                $item['bank_pengirim']
                                                    ?? '-'
                                            ) ?>

                                        </small>

                                    </td>

                                    <td class="fw-semibold text-nowrap">

                                        <?= $rupiah(
                                            $item['jumlah_pembayaran']
                                        ) ?>

                                    </td>

                                    <td>

                                        <span class="badge bg-<?= $escape($warna) ?>">

                                            <?= $escape($statusItem) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <?= nl2br(
                                            $escape(
                                                $item['catatan_verifikasi']
                                                    ?? '-'
                                            )
                                        ) ?>

                                    </td>

                                    <td>

                                        <a
                                            href="index.php?page=pembayaran-bukti&id=<?= (int) $item['id_pembayaran'] ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="btn btn-sm btn-outline-success text-nowrap"
                                        >

                                            <i class="bi bi-eye me-1"></i>

                                            Lihat Bukti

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

<script>
    const inputBukti = document.getElementById(
        'bukti_transfer'
    );

    const previewBukti = document.getElementById(
        'previewBukti'
    );

    let previewUrl = null;

    if (inputBukti && previewBukti) {
        inputBukti.addEventListener('change', function () {

            if (previewUrl !== null) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }

            previewBukti.classList.add('d-none');

            previewBukti.removeAttribute('src');

            const file = this.files[0];

            if (!file) {
                return;
            }

            const tipeValid = [
                'image/jpeg',
                'image/png',
                'image/webp'
            ];

            if (
                !tipeValid.includes(file.type)
                || file.size > 5 * 1024 * 1024
            ) {
                return;
            }

            previewUrl = URL.createObjectURL(file);

            previewBukti.src = previewUrl;

            previewBukti.classList.remove('d-none');
        });
    }
</script>

<?php

require __DIR__ . '/../layouts/dashboard_footer.php';

?>