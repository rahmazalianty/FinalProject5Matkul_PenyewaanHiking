<?php

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$formatTanggal = static fn($value): string =>
    !empty($value)
        ? date('d/m/Y', strtotime($value))
        : '-';

$formatRupiah = static fn($value): string =>
    'Rp' . number_format(
        (float) $value,
        2,
        ',',
        '.'
    );

$daftarKondisi = [
    'Baik',
    'Rusak Ringan',
    'Rusak Berat'
];

$warnaKondisi = [
    'Baik' => 'success',
    'Rusak Ringan' => 'warning text-dark',
    'Rusak Berat' => 'danger'
];

$warnaAlokasi = [
    'Dipesan' => 'primary',
    'Diserahkan' => 'success',
    'Dikembalikan' => 'success',
    'Hilang' => 'danger',
    'Dibatalkan' => 'secondary'
];

$idPenyewaan = (int) $penyewaan['id_penyewaan'];

$pemeriksaanLama = $old['pemeriksaan'] ?? [];

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap
                justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">
                Detail Penyerahan Peralatan
            </h4>

            <p class="text-muted mb-0">
                Periksa setiap unit sebelum penyerahan.
            </p>

        </div>

        <a
            href="index.php?page=penyerahan"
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

    <!-- Kesalahan pemeriksaan umum -->
    <?php if (!empty($errors['pemeriksaan'])): ?>

        <div class="alert alert-danger">

            <?= $escape($errors['pemeriksaan']) ?>

        </div>

    <?php endif; ?>

    <!-- Pesan kelayakan penyerahan -->
    <?php if (!empty($pesan)): ?>

        <div class="alert
            <?= $penyewaan['status_penyewaan'] === 'Aktif'
                ? 'alert-success'
                : 'alert-warning' ?>">

            <i class="bi bi-info-circle me-2"></i>

            <?= $escape($pesan) ?>

        </div>

    <?php endif; ?>

    <!-- Informasi transaksi -->
    <div class="row g-4 mb-4">

        <!-- Informasi penyewaan -->
        <div class="col-lg-8">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-calendar-check
                                  text-success me-2"></i>

                        Informasi Penyewaan

                    </h5>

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
                                Status Penyewaan
                            </small>

                            <div>

                                <span class="badge
                                    <?= $penyewaan['status_penyewaan'] === 'Aktif'
                                        ? 'bg-success'
                                        : 'bg-primary' ?>">

                                    <?= $escape(
                                        $penyewaan['status_penyewaan']
                                    ) ?>

                                </span>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Nama Pelanggan
                            </small>

                            <div class="fw-semibold">

                                <?= $escape(
                                    $penyewaan['nama_pelanggan']
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Nomor Telepon
                            </small>

                            <div class="fw-semibold">

                                <?= $escape(
                                    $penyewaan['telepon_pelanggan']
                                    ?? '-'
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Tanggal Mulai
                            </small>

                            <div class="fw-semibold">

                                <?= $formatTanggal(
                                    $penyewaan['tanggal_mulai']
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Tanggal Selesai
                            </small>

                            <div class="fw-semibold">

                                <?= $formatTanggal(
                                    $penyewaan['tanggal_selesai']
                                ) ?>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

        <!-- Informasi pembayaran -->
        <div class="col-lg-4">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-3">

                        <i class="bi bi-credit-card
                                  text-success me-2"></i>

                        Pembayaran

                    </h5>

                    <small class="text-muted">
                        Pembayaran Sewa
                    </small>

                    <h3 class="fw-bold text-success mt-1">

                        <?= $formatRupiah(
                            $pembayaran['jumlah_pembayaran']
                        ) ?>

                    </h3>

                    <span class="badge bg-success">

                        <i class="bi bi-check-circle me-1"></i>

                        Terverifikasi

                    </span>

                    <hr>

                    <div class="d-flex
                                justify-content-between mb-2">

                        <span class="text-muted">
                            Kebutuhan Unit
                        </span>

                        <strong>

                            <?= (int) $totalUnit ?> unit

                        </strong>

                    </div>

                    <div class="d-flex
                                justify-content-between mb-2">

                        <span class="text-muted">
                            Dialokasikan
                        </span>

                        <strong>

                            <?= (int) $totalDialokasikan ?> unit

                        </strong>

                    </div>

                    <div class="d-flex
                                justify-content-between">

                        <span class="text-muted">
                            Diserahkan
                        </span>

                        <strong>

                            <?= (int) $totalDiserahkan ?> unit

                        </strong>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Detail peralatan sewa -->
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

                            <th>Nama Peralatan</th>
                            <th>Kategori</th>
                            <th>Kebutuhan</th>
                            <th>Dialokasikan</th>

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
                                            $item['merek'] ?? '-'
                                        ) ?>

                                    </small>

                                </td>

                                <td>

                                    <?= $escape(
                                        $item['nama_kategori']
                                    ) ?>

                                </td>

                                <td>

                                    <?= (int) $item['jumlah'] ?>
                                    unit

                                </td>

                                <td>

                                    <?= (int) $item['jumlah_dialokasikan'] ?>
                                    unit

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <?php if (
                $totalDialokasikan < $totalUnit
                && $penyewaan['status_penyewaan'] === 'Dikonfirmasi'
            ): ?>

                <a
                    href="index.php?page=alokasi-unit-detail&id=<?= $idPenyewaan ?>"
                    class="btn btn-outline-success"
                >

                    Lengkapi Alokasi Unit

                    <i class="bi bi-arrow-right ms-2"></i>

                </a>

            <?php endif; ?>

        </div>

    </div>

    <!-- Daftar unit inventaris -->
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-4">

                <i class="bi bi-box-seam
                          text-success me-2"></i>

                Unit Inventaris

            </h5>

            <?php if (empty($daftarAlokasi)): ?>

                <div class="text-center text-muted py-4">

                    Belum ada unit yang dialokasikan.

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>Kode Unit</th>
                                <th>Peralatan</th>
                                <th>Kondisi Unit</th>
                                <th>Status Alokasi</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $daftarAlokasi as $alokasi
                            ): ?>

                                <tr>

                                    <td class="fw-semibold">

                                        <?= $escape(
                                            $alokasi['kode_unit']
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= $escape(
                                            $alokasi['nama_peralatan']
                                        ) ?>

                                    </td>

                                    <td>

                                        <span class="badge bg-<?= $escape(
                                            $warnaKondisi[
                                                $alokasi['kondisi_unit']
                                            ] ?? 'secondary'
                                        ) ?>">

                                            <?= $escape(
                                                $alokasi['kondisi_unit']
                                            ) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <span class="badge bg-<?= $escape(
                                            $warnaAlokasi[
                                                $alokasi['status_alokasi']
                                            ] ?? 'secondary'
                                        ) ?>">

                                            <?= $escape(
                                                $alokasi['status_alokasi']
                                            ) ?>

                                        </span>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

    <!-- Form pemeriksaan -->
    <?php if ($bolehPenyerahan): ?>

        <form
            action="index.php?page=penyerahan-store"
            method="POST"
            enctype="multipart/form-data"
            onsubmit="return confirm(
                'Pastikan seluruh unit telah diperiksa. Lanjutkan penyerahan?'
            );"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= $escape(Session::csrfToken()) ?>"
            >

            <input
                type="hidden"
                name="id_penyewaan"
                value="<?= $idPenyewaan ?>"
            >

            <!-- Judul pemeriksaan -->
            <div class="mb-3">

                <h5 class="fw-bold">

                    <i class="bi bi-clipboard-check
                              text-success me-2"></i>

                    Pemeriksaan Sebelum Penyerahan

                </h5>

                <p class="text-muted small">

                    Catat kondisi aktual setiap unit.
                    Unit rusak berat tidak dapat diserahkan.

                </p>

            </div>

            <?php foreach (
                $daftarAlokasi as $alokasi
            ): ?>

                <?php

                if (
                    $alokasi['status_alokasi']
                    !== 'Dipesan'
                ) {
                    continue;
                }

                $idAlokasi = (int) $alokasi['id_alokasi'];

                $inputLama =
                    $pemeriksaanLama[$idAlokasi] ?? [];

                $keyError =
                    'pemeriksaan_' . $idAlokasi;

                ?>

                <div class="card border-0 shadow-sm mb-3">

                    <div class="card-body p-4">

                        <!-- Identitas unit -->
                        <div class="d-flex flex-wrap
                                    justify-content-between
                                    align-items-center mb-3">

                            <div>

                                <h6 class="fw-bold mb-1">

                                    <?= $escape(
                                        $alokasi['nama_peralatan']
                                    ) ?>

                                </h6>

                                <span class="text-success fw-semibold">

                                    <?= $escape(
                                        $alokasi['kode_unit']
                                    ) ?>

                                </span>

                            </div>

                            <div>

                                <small class="text-muted">
                                    Kondisi sebelumnya:
                                </small>

                                <span class="badge bg-<?= $escape(
                                    $warnaKondisi[
                                        $alokasi['kondisi_unit']
                                    ] ?? 'secondary'
                                ) ?>">

                                    <?= $escape(
                                        $alokasi['kondisi_unit']
                                    ) ?>

                                </span>

                            </div>

                        </div>

                        <!-- Kesalahan pemeriksaan unit -->
                        <?php if (!empty($errors[$keyError])): ?>

                            <div class="alert alert-danger">

                                <?= $escape(
                                    $errors[$keyError]
                                ) ?>

                            </div>

                        <?php endif; ?>

                        <div class="row g-3">

                            <!-- Hasil kondisi -->
                            <div class="col-md-6">

                                <label
                                    for="kondisi_<?= $idAlokasi ?>"
                                    class="form-label fw-semibold"
                                >

                                    Hasil Pemeriksaan

                                    <span class="text-danger">*</span>

                                </label>

                                <select
                                    name="pemeriksaan[<?= $idAlokasi ?>][hasil_kondisi]"
                                    id="kondisi_<?= $idAlokasi ?>"
                                    class="form-select"
                                    required
                                >

                                    <option value="">
                                        Pilih kondisi unit
                                    </option>

                                    <?php foreach (
                                        $daftarKondisi as $kondisi
                                    ): ?>

                                        <option
                                            value="<?= $escape($kondisi) ?>"
                                            <?= ($inputLama['hasil_kondisi'] ?? '')
                                                === $kondisi
                                                ? 'selected'
                                                : '' ?>
                                        >

                                            <?= $escape($kondisi) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <!-- Foto pemeriksaan -->
                            <div class="col-md-6">

                                <label
                                    for="foto_<?= $idAlokasi ?>"
                                    class="form-label fw-semibold"
                                >

                                    Foto Bukti Pemeriksaan

                                </label>

                                <input
                                    type="file"
                                    name="foto[<?= $idAlokasi ?>]"
                                    id="foto_<?= $idAlokasi ?>"
                                    class="form-control"
                                    accept="image/jpeg,image/png,image/webp"
                                >

                                <div class="form-text">

                                    JPG, PNG, WEBP.
                                    Maksimal 5 MB per foto.

                                </div>

                            </div>

                            <!-- Catatan pemeriksaan -->
                            <div class="col-12">

                                <label
                                    for="catatan_<?= $idAlokasi ?>"
                                    class="form-label fw-semibold"
                                >

                                    Catatan Pemeriksaan

                                </label>

                                <textarea
                                    name="pemeriksaan[<?= $idAlokasi ?>][catatan_pemeriksaan]"
                                    id="catatan_<?= $idAlokasi ?>"
                                    class="form-control"
                                    rows="3"
                                    maxlength="1000"
                                    placeholder="Tuliskan catatan kondisi fisik jika diperlukan..."
                                ><?= $escape(
                                    $inputLama['catatan_pemeriksaan']
                                    ?? ''
                                ) ?></textarea>

                                <div class="form-text">

                                    Maksimal 1000 karakter.

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

            <!-- Konfirmasi penyerahan -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <div class="alert alert-warning">

                        <i class="bi bi-info-circle me-2"></i>

                        Setelah penyerahan berhasil,
                        status penyewaan akan menjadi Aktif.

                    </div>

                    <div class="d-flex
                                justify-content-end
                                flex-wrap gap-2">

                        <a
                            href="index.php?page=penyerahan"
                            class="btn btn-outline-secondary"
                        >

                            Batal

                        </a>

                        <button
                            type="submit"
                            class="btn btn-success"
                        >

                            <i class="bi bi-check-circle me-2"></i>

                            Serahkan Peralatan

                        </button>

                    </div>

                </div>

            </div>

        </form>

    <?php endif; ?>

    <!-- Riwayat pemeriksaan -->
    <?php if (!empty($daftarPemeriksaan)): ?>

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-4">

                    <i class="bi bi-clock-history
                              text-success me-2"></i>

                    Hasil Pemeriksaan Sebelum Penyerahan

                </h5>

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>Unit</th>
                                <th>Hasil Kondisi</th>
                                <th>Catatan</th>
                                <th>Petugas</th>
                                <th>Waktu Pemeriksaan</th>
                                <th>Foto</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $daftarPemeriksaan as $item
                            ): ?>

                                <tr>

                                    <td>

                                        <div class="fw-semibold">

                                            <?= $escape(
                                                $item['kode_unit']
                                            ) ?>

                                        </div>

                                        <small class="text-muted">

                                            <?= $escape(
                                                $item['nama_peralatan']
                                            ) ?>

                                        </small>

                                    </td>

                                    <td>

                                        <span class="badge bg-<?= $escape(
                                            $warnaKondisi[
                                                $item['hasil_kondisi']
                                            ] ?? 'secondary'
                                        ) ?>">

                                            <?= $escape(
                                                $item['hasil_kondisi']
                                            ) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <?= nl2br(
                                            $escape(
                                                $item['catatan_pemeriksaan']
                                                ?? '-'
                                            )
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= $escape(
                                            $item['nama_petugas_pemeriksa']
                                        ) ?>

                                    </td>

                                    <td class="text-nowrap">

                                        <?= date(
                                            'd/m/Y H:i',
                                            strtotime(
                                                $item['tanggal_pemeriksaan']
                                            )
                                        ) ?>

                                    </td>

                                    <td>

                                        <?php if (
                                            !empty(
                                                $item['lokasi_foto_bukti']
                                            )
                                        ): ?>

                                            <a
                                                href="index.php?page=penyerahan-foto&id=<?= (int) $item['id_pemeriksaan'] ?>"
                                                class="btn btn-sm btn-outline-success"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >

                                                <i class="bi bi-image me-1"></i>

                                                Lihat Foto

                                            </a>

                                        <?php else: ?>

                                            <span class="text-muted">

                                                Tidak ada foto

                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>