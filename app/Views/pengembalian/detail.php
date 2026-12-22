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

$formatWaktu = static fn($value): string =>
    !empty($value)
        ? date('d/m/Y H:i', strtotime($value))
        : '-';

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

$warnaPenyewaan = [
    'Aktif' => 'success',
    'Dikembalikan' => 'info text-dark',
    'Selesai' => 'secondary'
];

$idPenyewaan = (int) $penyewaan['id_penyewaan'];

$pengembalianLama = $old['pengembalian'] ?? [];

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap
                justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">
                Detail Pengembalian Peralatan
            </h4>

            <p class="text-muted mb-0">
                Catat pengembalian dan kondisi aktual
                setiap unit inventaris.
            </p>

        </div>

        <a
            href="index.php?page=pengembalian"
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

    <?php if (!empty($errors['pengembalian'])): ?>

        <div class="alert alert-danger">

            <?= $escape($errors['pengembalian']) ?>

        </div>

    <?php endif; ?>

    <!-- Informasi kelayakan pengembalian -->
    <?php if (!empty($pesan)): ?>

        <div class="alert
            <?= $penyewaan['status_penyewaan'] === 'Aktif'
                ? 'alert-warning'
                : 'alert-info' ?>">

            <i class="bi bi-info-circle me-2"></i>

            <?= $escape($pesan) ?>

        </div>

    <?php endif; ?>

    <!-- Informasi penyewaan -->
    <div class="row g-4 mb-4">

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

                                <span class="badge bg-<?= $escape(
                                    $warnaPenyewaan[
                                        $penyewaan['status_penyewaan']
                                    ] ?? 'secondary'
                                ) ?>">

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
                                Batas Pengembalian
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

        <!-- Ringkasan pengembalian -->
        <div class="col-lg-4">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-3">

                        <i class="bi bi-clock-history
                                  text-success me-2"></i>

                        Ringkasan Pengembalian

                    </h5>

                    <small class="text-muted">

                        <?= $penyewaan['status_penyewaan']
                            === 'Aktif'
                            ? 'Tanggal Hari Ini'
                            : 'Tanggal Pengembalian Terakhir' ?>

                    </small>

                    <div class="fw-semibold mb-3">

                        <?= $formatTanggal(
                            $tanggalPengembalian
                        ) ?>

                    </div>

                    <small class="text-muted">
                        Keterlambatan
                    </small>

                    <h3 class="fw-bold
                        <?= $jumlahHariTerlambat > 0
                            ? 'text-danger'
                            : 'text-success' ?>">

                        <?= (int) $jumlahHariTerlambat ?>
                        hari

                    </h3>

                    <hr>

                    <div class="d-flex
                                justify-content-between mb-2">

                        <span>Total Unit</span>

                        <strong>
                            <?= (int) $totalUnit ?>
                        </strong>

                    </div>

                    <div class="d-flex
                                justify-content-between mb-2">

                        <span>Belum Kembali</span>

                        <strong>
                            <?= (int) $totalDiserahkan ?>
                        </strong>

                    </div>

                    <div class="d-flex
                                justify-content-between mb-2">

                        <span>Dikembalikan</span>

                        <strong class="text-success">

                            <?= (int) $totalDikembalikan ?>

                        </strong>

                    </div>

                    <div class="d-flex
                                justify-content-between">

                        <span>Hilang</span>

                        <strong class="text-danger">

                            <?= (int) $totalHilang ?>

                        </strong>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Informasi keterlambatan -->
    <?php if ($jumlahHariTerlambat > 0): ?>

        <div class="alert alert-warning mb-4">

            <i class="bi bi-exclamation-triangle me-2"></i>

            Penyewaan mengalami keterlambatan selama

            <strong>

                <?= (int) $jumlahHariTerlambat ?> hari.

            </strong>

            Data keterlambatan akan digunakan
            dalam proses pengelolaan denda.

        </div>

    <?php endif; ?>

    <!-- Rincian peralatan -->
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">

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
                            <th>Jumlah Disewa</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach (
                            $detailPeralatan as $item
                        ): ?>

                            <tr>

                                <td class="fw-semibold">

                                    <?= $escape(
                                        $item['nama_peralatan']
                                    ) ?>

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

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <!-- Form pengembalian -->
    <?php if ($bolehPengembalian): ?>

        <form
            action="index.php?page=pengembalian-store"
            method="POST"
            enctype="multipart/form-data"
            onsubmit="return confirm(
                'Pastikan seluruh data pengembalian sudah benar. Lanjutkan?'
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

            <h5 class="fw-bold mb-3">

                <i class="bi bi-clipboard-check
                          text-success me-2"></i>

                Pemeriksaan Setelah Pengembalian

            </h5>

            <?php foreach (
                $daftarAlokasi as $alokasi
            ): ?>

                <?php

                if (
                    $alokasi['status_alokasi']
                    !== 'Diserahkan'
                ) {
                    continue;
                }

                $idAlokasi = (int) $alokasi['id_alokasi'];

                $sebelum =
                    $pemeriksaanSebelum[$idAlokasi] ?? [];

                $inputLama =
                    $pengembalianLama[$idAlokasi] ?? [];

                $keyError =
                    'pengembalian_' . $idAlokasi;

                ?>

                <div class="card border-0 shadow-sm
                            mb-3 pengembalian-unit">

                    <div class="card-body p-4">

                        <!-- Identitas unit -->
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

                        <!-- Informasi kondisi sebelum penyerahan -->
                        <div class="bg-light rounded p-3 mt-3 mb-3">

                            <small class="text-muted">

                                Kondisi Sebelum Penyerahan

                            </small>

                            <div class="mt-1">

                                <span class="badge bg-<?= $escape(
                                    $warnaKondisi[
                                        $sebelum['hasil_kondisi'] ?? ''
                                    ] ?? 'secondary'
                                ) ?>">

                                    <?= $escape(
                                        $sebelum['hasil_kondisi']
                                        ?? '-'
                                    ) ?>

                                </span>

                            </div>

                            <p class="small text-muted mt-2 mb-2">

                                <?= nl2br(
                                    $escape(
                                        $sebelum['catatan_pemeriksaan']
                                        ?? '-'
                                    )
                                ) ?>

                            </p>

                            <?php if (
                                !empty(
                                    $sebelum['lokasi_foto_bukti']
                                )
                            ): ?>

                                <a
                                    href="index.php?page=pengembalian-foto&id=<?= (int) $sebelum['id_pemeriksaan'] ?>"
                                    class="btn btn-sm btn-outline-success"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >

                                    <i class="bi bi-image me-1"></i>

                                    Lihat Foto Sebelum Penyerahan

                                </a>

                            <?php endif; ?>

                        </div>

                        <!-- Kesalahan pengembalian unit -->
                        <?php if (!empty($errors[$keyError])): ?>

                            <div class="alert alert-danger">

                                <?= $escape($errors[$keyError]) ?>

                            </div>

                        <?php endif; ?>

                        <div class="row g-3">

                            <!-- Status pengembalian -->
                            <div class="col-md-6">

                                <label
                                    for="status_<?= $idAlokasi ?>"
                                    class="form-label fw-semibold"
                                >

                                    Status Pengembalian
                                    <span class="text-danger">*</span>

                                </label>

                                <select
                                    name="pengembalian[<?= $idAlokasi ?>][status_pengembalian]"
                                    id="status_<?= $idAlokasi ?>"
                                    class="form-select status-pengembalian"
                                    required
                                >
                                    <option
                                        value="Belum Dikembalikan"
                                        <?= ($inputLama['status_pengembalian']
                                            ?? 'Belum Dikembalikan')
                                            === 'Belum Dikembalikan'
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        Belum Dikembalikan
                                    </option>

                                    <option
                                        value="Dikembalikan"
                                        <?= ($inputLama['status_pengembalian'] ?? '')
                                            === 'Dikembalikan'
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        Dikembalikan
                                    </option>

                                    <option
                                        value="Hilang"
                                        <?= ($inputLama['status_pengembalian'] ?? '')
                                            === 'Hilang'
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        Hilang
                                    </option>

                                </select>

                            </div>

                            <!-- Kondisi setelah pengembalian -->
                            <div class="col-md-6 kondisi-wrapper">

                                <label
                                    for="kondisi_<?= $idAlokasi ?>"
                                    class="form-label fw-semibold"
                                >

                                    Kondisi Setelah Pengembalian

                                    <span class="text-danger">*</span>

                                </label>

                                <select
                                    name="pengembalian[<?= $idAlokasi ?>][hasil_kondisi]"
                                    id="kondisi_<?= $idAlokasi ?>"
                                    class="form-select kondisi-pengembalian"
                                >

                                    <option value="">
                                        Pilih kondisi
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
                            <div class="col-12 foto-wrapper">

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
                                    class="form-control foto-pengembalian"
                                    accept="image/jpeg,image/png,image/webp"
                                >

                                <div class="form-text">

                                    JPG, PNG, WEBP.
                                    Maksimal 5 MB per foto.

                                </div>

                            </div>

                            <!-- Catatan unit -->
                            <div class="col-12">

                                <label
                                    for="catatan_<?= $idAlokasi ?>"
                                    class="form-label fw-semibold catatan-label"
                                >

                                    Catatan Pemeriksaan

                                </label>

                                <textarea
                                    name="pengembalian[<?= $idAlokasi ?>][catatan]"
                                    id="catatan_<?= $idAlokasi ?>"
                                    class="form-control catatan-unit"
                                    rows="3"
                                    maxlength="1000"
                                ><?= $escape(
                                    $inputLama['catatan'] ?? ''
                                ) ?></textarea>

                                <div class="form-text">

                                    Maksimal 1000 karakter.

                                </div>

                            </div>

                            <!-- Informasi kehilangan -->
                            <div class="col-12 pesan-hilang d-none">

                                <div class="alert alert-warning mb-0">

                                    <i class="bi bi-exclamation-triangle
                                              me-2"></i>

                                    Unit hilang tidak menjalani
                                    pemeriksaan fisik.
                                    Catatan kehilangan wajib diisi.

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

            <!-- Catatan umum -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <label
                        for="catatan"
                        class="form-label fw-semibold"
                    >

                        Catatan Umum Pengembalian

                    </label>

                    <textarea
                        name="catatan"
                        id="catatan"
                        class="form-control"
                        rows="3"
                        maxlength="1000"
                        placeholder="Tambahkan catatan umum jika diperlukan..."
                    ><?= $escape($old['catatan'] ?? '') ?></textarea>

                    <?php if (!empty($errors['catatan'])): ?>

                        <div class="text-danger small mt-2">

                            <?= $escape($errors['catatan']) ?>

                        </div>

                    <?php endif; ?>

                    <hr>

                    <div class="alert alert-warning">

                        <i class="bi bi-info-circle me-2"></i>

                        Pastikan unit yang dikembalikan sudah diperiksa.
                        Pilih Belum Dikembalikan untuk unit yang masih dipinjam.

                    </div>

                    <div class="d-flex
                                justify-content-end
                                flex-wrap gap-2">

                        <a
                            href="index.php?page=pengembalian"
                            class="btn btn-outline-secondary"
                        >

                            Batal

                        </a>

                        <button
                            type="submit"
                            class="btn btn-success"
                        >

                            <i class="bi bi-check-circle me-2"></i>

                            Simpan Pengembalian

                        </button>

                    </div>

                </div>

            </div>

        </form>

    <?php endif; ?>

    <!-- Riwayat transaksi pengembalian -->
    <?php if (!empty($riwayatPengembalian)): ?>

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-3">

                    <i class="bi bi-clock-history
                              text-success me-2"></i>

                    Riwayat Pengembalian

                </h5>

                <?php foreach (
                    $riwayatPengembalian as $item
                ): ?>

                    <div class="bg-light rounded p-3 mb-3">

                        <div class="fw-semibold text-success">

                            <?= $escape(
                                $item['kode_pengembalian']
                            ) ?>

                        </div>

                        <small class="text-muted">

                            <?= $formatWaktu(
                                $item['tanggal_pengembalian']
                            ) ?>

                        </small>

                        <div class="mt-2">

                            Petugas:

                            <?= $escape(
                                $item['nama_petugas_penerima']
                            ) ?>

                        </div>

                        <div class="mt-2">

                            Catatan:

                            <?= nl2br(
                                $escape($item['catatan'] ?? '-')
                            ) ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    <?php endif; ?>

    <!-- Hasil pemeriksaan pengembalian -->
    <?php if (!empty($detailPengembalian)): ?>

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-4">

                    <i class="bi bi-clipboard-check
                              text-success me-2"></i>

                    Hasil Pengembalian Peralatan

                </h5>

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>Unit</th>
                                <th>Tanggal Pengembalian</th>
                                <th>Status</th>
                                <th>Kondisi Sebelum</th>
                                <th>Kondisi Setelah</th>
                                <th>Catatan</th>
                                <th>Foto</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $detailPengembalian as $item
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

                                        <div class="fw-semibold">

                                            <?= $formatWaktu(
                                                $item['tanggal_pengembalian']
                                            ) ?>

                                        </div>

                                        <small class="text-muted">

                                            <?= $escape(
                                                $item['kode_pengembalian']
                                            ) ?>

                                        </small>

                                    </td>

                                    <td>

                                        <span class="badge
                                            <?= $item['status_pengembalian']
                                                === 'Hilang'
                                                ? 'bg-danger'
                                                : 'bg-success' ?>">

                                            <?= $escape(
                                                $item['status_pengembalian']
                                            ) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <?= $escape(
                                            $item['kondisi_sebelum']
                                            ?? '-'
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= $escape(
                                            $item['kondisi_setelah']
                                            ?? '-'
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= nl2br(
                                            $escape(
                                                $item['catatan_setelah']
                                                ?? $item['catatan']
                                                ?? '-'
                                            )
                                        ) ?>

                                    </td>

                                    <td>

                                        <?php if (
                                            !empty(
                                                $item['foto_setelah']
                                            )
                                        ): ?>

                                            <a
                                                href="index.php?page=pengembalian-foto&id=<?= (int) $item['id_pemeriksaan_setelah'] ?>"
                                                class="btn btn-sm btn-outline-success"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >

                                                <i class="bi bi-image me-1">
                                                </i>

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

<!-- Pengaturan formulir berdasarkan status unit -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    const daftarUnit = document.querySelectorAll(
        '.pengembalian-unit'
    );

    daftarUnit.forEach(function (unit) {

        const status = unit.querySelector(
            '.status-pengembalian'
        );

        const kondisi = unit.querySelector(
            '.kondisi-pengembalian'
        );

        const foto = unit.querySelector(
            '.foto-pengembalian'
        );

        const catatan = unit.querySelector(
            '.catatan-unit'
        );

        const labelCatatan = unit.querySelector(
            '.catatan-label'
        );

        const kondisiWrapper = unit.querySelector(
            '.kondisi-wrapper'
        );

        const fotoWrapper = unit.querySelector(
            '.foto-wrapper'
        );

        const pesanHilang = unit.querySelector(
            '.pesan-hilang'
        );

        function perbaruiForm() {

            const hilang =
                status.value === 'Hilang';

            const kembali =
                status.value === 'Dikembalikan';

            const belumKembali =
                !hilang && !kembali;

            const catatanWrapper =
                catatan.closest('.col-12');

            // Menampilkan pemeriksaan hanya
            // untuk unit yang dikembalikan.
            kondisiWrapper.classList.toggle(
                'd-none',
                !kembali
            );

            fotoWrapper.classList.toggle(
                'd-none',
                !kembali
            );

            // Menampilkan catatan hanya untuk
            // unit yang dikembalikan atau hilang.
            catatanWrapper.classList.toggle(
                'd-none',
                belumKembali
            );

            pesanHilang.classList.toggle(
                'd-none',
                !hilang
            );

            // Mengatur validasi formulir.
            kondisi.disabled = !kembali;

            kondisi.required = kembali;

            foto.disabled = !kembali;

            catatan.disabled = belumKembali;

            catatan.required = hilang;

            // Menghapus foto jika unit tidak
            // sedang dikembalikan.
            if (!kembali) {
                foto.value = '';
            }

            if (hilang) {

                labelCatatan.textContent =
                    'Catatan Kehilangan (Wajib)';

            } else {

                labelCatatan.textContent =
                    'Catatan Pemeriksaan';
            }
        }

        status.addEventListener(
            'change',
            perbaruiForm
        );

        perbaruiForm();

    });

});
</script>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>