<?php

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$formatWaktu = static fn($value): string =>
    !empty($value)
        ? date('d/m/Y H:i', strtotime($value))
        : '-';

$warnaStatus = [
    'Menunggu Verifikasi' => 'warning text-dark',
    'Perlu Revisi' => 'info text-dark',
    'Terverifikasi' => 'success',
    'Ditolak' => 'danger'
];

$warnaKondisi = [
    'Baik' => 'success',
    'Rusak Ringan' => 'warning text-dark',
    'Rusak Berat' => 'danger'
];

$daftarKeputusan = [
    'Terverifikasi',
    'Perlu Revisi',
    'Ditolak'
];

$idLaporan = (int) $laporan['id_laporan'];

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap
                justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">

                Detail Laporan <?= $escape(
                    $laporan['jenis_laporan']
                ) ?>

            </h4>

            <p class="text-muted mb-0">

                Informasi kejadian dan hasil pemeriksaan laporan.

            </p>

        </div>

        <div class="d-flex flex-wrap gap-2">

            <?php if ($bolehRevisi): ?>

                <a
                    href="index.php?page=laporan-kerusakan-edit&id=<?= $idLaporan ?>"
                    class="btn btn-warning"
                >

                    <i class="bi bi-pencil-square me-2"></i>

                    Revisi Laporan

                </a>

            <?php endif; ?>

            <a
                href="index.php?page=laporan-kerusakan"
                class="btn btn-outline-secondary"
            >

                <i class="bi bi-arrow-left me-2"></i>

                Kembali

            </a>

        </div>

    </div>

    <!-- Pesan notifikasi -->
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

        <!-- Informasi utama laporan -->
        <div class="col-lg-8">

            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <div class="d-flex flex-wrap
                                justify-content-between
                                align-items-center gap-2 mb-4">

                        <h5 class="fw-bold mb-0">

                            <i class="bi bi-clipboard-data
                                      text-success me-2"></i>

                            Informasi Laporan

                        </h5>

                        <span class="badge bg-<?= $escape(
                            $warnaStatus[
                                $laporan['status_laporan']
                            ] ?? 'secondary'
                        ) ?>">

                            <?= $escape(
                                $laporan['status_laporan']
                            ) ?>

                        </span>

                    </div>

                    <?php

                    $informasiLaporan = [
                        'Kode Penyewaan' =>
                            $laporan['kode_penyewaan'],

                        'Kode Pengembalian' =>
                            $laporan['kode_pengembalian'],

                        'Pelanggan' =>
                            $laporan['nama_pelanggan'],

                        'Petugas Pelapor' =>
                            $laporan['nama_petugas_pelapor'],

                        'Jenis Laporan' =>
                            $laporan['jenis_laporan'],

                        'Tanggal Laporan' =>
                            $formatWaktu(
                                $laporan['tanggal_laporan']
                            ),

                        'Tanggal Pengembalian' =>
                            $formatWaktu(
                                $laporan['tanggal_pengembalian']
                            ),

                        'Status Penyewaan' =>
                            $laporan['status_penyewaan']
                    ];

                    ?>

                    <div class="row g-4">

                        <?php foreach (
                            $informasiLaporan as $label => $nilai
                        ): ?>

                            <div class="col-md-6">

                                <small class="text-muted">

                                    <?= $escape($label) ?>

                                </small>

                                <div class="fw-semibold text-break mt-1">

                                    <?= $escape($nilai) ?>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <hr class="my-4">

                    <h6 class="fw-bold mb-3">

                        Deskripsi Kejadian

                    </h6>

                    <div class="bg-light p-3 rounded text-break">

                        <?= nl2br(
                            $escape(
                                $laporan['deskripsi']
                            )
                        ) ?>

                    </div>

                </div>

            </div>

            <!-- Informasi unit inventaris -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-box-seam
                                  text-success me-2"></i>

                        Informasi Unit dan Kondisi

                    </h5>

                    <div class="row g-4">

                        <div class="col-md-6">

                            <small class="text-muted">

                                Nama Peralatan

                            </small>

                            <div class="fw-semibold mt-1">

                                <?= $escape(
                                    $laporan['nama_peralatan']
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">

                                Kode Unit

                            </small>

                            <div class="fw-semibold
                                        text-success mt-1">

                                <?= $escape(
                                    $laporan['kode_unit']
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">

                                Kondisi Sebelum Penyerahan

                            </small>

                            <div class="mt-2">

                                <span class="badge bg-<?= $escape(
                                    $warnaKondisi[
                                        $laporan['kondisi_sebelum']
                                        ?? ''
                                    ] ?? 'secondary'
                                ) ?>">

                                    <?= $escape(
                                        $laporan['kondisi_sebelum']
                                        ?? '-'
                                    ) ?>

                                </span>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">

                                Kondisi Setelah Pengembalian

                            </small>

                            <div class="mt-2">

                                <?php if (
                                    $laporan['status_pengembalian']
                                    === 'Hilang'
                                ): ?>

                                    <span class="badge bg-danger">

                                        Hilang

                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-<?= $escape(
                                        $warnaKondisi[
                                            $laporan['kondisi_setelah']
                                            ?? ''
                                        ] ?? 'secondary'
                                    ) ?>">

                                        <?= $escape(
                                            $laporan['kondisi_setelah']
                                            ?? '-'
                                        ) ?>

                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">

                                Catatan Sebelum Penyerahan

                            </small>

                            <div class="mt-2 text-break">

                                <?= nl2br(
                                    $escape(
                                        $laporan['catatan_sebelum']
                                        ?? '-'
                                    )
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">

                                Catatan Pemeriksaan Akhir

                            </small>

                            <div class="mt-2 text-break">

                                <?= nl2br(
                                    $escape(
                                        $laporan['catatan_setelah']
                                        ?? '-'
                                    )
                                ) ?>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

            <!-- Foto bukti -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-images
                                  text-success me-2"></i>

                        Bukti Pendukung

                    </h5>

                    <div class="row g-3">

                        <?php if (!empty(
                            $laporan['foto_pemeriksaan']
                        )): ?>

                            <div class="col-md-6">

                                <div class="border rounded p-3">

                                    <h6 class="fw-semibold">

                                        Foto Pemeriksaan

                                    </h6>

                                    <a
                                        href="index.php?page=laporan-kerusakan-foto&id=<?= $idLaporan ?>&amp;jenis=pemeriksaan"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >

                                        <img
                                            src="index.php?page=laporan-kerusakan-foto&id=<?= $idLaporan ?>&amp;jenis=pemeriksaan"
                                            alt="Foto pemeriksaan pengembalian"
                                            class="img-fluid rounded w-100"
                                            style="height: 220px; object-fit: contain;"
                                            loading="lazy"
                                        >

                                    </a>

                                </div>

                            </div>

                        <?php endif; ?>

                        <?php if (!empty(
                            $laporan['lokasi_bukti']
                        )): ?>

                            <div class="col-md-6">

                                <div class="border rounded p-3">

                                    <h6 class="fw-semibold">

                                        Foto Bukti Laporan

                                    </h6>

                                    <a
                                        href="index.php?page=laporan-kerusakan-foto&id=<?= $idLaporan ?>&amp;jenis=laporan"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >

                                        <img
                                            src="index.php?page=laporan-kerusakan-foto&id=<?= $idLaporan ?>&amp;jenis=laporan"
                                            alt="Foto bukti laporan kejadian"
                                            class="img-fluid rounded w-100"
                                            style="height: 220px; object-fit: contain;"
                                            loading="lazy"
                                        >

                                    </a>

                                </div>

                            </div>

                        <?php endif; ?>

                    </div>

                    <?php if (
                        empty($laporan['foto_pemeriksaan'])

                        && empty($laporan['lokasi_bukti'])
                    ): ?>

                        <div class="text-center py-4 text-muted">

                            <i class="bi bi-image fs-1"></i>

                            <p class="mt-3 mb-0">

                                Tidak ada foto bukti tersimpan.

                            </p>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- Informasi dan keputusan verifikasi -->
        <div class="col-lg-4">

            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-clipboard-check
                                  text-success me-2"></i>

                        Hasil Verifikasi

                    </h5>

                    <div class="mb-3">

                        <small class="text-muted">

                            Status Laporan

                        </small>

                        <div class="mt-2">

                            <span class="badge bg-<?= $escape(
                                $warnaStatus[
                                    $laporan['status_laporan']
                                ] ?? 'secondary'
                            ) ?>">

                                <?= $escape(
                                    $laporan['status_laporan']
                                ) ?>

                            </span>

                        </div>

                    </div>

                    <div class="mb-3">

                        <small class="text-muted">

                            Admin Pemeriksa

                        </small>

                        <div class="fw-semibold mt-1">

                            <?= $escape(
                                $laporan['nama_admin_verifikasi']
                                ?? '-'
                            ) ?>

                        </div>

                    </div>

                    <div class="mb-3">

                        <small class="text-muted">

                            Tanggal Verifikasi

                        </small>

                        <div class="fw-semibold mt-1">

                            <?= $formatWaktu(
                                $laporan['tanggal_verifikasi']
                            ) ?>

                        </div>

                    </div>

                    <div>

                        <small class="text-muted">

                            Catatan Verifikasi

                        </small>

                        <div class="bg-light rounded p-3
                                    mt-2 text-break">

                            <?= nl2br(
                                $escape(
                                    $laporan['catatan_verifikasi']
                                    ?? '-'
                                )
                            ) ?>

                        </div>

                    </div>

                    <?php if ($bolehRevisi): ?>

                        <hr>

                        <div class="alert alert-warning mb-0">

                            Laporan perlu diperbaiki sesuai
                            catatan Admin.

                        </div>

                    <?php endif; ?>

                </div>

            </div>

            <!-- Form verifikasi khusus Admin -->
            <?php if ($bolehVerifikasi): ?>

                <div class="card border-0 shadow-sm">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">

                            Keputusan Verifikasi

                        </h5>

                        <form
                            method="POST"
                            action="index.php?page=laporan-kerusakan-verifikasi"
                            onsubmit="return confirm(
                                'Simpan keputusan verifikasi ini?'
                            );"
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
                                name="id_laporan"
                                value="<?= $idLaporan ?>"
                            >

                            <div class="mb-3">

                                <label
                                    for="status_laporan"
                                    class="form-label fw-semibold"
                                >

                                    Keputusan

                                    <span class="text-danger">*</span>

                                </label>

                                <select
                                    name="status_laporan"
                                    id="status_laporan"
                                    class="form-select <?= !empty(
                                        $errors['status_laporan']
                                    ) ? 'is-invalid' : '' ?>"
                                    required
                                >

                                    <option value="">

                                        Pilih keputusan

                                    </option>

                                    <?php foreach (
                                        $daftarKeputusan as $keputusan
                                    ): ?>

                                        <option
                                            value="<?= $escape(
                                                $keputusan
                                            ) ?>"
                                            <?= (
                                                $old['status_laporan']
                                                ?? ''
                                            ) === $keputusan
                                                ? 'selected'
                                                : '' ?>
                                        >

                                            <?= $escape(
                                                $keputusan
                                            ) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <?php if (!empty(
                                    $errors['status_laporan']
                                )): ?>

                                    <div class="invalid-feedback">

                                        <?= $escape(
                                            $errors['status_laporan']
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="mb-4">

                                <label
                                    for="catatan_verifikasi"
                                    class="form-label fw-semibold"
                                >

                                    Catatan Verifikasi

                                </label>

                                <textarea
                                    name="catatan_verifikasi"
                                    id="catatan_verifikasi"
                                    class="form-control <?= !empty(
                                        $errors['catatan_verifikasi']
                                    ) ? 'is-invalid' : '' ?>"
                                    rows="4"
                                    maxlength="2000"
                                    placeholder="Masukkan catatan pemeriksaan..."
                                ><?= $escape(
                                    $old['catatan_verifikasi']
                                    ?? ''
                                ) ?></textarea>

                                <?php if (!empty(
                                    $errors['catatan_verifikasi']
                                )): ?>

                                    <div class="invalid-feedback">

                                        <?= $escape(
                                            $errors['catatan_verifikasi']
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                                <div class="form-text">

                                    Wajib diisi apabila laporan
                                    perlu revisi atau ditolak.

                                </div>

                            </div>

                            <div class="alert alert-info">

                                <i class="bi bi-info-circle me-2"></i>

                                Verifikasi laporan tidak langsung
                                menetapkan nominal denda.

                            </div>

                            <button
                                type="submit"
                                class="btn btn-success w-100"
                            >

                                <i class="bi bi-check-circle me-2"></i>

                                Simpan Keputusan

                            </button>

                        </form>

                    </div>

                </div>

                <!-- Validasi catatan berdasarkan keputusan -->
                <script>
                document.addEventListener(
                    'DOMContentLoaded',
                    function () {

                        const status = document.getElementById(
                            'status_laporan'
                        );

                        const catatan = document.getElementById(
                            'catatan_verifikasi'
                        );

                        function perbaruiValidasi() {

                            catatan.required =
                                status.value === 'Perlu Revisi'

                                || status.value === 'Ditolak';
                        }

                        status.addEventListener(
                            'change',
                            perbaruiValidasi
                        );

                        perbaruiValidasi();
                    }
                );
                </script>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php

require __DIR__ . '/../layouts/dashboard_footer.php';