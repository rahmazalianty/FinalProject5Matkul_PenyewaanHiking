<?php

require __DIR__ . '/../layouts/header.php';

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$rupiah = static function ($value): string {
    return 'Rp' . number_format(
        (float) $value,
        0,
        ',',
        '.'
    );
};

$foto = (string) (
    $peralatan['lokasi_foto'] ?? ''
);

$fotoValid =
    preg_match(
        '/\Auploads\/peralatan\/[a-f0-9]{32}\.(jpg|png|webp)\z/',
        $foto
    ) === 1
    && is_file(
        __DIR__ . '/../../../public/' . $foto
    );

?>

<main class="bg-light min-vh-100">

    <!-- Judul halaman -->
    <section
        class="text-white py-4"
        style="background: linear-gradient(
            135deg,
            #234D35,
            #3F7250
        );"
    >

        <div class="container">

            <nav aria-label="breadcrumb">

                <ol class="breadcrumb mb-2">

                    <li class="breadcrumb-item">

                        <a
                            href="index.php?page=home"
                            class="text-white text-decoration-none"
                        >
                            Beranda
                        </a>

                    </li>

                    <li class="breadcrumb-item">

                        <a
                            href="index.php?page=katalog"
                            class="text-white text-decoration-none"
                        >
                            Katalog
                        </a>

                    </li>

                    <li
                        class="breadcrumb-item active text-white"
                        aria-current="page"
                    >
                        Detail Peralatan
                    </li>

                </ol>

            </nav>

            <h1 class="h3 fw-bold mb-0">
                Detail Peralatan
            </h1>

        </div>

    </section>

    <section class="container py-5">

        <a
            href="index.php?page=katalog"
            class="btn btn-outline-secondary mb-4"
        >
            <i class="bi bi-arrow-left me-1"></i>
            Kembali ke Katalog
        </a>

        <div class="row g-4">

            <!-- Informasi peralatan -->
            <div class="col-lg-7">

                <div class="card border-0 shadow-sm overflow-hidden">

                    <!-- Foto peralatan -->
                    <?php if ($fotoValid): ?>

                        <img
                            src="<?= $escape($foto) ?>"
                            alt="<?= $escape($peralatan['nama_peralatan']) ?>"
                            class="card-img-top"
                            style="height: 350px;
                                   object-fit: contain;
                                   background-color: #F6F5EF;"
                        >

                    <?php else: ?>

                        <div
                            class="d-flex align-items-center
                                   justify-content-center"
                            style="height: 350px;
                                   background-color: #E8EFE9;
                                   color: #3F7250;"
                        >

                            <i
                                class="bi bi-backpack"
                                style="font-size: 90px;"
                            ></i>

                        </div>

                    <?php endif; ?>

                    <div class="card-body p-4">

                        <span class="badge bg-success-subtle text-success mb-3">

                            <?= $escape(
                                $peralatan['nama_kategori']
                            ) ?>

                        </span>

                        <h2 class="h3 fw-bold mb-2">

                            <?= $escape(
                                $peralatan['nama_peralatan']
                            ) ?>

                        </h2>

                        <p class="text-muted mb-4">

                            Merek:

                            <?= $escape(
                                !empty($peralatan['merek'])
                                    ? $peralatan['merek']
                                    : '-'
                            ) ?>

                        </p>

                        <div class="row g-3 mb-4">

                            <!-- Harga sewa -->
                            <div class="col-md-6">

                                <div class="border rounded p-3 h-100">

                                    <p class="text-muted small mb-1">
                                        Harga Sewa per Hari
                                    </p>

                                    <p class="text-success fw-bold fs-4 mb-0">

                                        <?= $rupiah(
                                            $peralatan['harga_sewa_per_hari']
                                        ) ?>

                                    </p>

                                </div>

                            </div>

                            <!-- Tarif denda -->
                            <div class="col-md-6">

                                <div class="border rounded p-3 h-100">

                                    <p class="text-muted small mb-1">
                                        Denda Keterlambatan per Hari
                                    </p>

                                    <p class="fw-bold fs-4 mb-0">

                                        <?= $rupiah(
                                            $peralatan['denda_per_hari']
                                        ) ?>

                                    </p>

                                </div>

                            </div>

                        </div>

                        <hr>

                        <!-- Deskripsi -->
                        <h3 class="h5 fw-bold mb-3">
                            <i class="bi bi-info-circle me-2"></i>
                            Deskripsi Peralatan
                        </h3>

                        <p class="text-muted">

                            <?= nl2br(
                                $escape(
                                    !empty($peralatan['deskripsi'])
                                        ? $peralatan['deskripsi']
                                        : 'Deskripsi belum tersedia.'
                                )
                            ) ?>

                        </p>

                        <hr>

                        <!-- Spesifikasi -->
                        <h3 class="h5 fw-bold mb-3">
                            <i class="bi bi-list-check me-2"></i>
                            Spesifikasi Peralatan
                        </h3>

                        <p class="text-muted mb-0">

                            <?= nl2br(
                                $escape(
                                    !empty($peralatan['spesifikasi'])
                                        ? $peralatan['spesifikasi']
                                        : 'Spesifikasi belum tersedia.'
                                )
                            ) ?>

                        </p>

                    </div>

                </div>

            </div>

            <!-- Form pengecekan ketersediaan -->
            <div class="col-lg-5">

                <div class="card border-0 shadow-sm">

                    <div
                        class="card-header text-white p-3"
                        style="background-color: #234D35;"
                    >

                        <h2 class="h5 fw-bold mb-0">

                            <i class="bi bi-calendar-check me-2"></i>

                            Cek Ketersediaan

                        </h2>

                    </div>

                    <div class="card-body p-4">

                        <p class="text-muted small">

                            Tentukan periode penyewaan
                            dan jumlah peralatan yang
                            Anda butuhkan.

                        </p>

                        <form
                            action="index.php"
                            method="GET"
                        >

                            <input
                                type="hidden"
                                name="page"
                                value="katalog-detail"
                            >

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int) $peralatan['id_peralatan'] ?>"
                            >

                            <input
                                type="hidden"
                                name="cek"
                                value="1"
                            >

                            <!-- Tanggal mulai -->
                            <div class="mb-3">

                                <label
                                    for="tanggal_mulai"
                                    class="form-label fw-semibold"
                                >
                                    Tanggal Mulai
                                </label>

                                <input
                                    type="date"
                                    class="form-control <?= isset($errors['tanggal_mulai'])
                                        ? 'is-invalid'
                                        : '' ?>"
                                    id="tanggal_mulai"
                                    name="tanggal_mulai"
                                    min="<?= date('Y-m-d') ?>"
                                    value="<?= $escape($tanggalMulai) ?>"
                                    required
                                >

                                <?php if (isset($errors['tanggal_mulai'])): ?>

                                    <div class="invalid-feedback">

                                        <?= $escape(
                                            $errors['tanggal_mulai']
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <!-- Tanggal selesai -->
                            <div class="mb-3">

                                <label
                                    for="tanggal_selesai"
                                    class="form-label fw-semibold"
                                >
                                    Tanggal Selesai
                                </label>

                                <input
                                    type="date"
                                    class="form-control <?= isset($errors['tanggal_selesai'])
                                        ? 'is-invalid'
                                        : '' ?>"
                                    id="tanggal_selesai"
                                    name="tanggal_selesai"
                                    min="<?= date('Y-m-d') ?>"
                                    value="<?= $escape($tanggalSelesai) ?>"
                                    required
                                >

                                <?php if (isset($errors['tanggal_selesai'])): ?>

                                    <div class="invalid-feedback">

                                        <?= $escape(
                                            $errors['tanggal_selesai']
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <!-- Jumlah unit -->
                            <div class="mb-3">

                                <label
                                    for="jumlah"
                                    class="form-label fw-semibold"
                                >
                                    Jumlah Unit
                                </label>

                                <div class="input-group">

                                    <input
                                        type="number"
                                        class="form-control <?= isset($errors['jumlah'])
                                            ? 'is-invalid'
                                            : '' ?>"
                                        id="jumlah"
                                        name="jumlah"
                                        min="1"
                                        max="2147483647"
                                        step="1"
                                        value="<?= $escape($jumlah) ?>"
                                        required
                                    >

                                    <span class="input-group-text">
                                        Unit
                                    </span>

                                    <?php if (isset($errors['jumlah'])): ?>

                                        <div class="invalid-feedback">

                                            <?= $escape(
                                                $errors['jumlah']
                                            ) ?>

                                        </div>

                                    <?php endif; ?>

                                </div>

                            </div>

                            <button
                                type="submit"
                                class="btn btn-success w-100"
                            >

                                <i class="bi bi-search me-1"></i>

                                Periksa Ketersediaan

                            </button>

                        </form>

                        <!-- Informasi awal -->
                        <?php if (
                            $hasilKetersediaan === null
                            && empty($errors)
                        ): ?>

                            <div class="alert alert-light border mt-4 mb-0 small">

                                <i class="bi bi-info-circle me-1"></i>

                                Ketersediaan peralatan akan
                                ditampilkan setelah Anda
                                memilih periode penyewaan
                                dan melakukan pemeriksaan.

                            </div>

                        <?php endif; ?>

                        <!-- Hasil pemeriksaan -->
                        <?php if ($hasilKetersediaan !== null): ?>

                            <hr class="my-4">

                            <?php if (
                                $hasilKetersediaan['success'] === false
                            ): ?>

                                <!-- Pemeriksaan gagal -->
                                <div class="alert alert-warning mb-0">

                                    <h3 class="h6 fw-bold">

                                        <i class="bi bi-exclamation-triangle me-1"></i>

                                        Pemeriksaan Belum Berhasil

                                    </h3>

                                    <p class="small mb-0">

                                        <?= $escape(
                                            $hasilKetersediaan['message']
                                        ) ?>

                                    </p>

                                </div>

                            <?php else: ?>

                                <!-- Pemeriksaan berhasil -->
                                <?php if (
                                    $hasilKetersediaan['tersedia']
                                ): ?>

                                    <div class="alert alert-success">

                                        <h3 class="h6 fw-bold">

                                            <i class="bi bi-check-circle-fill me-1"></i>

                                            Peralatan Tersedia

                                        </h3>

                                        <p class="small mb-0">

                                            Jumlah peralatan
                                            yang Anda butuhkan
                                            tersedia pada periode
                                            yang dipilih.

                                        </p>

                                    </div>

                                <?php else: ?>

                                    <div class="alert alert-danger">

                                        <h3 class="h6 fw-bold">

                                            <i class="bi bi-x-circle-fill me-1"></i>

                                            Peralatan Tidak Mencukupi

                                        </h3>

                                        <p class="small mb-0">

                                            Silakan ubah periode
                                            penyewaan atau
                                            kurangi jumlah unit
                                            yang dibutuhkan.

                                        </p>

                                    </div>

                                <?php endif; ?>

                                <!-- Ringkasan penyewaan -->
                                <h3 class="h6 fw-bold mb-3">
                                    Ringkasan Penyewaan
                                </h3>

                                <div class="d-flex justify-content-between gap-2 mb-2">

                                    <span class="text-muted">
                                        Unit tersedia
                                    </span>

                                    <strong>

                                        <?= (int) $hasilKetersediaan['jumlah_tersedia'] ?>

                                        unit

                                    </strong>

                                </div>

                                <div class="d-flex justify-content-between gap-2 mb-2">

                                    <span class="text-muted">
                                        Jumlah diminta
                                    </span>

                                    <strong>

                                        <?= (int) $hasilKetersediaan['jumlah_diminta'] ?>

                                        unit

                                    </strong>

                                </div>

                                <div class="d-flex justify-content-between gap-2 mb-2">

                                    <span class="text-muted">
                                        Durasi penyewaan
                                    </span>

                                    <strong>

                                        <?= (int) $hasilKetersediaan['durasi_hari'] ?>

                                        hari

                                    </strong>

                                </div>

                                <div class="d-flex justify-content-between gap-2 mb-3">

                                    <span class="text-muted">
                                        Harga per hari
                                    </span>

                                    <strong>

                                        <?= $rupiah(
                                            $hasilKetersediaan['harga_sewa_per_hari']
                                        ) ?>

                                    </strong>

                                </div>

                                <div
                                    class="rounded p-3 mb-3"
                                    style="background-color: #E8EFE9;"
                                >

                                    <p class="small text-muted mb-1">
                                        Estimasi Total Biaya Sewa
                                    </p>

                                    <p class="fs-3 fw-bold text-success mb-1">

                                        <?= $rupiah(
                                            $hasilKetersediaan['estimasi_total_biaya']
                                        ) ?>

                                    </p>

                                    <small class="text-muted">

                                        <?= (int) $hasilKetersediaan['jumlah_diminta'] ?>

                                        unit &times;

                                        <?= (int) $hasilKetersediaan['durasi_hari'] ?>

                                        hari &times;

                                        <?= $rupiah(
                                            $hasilKetersediaan['harga_sewa_per_hari']
                                        ) ?>

                                    </small>

                                </div>

                                <?php if (
                                    $hasilKetersediaan['tersedia']
                                ): ?>

                                    <?php

                                    $urlPengajuan = 'index.php?' . http_build_query([
                                        'page' => 'penyewaan-create',

                                        'id' => is_string($_GET['id'] ?? null)
                                            ? $_GET['id']
                                            : '',

                                        'tanggal_mulai' => is_string($_GET['tanggal_mulai'] ?? null)
                                            ? $_GET['tanggal_mulai']
                                            : date('Y-m-d'),

                                        'tanggal_selesai' => is_string($_GET['tanggal_selesai'] ?? null)
                                            ? $_GET['tanggal_selesai']
                                            : date('Y-m-d'),

                                        'jumlah' => is_string($_GET['jumlah'] ?? null)
                                            ? $_GET['jumlah']
                                            : '1'
                                    ]);

                                    ?>

                                    <a
                                        href="<?= htmlspecialchars($urlPengajuan, ENT_QUOTES, 'UTF-8') ?>"
                                        class="btn btn-success w-100 mt-3"
                                    >

                                        <i class="bi bi-send me-2"></i>

                                        Ajukan Penyewaan

                                    </a>
                                <?php endif; ?>

                                <div class="alert alert-light border small mt-3 mb-0">

                                    <i class="bi bi-info-circle me-1"></i>

                                    Hasil pemeriksaan ini merupakan
                                    informasi ketersediaan sementara
                                    dan belum merupakan reservasi.

                                    Ketersediaan akan diperiksa kembali
                                    saat proses pengajuan dan konfirmasi
                                    penyewaan.

                                </div>

                            <?php endif; ?>

                        <?php endif; ?>

                    </div>

                </div>

                <!-- Informasi ketentuan penyewaan -->
                <div class="card border-0 shadow-sm mt-4">

                    <div class="card-body p-4">

                        <h3 class="h6 fw-bold mb-3">

                            <i class="bi bi-info-circle me-1"></i>

                            Informasi Penyewaan

                        </h3>

                        <ul class="small text-muted ps-3 mb-0">

                            <li class="mb-2">
                                Penyewaan minimal satu hari.
                            </li>

                            <li class="mb-2">
                                Tanggal mulai dan selesai
                                dihitung sebagai hari penyewaan.
                            </li>

                            <li class="mb-2">
                                Biaya sewa dihitung berdasarkan
                                jumlah unit dan durasi penyewaan.
                            </li>

                            <li class="mb-2">
                                Pelanggan wajib login sebelum
                                mengajukan penyewaan.
                            </li>

                            <li>
                                Denda keterlambatan dihitung
                                sesuai ketentuan penyewaan.
                            </li>

                        </ul>

                    </div>

                </div>

            </div>

        </div>

    </section>

</main>

<script>
document.addEventListener(
    'DOMContentLoaded',
    function () {

        const tanggalMulai =
            document.getElementById('tanggal_mulai');

        const tanggalSelesai =
            document.getElementById('tanggal_selesai');

        const hariIni =
            <?= json_encode(date('Y-m-d')) ?>;

        if (!tanggalMulai || !tanggalSelesai) {
            return;
        }

        function sesuaikanTanggalSelesai(
            ubahNilai = false
        ) {

            const batasMinimum =
                tanggalMulai.value
                && tanggalMulai.value >= hariIni
                    ? tanggalMulai.value
                    : hariIni;

            tanggalSelesai.min = batasMinimum;

            if (
                ubahNilai
                && tanggalSelesai.value
                && tanggalSelesai.value < batasMinimum
            ) {
                tanggalSelesai.value = batasMinimum;
            }
        }

        tanggalMulai.addEventListener(
            'change',
            function () {
                sesuaikanTanggalSelesai(true);
            }
        );

        sesuaikanTanggalSelesai(false);
    }
);
</script>

<?php

require __DIR__ . '/../layouts/footer.php';

?>