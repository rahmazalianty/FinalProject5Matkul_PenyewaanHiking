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

$warnaKondisi = [
    'Baik' => 'success',
    'Rusak Ringan' => 'warning text-dark',
    'Rusak Berat' => 'danger'
];

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap
                justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">

                Buat Laporan <?= $escape(
                    $detail['jenis_laporan']
                ) ?>

            </h4>

            <p class="text-muted mb-0">

                Lengkapi informasi kejadian dan bukti
                pendukung berdasarkan hasil pengembalian.

            </p>

        </div>

        <a
            href="index.php?page=laporan-kerusakan"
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

    <div class="row g-4">

        <!-- Formulir laporan -->
        <div class="col-lg-8">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-clipboard-plus
                                  text-success me-2"></i>

                        Informasi Laporan

                    </h5>

                    <form
                        method="POST"
                        action="index.php?page=laporan-kerusakan-store"
                        enctype="multipart/form-data"
                        onsubmit="return confirm(
                            'Apakah data laporan sudah benar?'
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
                            name="id_detail_pengembalian"
                            value="<?= (int) (
                                $detail['id_detail_pengembalian']
                            ) ?>"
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
                                    $detail['jenis_laporan']
                                ) ?>"
                                readonly
                            >

                        </div>

                        <!-- Identitas petugas -->
                        <div class="mb-4">

                            <label class="form-label fw-semibold">

                                Petugas Pelapor

                            </label>

                            <input
                                type="text"
                                class="form-control bg-light"
                                value="<?= $escape(
                                    $user['nama_lengkap'] ?? ''
                                ) ?>"
                                readonly
                            >

                        </div>

                        <!-- Deskripsi laporan -->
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
                                placeholder="Jelaskan kerusakan atau kehilangan yang ditemukan..."
                                required
                            ><?= $escape(
                                $old['deskripsi'] ?? ''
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

                        <!-- Foto bukti laporan -->
                        <div class="mb-4">

                            <label
                                for="bukti"
                                class="form-label fw-semibold"
                            >

                                Foto Bukti Tambahan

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
                                Maksimal 5 MB.

                            </div>

                        </div>

                        <div class="alert alert-info">

                            <i class="bi bi-info-circle me-2"></i>

                            Laporan akan disimpan dengan status
                            <strong>Menunggu Verifikasi</strong>
                            untuk diperiksa oleh Admin.

                        </div>

                        <div class="d-flex
                                    justify-content-end
                                    flex-wrap gap-2">

                            <a
                                href="index.php?page=laporan-kerusakan"
                                class="btn btn-outline-secondary"
                            >

                                Batal

                            </a>

                            <button
                                type="submit"
                                class="btn btn-success"
                            >

                                <i class="bi bi-check-circle me-2"></i>

                                Simpan Laporan

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

        <!-- Informasi unit dan pengembalian -->
        <div class="col-lg-4">

            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-box-seam
                                  text-success me-2"></i>

                        Informasi Unit

                    </h5>

                    <div class="mb-3">

                        <small class="text-muted">

                            Nama Peralatan

                        </small>

                        <div class="fw-semibold">

                            <?= $escape(
                                $detail['nama_peralatan']
                            ) ?>

                        </div>

                    </div>

                    <div class="mb-3">

                        <small class="text-muted">

                            Kode Unit

                        </small>

                        <div class="text-success fw-semibold">

                            <?= $escape(
                                $detail['kode_unit']
                            ) ?>

                        </div>

                    </div>

                    <div class="mb-3">

                        <small class="text-muted">

                            Kode Penyewaan

                        </small>

                        <div class="fw-semibold text-break">

                            <?= $escape(
                                $detail['kode_penyewaan']
                            ) ?>

                        </div>

                    </div>

                    <div class="mb-3">

                        <small class="text-muted">

                            Pelanggan

                        </small>

                        <div class="fw-semibold">

                            <?= $escape(
                                $detail['nama_pelanggan']
                            ) ?>

                        </div>

                    </div>

                    <div class="mb-3">

                        <small class="text-muted">

                            Tanggal Pengembalian

                        </small>

                        <div class="fw-semibold">

                            <?= $formatWaktu(
                                $detail['tanggal_pengembalian']
                            ) ?>

                        </div>

                    </div>

                    <hr>

                    <div class="mb-3">

                        <small class="text-muted">

                            Kondisi Sebelum Penyerahan

                        </small>

                        <div class="mt-1">

                            <span class="badge bg-<?= $escape(
                                $warnaKondisi[
                                    $detail['kondisi_sebelum']
                                    ?? ''
                                ] ?? 'secondary'
                            ) ?>">

                                <?= $escape(
                                    $detail['kondisi_sebelum']
                                    ?? '-'
                                ) ?>

                            </span>

                        </div>

                    </div>

                    <div class="mb-3">

                        <small class="text-muted">

                            Kondisi Setelah Pengembalian

                        </small>

                        <div class="mt-1">

                            <?php if (
                                $detail['status_pengembalian']
                                === 'Hilang'
                            ): ?>

                                <span class="badge bg-danger">

                                    Hilang

                                </span>

                            <?php else: ?>

                                <span class="badge bg-<?= $escape(
                                    $warnaKondisi[
                                        $detail['kondisi_setelah']
                                        ?? ''
                                    ] ?? 'secondary'
                                ) ?>">

                                    <?= $escape(
                                        $detail['kondisi_setelah']
                                        ?? '-'
                                    ) ?>

                                </span>

                            <?php endif; ?>

                        </div>

                    </div>

                    <div class="mb-3">

                        <small class="text-muted">

                            Catatan Sebelum Penyerahan

                        </small>

                        <div class="mt-1 text-break">

                            <?= nl2br(
                                $escape(
                                    $detail['catatan_sebelum']
                                    ?? '-'
                                )
                            ) ?>

                        </div>

                    </div>

                    <div class="mb-3">

                        <small class="text-muted">

                            Catatan Pengembalian

                        </small>

                        <div class="mt-1 text-break">

                            <?= nl2br(
                                $escape(
                                    $detail['catatan_setelah']
                                    ?? $detail['catatan_pengembalian']
                                    ?? '-'
                                )
                            ) ?>

                        </div>

                    </div>

                    <?php if (
                        !empty($detail['foto_setelah'])

                        && !empty(
                            $detail['id_pemeriksaan_setelah']
                        )
                    ): ?>

                        <a
                            href="index.php?page=pengembalian-foto&id=<?= (int) $detail['id_pemeriksaan_setelah'] ?>"
                            class="btn btn-outline-success w-100"
                            target="_blank"
                            rel="noopener noreferrer"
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