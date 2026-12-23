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

$formatWaktu = static fn($value): string =>
    !empty($value)
        ? date('d/m/Y H:i', strtotime($value))
        : '-';

$idPenyewaan = (int) $penyewaan['id_penyewaan'];

$warnaStatusPembayaran = [
    'Menunggu Verifikasi' => 'warning text-dark',
    'Terverifikasi' => 'success',
    'Ditolak' => 'danger'
];

require __DIR__
    . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap
                justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">

                Pembayaran Denda

            </h4>

            <p class="text-muted mb-0">

                Lihat rincian tagihan dan unggah
                bukti pembayaran denda Anda.

            </p>

        </div>

        <a href="index.php?page=denda-pelanggan"
           class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left me-2"></i>

            Kembali

        </a>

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

            <?php if (!empty($errors)): ?>

                <ul class="mb-0 mt-2">

                    <?php foreach ($errors as $pesanError): ?>

                        <li>

                            <?= $escape($pesanError) ?>

                        </li>

                    <?php endforeach; ?>

                </ul>

            <?php endif; ?>

        </div>

    <?php endif; ?>

    <div class="row g-4">

        <!-- Informasi transaksi dan rincian denda -->
        <div class="col-lg-8">

            <!-- Informasi penyewaan -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-calendar-event
                                  text-success me-2"></i>

                        Informasi Penyewaan

                    </h5>

                    <div class="row g-3">

                        <div class="col-md-6">

                            <small class="text-muted">

                                Kode Penyewaan

                            </small>

                            <div class="fw-bold text-success">

                                <?= $escape(
                                    $penyewaan['kode_penyewaan']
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

                    </div>

                    <a
                        href="index.php?page=penyewaan-detail&id=<?= $idPenyewaan ?>"
                        class="btn btn-outline-success
                               btn-sm mt-3"
                    >

                        <i class="bi bi-eye me-1"></i>

                        Lihat Detail Penyewaan

                    </a>

                </div>

            </div>

            <!-- Rincian denda -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-clipboard-data
                                  text-success me-2"></i>

                        Rincian Denda

                    </h5>

                    <?php if (empty($daftarDenda)): ?>

                        <div class="text-center text-muted py-4">

                            Tidak ada rincian denda.

                        </div>

                    <?php else: ?>

                        <div class="table-responsive">

                            <table class="table align-middle">

                                <thead class="table-light">

                                    <tr>

                                        <th>Peralatan</th>
                                        <th>Jenis Denda</th>
                                        <th>Nominal Disetujui</th>
                                        <th>Status</th>

                                    </tr>

                                </thead>

                                <tbody>

                                    <?php foreach (
                                        $daftarDenda as $item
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
                                                        $item['kode_unit']
                                                    ) ?>

                                                </small>

                                            </td>

                                            <td>

                                                <?= $escape(
                                                    $item['jenis_denda']
                                                ) ?>

                                                <?php if (
                                                    $item['jenis_denda']
                                                    === 'Keterlambatan'
                                                ): ?>

                                                    <div class="small
                                                                text-muted">

                                                        <?= (int) $item[
                                                            'jumlah_hari_terlambat'
                                                        ] ?> hari

                                                        ×

                                                        <?= $formatRupiah(
                                                            $item[
                                                                'tarif_denda_per_hari'
                                                            ]
                                                        ) ?>

                                                    </div>

                                                <?php endif; ?>

                                            </td>

                                            <td class="fw-semibold text-nowrap">

                                                <?= $formatRupiah(
                                                    $item['nominal_disetujui']
                                                ) ?>

                                            </td>

                                            <td>

                                                <span class="badge bg-<?=
                                                    $item['status_denda']
                                                        === 'Disetujui'
                                                        ? 'success'
                                                        : 'secondary' ?>">

                                                    <?= $escape(
                                                        $item['status_denda']
                                                    ) ?>

                                                </span>

                                            </td>

                                        </tr>

                                        <?php if (
                                            !empty($item['deskripsi'])
                                            || !empty(
                                                $item['catatan_persetujuan']
                                            )
                                        ): ?>

                                            <tr>

                                                <td colspan="4"
                                                    class="small text-muted">

                                                    <?php if (
                                                        !empty(
                                                            $item['deskripsi']
                                                        )
                                                    ): ?>

                                                        <div>

                                                            Keterangan:

                                                            <?= $escape(
                                                                $item['deskripsi']
                                                            ) ?>

                                                        </div>

                                                    <?php endif; ?>

                                                    <?php if (
                                                        !empty(
                                                            $item[
                                                                'catatan_persetujuan'
                                                            ]
                                                        )
                                                    ): ?>

                                                        <div>

                                                            Catatan Admin:

                                                            <?= $escape(
                                                                $item[
                                                                    'catatan_persetujuan'
                                                                ]
                                                            ) ?>

                                                        </div>

                                                    <?php endif; ?>

                                                </td>

                                            </tr>

                                        <?php endif; ?>

                                    <?php endforeach; ?>

                                </tbody>

                                <tfoot>

                                    <tr class="table-light">

                                        <th colspan="2">

                                            Total Tagihan Denda

                                        </th>

                                        <th colspan="2"
                                            class="text-success">

                                            <?= $formatRupiah(
                                                $totalTagihan
                                            ) ?>

                                        </th>

                                    </tr>

                                </tfoot>

                            </table>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

            <!-- Riwayat pembayaran denda -->
            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-clock-history
                                  text-success me-2"></i>

                        Riwayat Pembayaran Denda

                    </h5>

                    <?php if (empty($riwayatPembayaran)): ?>

                        <div class="text-center text-muted py-4">

                            Belum ada riwayat pembayaran denda.

                        </div>

                    <?php else: ?>

                        <?php foreach (
                            $riwayatPembayaran as $item
                        ): ?>

                            <div class="border rounded p-3 mb-3">

                                <div class="d-flex flex-wrap
                                            justify-content-between
                                            align-items-start gap-2 mb-3">

                                    <div>

                                        <h6 class="fw-bold mb-1">

                                            <?= $formatRupiah(
                                                $item['jumlah_pembayaran']
                                            ) ?>

                                        </h6>

                                        <small class="text-muted">

                                            <?= $formatWaktu(
                                                $item['tanggal_pengunggahan']
                                            ) ?>

                                        </small>

                                    </div>

                                    <span class="badge bg-<?= $escape(
                                        $warnaStatusPembayaran[
                                            $item['status_pembayaran']
                                        ] ?? 'secondary'
                                    ) ?>">

                                        <?= $escape(
                                            $item['status_pembayaran']
                                        ) ?>

                                    </span>

                                </div>

                                <div class="row g-2 small">

                                    <div class="col-md-6">

                                        <div class="text-muted">

                                            Nama Pengirim

                                        </div>

                                        <?= $escape(
                                            $item['nama_pengirim']
                                        ) ?>

                                    </div>

                                    <div class="col-md-6">

                                        <div class="text-muted">

                                            Bank Pengirim

                                        </div>

                                        <?= $escape(
                                            $item['bank_pengirim']
                                            ?? '-'
                                        ) ?>

                                    </div>

                                    <div class="col-md-6">

                                        <div class="text-muted">

                                            Tanggal Transfer

                                        </div>

                                        <?= $formatWaktu(
                                            $item['tanggal_transfer']
                                        ) ?>

                                    </div>

                                    <div class="col-md-6">

                                        <div class="text-muted">

                                            Tanggal Verifikasi

                                        </div>

                                        <?= $formatWaktu(
                                            $item['tanggal_verifikasi']
                                        ) ?>

                                    </div>

                                </div>

                                <?php if (
                                    !empty(
                                        $item['catatan_verifikasi']
                                    )
                                ): ?>

                                    <div class="alert alert-light
                                                border small mt-3 mb-0">

                                        <strong>Catatan Verifikasi:</strong>

                                        <div class="mt-1">

                                            <?= nl2br($escape(
                                                $item['catatan_verifikasi']
                                            )) ?>

                                        </div>

                                    </div>

                                <?php endif; ?>

                                <a
                                    href="index.php?page=pembayaran-bukti&id=<?= (int) $item['id_pembayaran'] ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-outline-success
                                           btn-sm mt-3"
                                >

                                    <i class="bi bi-image me-1"></i>

                                    Lihat Bukti Transfer

                                </a>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- Ringkasan dan formulir pembayaran -->
        <div class="col-lg-4">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        Ringkasan Tagihan

                    </h5>

                    <p class="text-muted mb-1">

                        Total Tagihan Denda

                    </p>

                    <h5 class="fw-bold mb-3">

                        <?= $formatRupiah($totalTagihan) ?>

                    </h5>

                    <p class="text-muted mb-1">

                        Pembayaran Terverifikasi

                    </p>

                    <h5 class="fw-bold text-success mb-3">

                        <?= $formatRupiah($totalDibayar) ?>

                    </h5>

                    <hr>

                    <p class="text-muted mb-1">

                        Sisa Tagihan

                    </p>

                    <h3 class="fw-bold <?=
                        $sisaTagihan === '0.00'
                            ? 'text-success'
                            : 'text-danger' ?> mb-4">

                        <?= $formatRupiah($sisaTagihan) ?>

                    </h3>

                    <div class="alert alert-info small">

                        <i class="bi bi-info-circle me-1"></i>

                        <?= $escape($pesan) ?>

                    </div>

                    <!-- Formulir unggah pembayaran -->
                    <?php if ($bolehUnggah): ?>

                        <hr class="my-4">

                        <h6 class="fw-bold mb-3">

                            Unggah Bukti Pembayaran

                        </h6>

                        <div class="alert alert-light
                                    border small">

                            Lakukan transfer sesuai sisa tagihan
                            ke rekening resmi yang diberikan
                            oleh Petugas Administrasi.

                        </div>

                        <form
                            method="POST"
                            action="index.php?page=denda-pelanggan-store"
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

                                <label for="nama_pengirim"
                                       class="form-label fw-semibold">

                                    Nama Pengirim

                                    <span class="text-danger">*</span>

                                </label>

                                <input
                                    type="text"
                                    id="nama_pengirim"
                                    name="nama_pengirim"
                                    class="form-control"
                                    maxlength="100"
                                    value="<?= $escape(
                                        $old['nama_pengirim'] ?? ''
                                    ) ?>"
                                    required
                                >

                            </div>

                            <!-- Bank pengirim -->
                            <div class="mb-3">

                                <label for="bank_pengirim"
                                       class="form-label fw-semibold">

                                    Bank Pengirim

                                </label>

                                <input
                                    type="text"
                                    id="bank_pengirim"
                                    name="bank_pengirim"
                                    class="form-control"
                                    maxlength="50"
                                    value="<?= $escape(
                                        $old['bank_pengirim'] ?? ''
                                    ) ?>"
                                    placeholder="Nama bank pengirim"
                                >

                            </div>

                            <!-- Nominal pembayaran -->
                            <div class="mb-3">

                                <label for="jumlah_pembayaran"
                                       class="form-label fw-semibold">

                                    Jumlah Pembayaran

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">

                                        Rp

                                    </span>

                                    <input
                                        type="number"
                                        id="jumlah_pembayaran"
                                        name="jumlah_pembayaran"
                                        class="form-control"
                                        step="0.01"
                                        value="<?= $escape(
                                            $sisaTagihan
                                        ) ?>"
                                        readonly
                                        required
                                    >

                                </div>

                                <div class="form-text">

                                    Nominal mengikuti sisa
                                    tagihan denda.

                                </div>

                            </div>

                            <!-- Tanggal transfer -->
                            <div class="mb-3">

                                <label for="tanggal_transfer"
                                       class="form-label fw-semibold">

                                    Tanggal dan Waktu Transfer

                                    <span class="text-danger">*</span>

                                </label>

                                <input
                                    type="datetime-local"
                                    id="tanggal_transfer"
                                    name="tanggal_transfer"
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

                                <label for="bukti_transfer"
                                       class="form-label fw-semibold">

                                    Bukti Transfer

                                    <span class="text-danger">*</span>

                                </label>

                                <input
                                    type="file"
                                    id="bukti_transfer"
                                    name="bukti_transfer"
                                    class="form-control"
                                    accept="image/jpeg,image/png,image/webp"
                                    required
                                >

                                <div class="form-text">

                                    Format JPG, JPEG, PNG,
                                    atau WEBP. Maksimal 5 MB.

                                </div>

                                <img
                                    id="previewBuktiDenda"
                                    alt="Pratinjau bukti pembayaran denda"
                                    class="img-fluid rounded
                                           border mt-3 d-none"
                                    style="max-height: 280px;"
                                >

                            </div>

                            <button
                                type="submit"
                                class="btn btn-success w-100"
                            >

                                <i class="bi bi-cloud-upload me-2"></i>

                                Unggah Bukti Pembayaran

                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>

<!-- Pratinjau bukti transfer -->
<script>

document.addEventListener('DOMContentLoaded', function () {

    const input = document.getElementById('bukti_transfer');

    const preview = document.getElementById('previewBuktiDenda');

    let previewUrl = null;

    if (!input || !preview) {

        return;

    }

    input.addEventListener('change', function () {

        if (previewUrl !== null) {

            URL.revokeObjectURL(previewUrl);

            previewUrl = null;

        }

        preview.removeAttribute('src');

        preview.classList.add('d-none');

        const file = input.files[0];

        if (!file) {

            return;

        }

        const tipeDiizinkan = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (
            !tipeDiizinkan.includes(file.type)
            || file.size > 5 * 1024 * 1024
        ) {

            return;

        }

        previewUrl = URL.createObjectURL(file);

        preview.src = previewUrl;

        preview.classList.remove('d-none');

    });

});

</script>

<?php

require __DIR__
    . '/../layouts/dashboard_footer.php';