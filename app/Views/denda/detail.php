<?php

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$formatRupiah = static fn($value): string =>
    $value !== null
        ? 'Rp' . number_format(
            (float) $value,
            2,
            ',',
            '.'
        )
        : '-';

$formatTanggal = static fn($value): string =>
    !empty($value)
        ? date('d/m/Y', strtotime($value))
        : '-';

$formatWaktu = static fn($value): string =>
    !empty($value)
        ? date('d/m/Y H:i', strtotime($value))
        : '-';

$warnaStatus = [
    'Diusulkan' => 'warning text-dark',
    'Disetujui' => 'success',
    'Dibebaskan' => 'secondary'
];

$idLaporan = null;
$statusLaporan = null;

if ($denda['jenis_denda'] === 'Kerusakan') {

    $idLaporan = $dasar['id_laporan_kerusakan'];

    $statusLaporan =
        $dasar['status_laporan_kerusakan'];

} elseif ($denda['jenis_denda'] === 'Kehilangan') {

    $idLaporan = $dasar['id_laporan_kehilangan'];

    $statusLaporan =
        $dasar['status_laporan_kehilangan'];
}

$laporanMemenuhiSyarat =
    $denda['jenis_denda'] === 'Keterlambatan'
    || $statusLaporan === 'Terverifikasi';

$statusDipilih = $old['status_denda']
    ?? '';

$nominalDipilih = $old['nominal_disetujui']
    ?? $denda['nominal_usulan'];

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

                Detail Denda

            </h4>

            <p class="text-muted mb-0">

                Informasi pengajuan dan keputusan denda.

            </p>

        </div>

        <a href="index.php?page=denda"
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

        </div>

    <?php endif; ?>

    <div class="row g-4">

        <!-- Informasi denda -->
        <div class="col-lg-8">

            <!-- Informasi transaksi -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-calendar-event
                                  text-success me-2"></i>

                        Informasi Transaksi

                    </h5>

                    <?php

                    $informasiTransaksi = [
                        'Kode Penyewaan' =>
                            $dasar['kode_penyewaan'],

                        'Nama Pelanggan' =>
                            $dasar['nama_pelanggan'],

                        'Nama Peralatan' =>
                            $dasar['nama_peralatan'],

                        'Kode Unit' =>
                            $dasar['kode_unit'],

                        'Tanggal Mulai' =>
                            $formatTanggal(
                                $dasar['tanggal_mulai']
                            ),

                        'Tanggal Jatuh Tempo' =>
                            $formatTanggal(
                                $dasar['tanggal_selesai']
                            ),

                        'Tanggal Pengembalian' =>
                            $formatWaktu(
                                $dasar['tanggal_pengembalian']
                            ),

                        'Status Pengembalian' =>
                            $dasar['status_pengembalian'],

                        'Status Penyewaan' =>
                            $dasar['status_penyewaan']
                    ];

                    ?>

                    <div class="row g-3">

                        <?php foreach (
                            $informasiTransaksi as $label => $nilai
                        ): ?>

                            <div class="col-md-6">

                                <small class="text-muted">

                                    <?= $escape($label) ?>

                                </small>

                                <div class="fw-semibold">

                                    <?= $escape($nilai) ?>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            </div>

            <!-- Informasi pengajuan -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-wallet2
                                  text-success me-2"></i>

                        Informasi Pengajuan Denda

                    </h5>

                    <?php

                    $informasiDenda = [
                        'Jenis Denda' =>
                            $denda['jenis_denda'],

                        'Petugas Pengusul' =>
                            $denda['nama_pengusul'],

                        'Tanggal Pengajuan' =>
                            $formatWaktu(
                                $denda['tanggal_pengajuan']
                            ),

                        'Nominal Usulan' =>
                            $formatRupiah(
                                $denda['nominal_usulan']
                            )
                    ];

                    if (
                        $denda['jenis_denda']
                        === 'Keterlambatan'
                    ) {
                        $informasiDenda[
                            'Jumlah Hari Terlambat'
                        ] = (int) $denda[
                            'jumlah_hari_terlambat'
                        ] . ' hari';

                        $informasiDenda[
                            'Tarif Denda per Hari'
                        ] = $formatRupiah(
                            $denda['tarif_denda_per_hari']
                        );
                    }

                    ?>

                    <div class="row g-3">

                        <?php foreach (
                            $informasiDenda as $label => $nilai
                        ): ?>

                            <div class="col-md-6">

                                <small class="text-muted">

                                    <?= $escape($label) ?>

                                </small>

                                <div class="fw-semibold">

                                    <?= $escape($nilai) ?>

                                </div>

                            </div>

                        <?php endforeach; ?>

                        <div class="col-12">

                            <small class="text-muted">

                                Deskripsi Pengajuan

                            </small>

                            <div class="bg-light rounded p-3 mt-2
                                        text-break">

                                <?= nl2br($escape(
                                    $denda['deskripsi'] ?? '-'
                                )) ?>

                            </div>

                        </div>

                    </div>

                    <!-- Informasi laporan terkait -->
                    <?php if (
                        $denda['jenis_denda']
                        !== 'Keterlambatan'
                    ): ?>

                        <hr class="my-4">

                        <h6 class="fw-bold mb-3">

                            Laporan Terkait

                        </h6>

                        <p class="mb-3">

                            Status laporan:

                            <span class="badge bg-<?=
                                $statusLaporan === 'Terverifikasi'
                                    ? 'success'
                                    : 'warning text-dark' ?>">

                                <?= $escape(
                                    $statusLaporan
                                    ?? 'Tidak tersedia'
                                ) ?>

                            </span>

                        </p>

                        <?php if (
                            $isAdmin
                            && $idLaporan !== null
                        ): ?>

                            <a
                                href="index.php?page=laporan-kerusakan-detail&id=<?= (int) $idLaporan ?>"
                                class="btn btn-outline-success btn-sm"
                            >

                                <i class="bi bi-eye me-1"></i>

                                Lihat Laporan Terkait

                            </a>

                        <?php endif; ?>

                    <?php endif; ?>

                </div>

            </div>

            <!-- Informasi keputusan Admin -->
            <?php if (
                $denda['status_denda'] !== 'Diusulkan'
            ): ?>

                <div class="card border-0 shadow-sm">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">

                            <i class="bi bi-clipboard-check
                                      text-success me-2"></i>

                            Keputusan Admin

                        </h5>

                        <div class="row g-3">

                            <div class="col-md-6">

                                <small class="text-muted">

                                    Admin Persetujuan

                                </small>

                                <div class="fw-semibold">

                                    <?= $escape(
                                        $denda[
                                            'nama_admin_persetujuan'
                                        ] ?? '-'
                                    ) ?>

                                </div>

                            </div>

                            <div class="col-md-6">

                                <small class="text-muted">

                                    Tanggal Persetujuan

                                </small>

                                <div class="fw-semibold">

                                    <?= $formatWaktu(
                                        $denda['tanggal_persetujuan']
                                    ) ?>

                                </div>

                            </div>

                            <div class="col-12">

                                <small class="text-muted">

                                    Catatan Persetujuan

                                </small>

                                <div class="bg-light rounded
                                            p-3 mt-2 text-break">

                                    <?= nl2br($escape(
                                        $denda[
                                            'catatan_persetujuan'
                                        ] ?? '-'
                                    )) ?>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endif; ?>

        </div>

        <!-- Ringkasan dan formulir keputusan -->
        <div class="col-lg-4">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        Ringkasan Denda

                    </h5>

                    <div class="mb-3">

                        <span class="badge bg-<?= $escape(
                            $warnaStatus[
                                $denda['status_denda']
                            ] ?? 'secondary'
                        ) ?>">

                            <?= $escape(
                                $denda['status_denda']
                            ) ?>

                        </span>

                    </div>

                    <p class="text-muted mb-1">

                        Nominal Usulan

                    </p>

                    <h4 class="fw-bold mb-3">

                        <?= $formatRupiah(
                            $denda['nominal_usulan']
                        ) ?>

                    </h4>

                    <p class="text-muted mb-1">

                        Nominal Disetujui

                    </p>

                    <h4 class="fw-bold text-success mb-4">

                        <?= $formatRupiah(
                            $denda['nominal_disetujui']
                        ) ?>

                    </h4>

                    <!-- Formulir khusus Admin -->
                    <?php if ($bolehPersetujuan): ?>

                        <hr>

                        <h6 class="fw-bold mb-3">

                            Keputusan Denda

                        </h6>

                        <?php if (!$laporanMemenuhiSyarat): ?>

                            <div class="alert alert-warning small">

                                Laporan terkait harus terverifikasi
                                sebelum denda dapat disetujui.

                            </div>

                        <?php endif; ?>

                        <form method="POST"
                              action="index.php?page=denda-persetujuan">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= $escape(
                                    Session::csrfToken()
                                ) ?>"
                            >

                            <input
                                type="hidden"
                                name="id_denda"
                                value="<?= (int) $denda['id_denda'] ?>"
                            >

                            <!-- Pilihan keputusan -->
                            <div class="mb-3">

                                <label for="status_denda"
                                       class="form-label fw-semibold">

                                    Keputusan

                                    <span class="text-danger">*</span>

                                </label>

                                <select
                                    id="status_denda"
                                    name="status_denda"
                                    class="form-select <?= isset(
                                        $errors['status_denda']
                                    ) ? 'is-invalid' : '' ?>"
                                    required
                                >

                                    <option value="">

                                        Pilih keputusan

                                    </option>

                                    <option
                                        value="Disetujui"
                                        <?= $statusDipilih
                                            === 'Disetujui'
                                            ? 'selected'
                                            : '' ?>
                                        <?= !$laporanMemenuhiSyarat
                                            ? 'disabled'
                                            : '' ?>
                                    >

                                        Disetujui

                                    </option>

                                    <option
                                        value="Dibebaskan"
                                        <?= $statusDipilih
                                            === 'Dibebaskan'
                                            ? 'selected'
                                            : '' ?>
                                    >

                                        Dibebaskan

                                    </option>

                                </select>

                                <?php if (
                                    isset($errors['status_denda'])
                                ): ?>

                                    <div class="invalid-feedback">

                                        <?= $escape(
                                            $errors['status_denda']
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <!-- Nominal persetujuan -->
                            <div class="mb-3">

                                <label for="nominal_disetujui"
                                       class="form-label fw-semibold">

                                    Nominal Disetujui

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">

                                        Rp

                                    </span>

                                    <input
                                        type="number"
                                        id="nominal_disetujui"
                                        name="nominal_disetujui"
                                        min="0"
                                        max="9999999999.99"
                                        step="0.01"
                                        class="form-control <?= isset(
                                            $errors['nominal_disetujui']
                                        ) ? 'is-invalid' : '' ?>"
                                        value="<?= $escape(
                                            $nominalDipilih
                                        ) ?>"
                                    >

                                    <?php if (
                                        isset(
                                            $errors['nominal_disetujui']
                                        )
                                    ): ?>

                                        <div class="invalid-feedback">

                                            <?= $escape(
                                                $errors[
                                                    'nominal_disetujui'
                                                ]
                                            ) ?>

                                        </div>

                                    <?php endif; ?>

                                </div>

                                <div class="form-text">

                                    Admin dapat menyesuaikan
                                    nominal usulan denda.

                                </div>

                            </div>

                            <!-- Catatan keputusan -->
                            <div class="mb-4">

                                <label for="catatan_persetujuan"
                                       class="form-label fw-semibold">

                                    Catatan Persetujuan

                                </label>

                                <textarea
                                    id="catatan_persetujuan"
                                    name="catatan_persetujuan"
                                    rows="4"
                                    maxlength="2000"
                                    class="form-control <?= isset(
                                        $errors['catatan_persetujuan']
                                    ) ? 'is-invalid' : '' ?>"
                                    placeholder="Masukkan catatan keputusan..."
                                ><?= $escape(
                                    $old['catatan_persetujuan']
                                    ?? ''
                                ) ?></textarea>

                                <?php if (
                                    isset(
                                        $errors['catatan_persetujuan']
                                    )
                                ): ?>

                                    <div class="invalid-feedback">

                                        <?= $escape(
                                            $errors[
                                                'catatan_persetujuan'
                                            ]
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                                <div class="form-text">

                                    Wajib diisi apabila nominal
                                    disesuaikan atau denda dibebaskan.

                                </div>

                            </div>

                            <div class="alert alert-warning small">

                                Pastikan keputusan sudah benar.
                                Denda yang telah diproses tidak
                                dapat diputuskan ulang melalui fitur ini.

                            </div>

                            <button
                                type="submit"
                                class="btn btn-success w-100"
                            >

                                <i class="bi bi-check-circle me-2"></i>

                                Simpan Keputusan

                            </button>

                        </form>

                    <?php elseif (
                        $denda['status_denda'] === 'Diusulkan'
                    ): ?>

                        <div class="alert alert-warning mb-0">

                            Denda masih menunggu keputusan Admin.

                        </div>

                    <?php elseif (
                        $denda['status_denda'] === 'Disetujui'
                    ): ?>

                        <div class="alert alert-success mb-0">

                            Denda telah disetujui Admin.

                        </div>

                    <?php else: ?>

                        <div class="alert alert-secondary mb-0">

                            Denda telah dibebaskan dan tidak
                            menjadi tagihan pelanggan.

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const status = document.getElementById('status_denda');

    const nominal = document.getElementById('nominal_disetujui');

    const catatan = document.getElementById('catatan_persetujuan');

    if (!status || !nominal || !catatan) {

        return;

    }

    let nominalSebelumnya = nominal.value;

    nominal.addEventListener('input', function () {

        if (status.value !== 'Dibebaskan') {

            nominalSebelumnya = nominal.value;

        }

    });

    function aturKeputusan() {

        if (status.value === 'Dibebaskan') {

            nominal.value = '0.00';

            nominal.readOnly = true;

            nominal.required = false;

            catatan.required = true;

        } else {

            nominal.value = nominalSebelumnya;

            nominal.readOnly = false;

            nominal.required = status.value === 'Disetujui';

            catatan.required = false;

        }

    }

    status.addEventListener('change', aturKeputusan);

    aturKeputusan();

});

</script>

<?php

require __DIR__
    . '/../layouts/dashboard_footer.php';