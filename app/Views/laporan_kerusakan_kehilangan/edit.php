<?php

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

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

                Revisi Laporan <?= $escape(
                    $laporan['jenis_laporan']
                ) ?>

            </h4>

            <p class="text-muted mb-0">

                Perbaiki laporan berdasarkan catatan verifikasi Admin.

            </p>

        </div>

        <a
            href="index.php?page=laporan-kerusakan-detail&id=<?= $idLaporan ?>"
            class="btn btn-outline-secondary"
        >

            <i class="bi bi-arrow-left me-2"></i>

            Kembali

        </a>

    </div>

    <!-- Pesan kesalahan -->
    <?php if (!empty($error)): ?>

        <div class="alert alert-danger">

            <i class="bi bi-exclamation-circle me-2"></i>

            <?= $escape($error) ?>

        </div>

    <?php endif; ?>

    <!-- Catatan revisi Admin -->
    <div class="alert alert-warning mb-4">

        <h6 class="fw-bold mb-2">

            <i class="bi bi-exclamation-triangle me-2"></i>

            Catatan Revisi dari Admin

        </h6>

        <div class="text-break">

            <?= nl2br(
                $escape(
                    $laporan['catatan_verifikasi']
                    ?? '-'
                )
            ) ?>

        </div>

        <small class="d-block mt-2">

            Pemeriksa:

            <?= $escape(
                $laporan['nama_admin_verifikasi']
                ?? '-'
            ) ?>

        </small>

    </div>

    <div class="row g-4">

        <!-- Formulir revisi -->
        <div class="col-lg-8">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-pencil-square
                                  text-success me-2"></i>

                        Perbaikan Informasi Laporan

                    </h5>

                    <form
                        method="POST"
                        action="index.php?page=laporan-kerusakan-update"
                        enctype="multipart/form-data"
                        onsubmit="return confirm(
                            'Ajukan kembali laporan kepada Admin?'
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

                        <!-- Jenis laporan -->
                        <div class="mb-4">

                            <label class="form-label fw-semibold">

                                Jenis Laporan

                            </label>

                            <input
                                type="text"
                                class="form-control bg-light"
                                value="<?= $escape(
                                    $laporan['jenis_laporan']
                                ) ?>"
                                readonly
                            >

                        </div>

                        <!-- Deskripsi kejadian -->
                        <div class="mb-4">

                            <label
                                for="deskripsi"
                                class="form-label fw-semibold"
                            >

                                Deskripsi Kejadian

                                <span class="text-danger">*</span>

                            </label>

                            <textarea
                                name="deskripsi"
                                id="deskripsi"
                                class="form-control <?= !empty(
                                    $errors['deskripsi']
                                ) ? 'is-invalid' : '' ?>"
                                rows="6"
                                minlength="10"
                                maxlength="2000"
                                required
                            ><?= $escape(
                                $old['deskripsi']
                                ?? $laporan['deskripsi']
                            ) ?></textarea>

                            <?php if (!empty(
                                $errors['deskripsi']
                            )): ?>

                                <div class="invalid-feedback">

                                    <?= $escape(
                                        $errors['deskripsi']
                                    ) ?>

                                </div>

                            <?php endif; ?>

                            <div class="form-text">

                                Deskripsi terdiri dari 10 sampai
                                2000 karakter.

                            </div>

                        </div>

                        <!-- Foto bukti sebelumnya -->
                        <?php if (!empty(
                            $laporan['lokasi_bukti']
                        )): ?>

                            <div class="mb-4">

                                <label class="form-label fw-semibold">

                                    Foto Bukti Saat Ini

                                </label>

                                <div class="border rounded
                                            bg-light p-3">

                                    <a
                                        href="index.php?page=laporan-kerusakan-foto&id=<?= $idLaporan ?>&amp;jenis=laporan"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >

                                        <img
                                            src="index.php?page=laporan-kerusakan-foto&id=<?= $idLaporan ?>&amp;jenis=laporan"
                                            alt="Foto bukti laporan"
                                            class="img-fluid rounded w-100"
                                            style="height: 220px; object-fit: contain;"
                                        >

                                    </a>

                                </div>

                            </div>

                        <?php endif; ?>

                        <!-- Foto bukti baru -->
                        <div class="mb-4">

                            <label
                                for="bukti"
                                class="form-label fw-semibold"
                            >

                                Foto Bukti Pengganti

                            </label>

                            <input
                                type="file"
                                name="bukti"
                                id="bukti"
                                class="form-control <?= !empty(
                                    $errors['bukti']
                                ) ? 'is-invalid' : '' ?>"
                                accept="image/jpeg,image/png,image/webp"
                            >

                            <?php if (!empty(
                                $errors['bukti']
                            )): ?>

                                <div class="invalid-feedback">

                                    <?= $escape(
                                        $errors['bukti']
                                    ) ?>

                                </div>

                            <?php endif; ?>

                            <div class="form-text">

                                Opsional. Format JPG, PNG, atau WEBP.
                                Maksimal 5 MB. Foto lama tetap digunakan
                                apabila tidak ada foto pengganti.

                            </div>

                        </div>

                        <div class="alert alert-info">

                            <i class="bi bi-info-circle me-2"></i>

                            Setelah revisi disimpan, status laporan
                            kembali menjadi

                            <strong>Menunggu Verifikasi</strong>.

                        </div>

                        <div class="d-flex flex-wrap
                                    justify-content-end gap-2">

                            <a
                                href="index.php?page=laporan-kerusakan-detail&id=<?= $idLaporan ?>"
                                class="btn btn-outline-secondary"
                            >

                                Batal

                            </a>

                            <button
                                type="submit"
                                class="btn btn-success"
                            >

                                <i class="bi bi-check-circle me-2"></i>

                                Simpan Revisi

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

        <!-- Informasi laporan -->
        <div class="col-lg-4">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-clipboard-data
                                  text-success me-2"></i>

                        Informasi Laporan

                    </h5>

                    <?php

                    $informasi = [
                        'Kode Penyewaan' =>
                            $laporan['kode_penyewaan'],

                        'Kode Pengembalian' =>
                            $laporan['kode_pengembalian'],

                        'Nama Pelanggan' =>
                            $laporan['nama_pelanggan'],

                        'Nama Peralatan' =>
                            $laporan['nama_peralatan'],

                        'Kode Unit' =>
                            $laporan['kode_unit'],

                        'Petugas Pelapor' =>
                            $laporan['nama_petugas_pelapor'],

                        'Kondisi Sebelum Penyerahan' =>
                            $laporan['kondisi_sebelum']
                            ?? '-',

                        'Kondisi Setelah Pengembalian' =>
                            $laporan['status_pengembalian']
                                === 'Hilang'
                                ? 'Hilang'
                                : (
                                    $laporan['kondisi_setelah']
                                    ?? '-'
                                )
                    ];

                    ?>

                    <?php foreach (
                        $informasi as $label => $nilai
                    ): ?>

                        <div class="mb-3">

                            <small class="text-muted">

                                <?= $escape($label) ?>

                            </small>

                            <div class="fw-semibold
                                        text-break mt-1">

                                <?= $escape($nilai) ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                    <hr>

                    <small class="text-muted">

                        Status Laporan

                    </small>

                    <div class="mt-2">

                        <span class="badge bg-info text-dark">

                            Perlu Revisi

                        </span>

                    </div>

                    <?php if (!empty(
                        $laporan['foto_pemeriksaan']
                    )): ?>

                        <a
                            href="index.php?page=laporan-kerusakan-foto&id=<?= $idLaporan ?>&amp;jenis=pemeriksaan"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-outline-success
                                   w-100 mt-4"
                        >

                            <i class="bi bi-image me-2"></i>

                            Lihat Foto Pemeriksaan

                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>

<?php

require __DIR__ . '/../layouts/dashboard_footer.php';