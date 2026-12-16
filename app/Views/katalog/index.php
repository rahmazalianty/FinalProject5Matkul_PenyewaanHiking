<?php

require __DIR__ . '/../layouts/header.php';

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

?>

<main class="bg-light min-vh-100">

    <!-- Judul halaman katalog -->
    <section
        class="text-white py-5"
        style="background: linear-gradient(
            135deg,
            #234D35,
            #3F7250
        );"
    >
        <div class="container">

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-3">

                    <li class="breadcrumb-item">
                        <a
                            href="index.php?page=home"
                            class="text-white text-decoration-none"
                        >
                            Beranda
                        </a>
                    </li>

                    <li
                        class="breadcrumb-item active text-white"
                        aria-current="page"
                    >
                        Katalog
                    </li>

                </ol>
            </nav>

            <h1 class="fw-bold mb-3">
                Katalog Peralatan Hiking
            </h1>

            <p class="mb-0 text-white-50">
                Temukan peralatan hiking sesuai kebutuhan
                dan rencana perjalanan Anda.
            </p>

        </div>
    </section>

    <section class="container py-5">

        <!-- Form pencarian dan pengurutan -->
        <div class="card border-0 shadow-sm mb-4">

            <div class="card-body p-4">

                <form
                    action="index.php"
                    method="GET"
                >

                    <input
                        type="hidden"
                        name="page"
                        value="katalog"
                    >

                    <div class="row g-3 align-items-end">

                        <!-- Pencarian -->
                        <div class="col-lg-5 col-md-12">

                            <label
                                for="keyword"
                                class="form-label fw-semibold"
                            >
                                Cari Peralatan
                            </label>

                            <div class="input-group">

                                <span class="input-group-text bg-white">
                                    <i class="bi bi-search"></i>
                                </span>

                                <input
                                    type="search"
                                    class="form-control"
                                    id="keyword"
                                    name="keyword"
                                    maxlength="150"
                                    placeholder="Nama alat, merek, atau kategori..."
                                    value="<?= $escape($keyword) ?>"
                                >

                            </div>

                        </div>

                        <!-- Filter kategori -->
                        <div class="col-lg-3 col-md-6">

                            <label
                                for="id_kategori"
                                class="form-label fw-semibold"
                            >
                                Kategori
                            </label>

                            <select
                                class="form-select"
                                id="id_kategori"
                                name="id_kategori"
                            >

                                <option value="">
                                    Semua Kategori
                                </option>

                                <?php foreach ($daftarKategori as $kategori): ?>

                                    <option
                                        value="<?= (int) $kategori['id_kategori'] ?>"
                                        <?= $idKategori === (int) $kategori['id_kategori']
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= $escape($kategori['nama_kategori']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <!-- Pengurutan -->
                        <div class="col-lg-2 col-md-6">

                            <label
                                for="pengurutan"
                                class="form-label fw-semibold"
                            >
                                Urutkan
                            </label>

                            <select
                                class="form-select"
                                id="pengurutan"
                                name="pengurutan"
                            >

                                <?php foreach ($daftarPengurutan as $value => $label): ?>

                                    <option
                                        value="<?= $escape($value) ?>"
                                        <?= $pengurutan === $value
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= $escape($label) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <!-- Tombol pencarian -->
                        <div class="col-lg-2 col-md-12">

                            <button
                                type="submit"
                                class="btn btn-success w-100"
                            >
                                <i class="bi bi-search me-1"></i>
                                Terapkan
                            </button>

                        </div>

                    </div>

                </form>

            </div>

        </div>

        <!-- Informasi hasil pencarian -->
        <div
            class="d-flex flex-wrap
                   justify-content-between
                   align-items-center gap-2 mb-4"
        >

            <div>

                <h2 class="h5 fw-bold mb-1">
                    Daftar Peralatan
                </h2>

                <p class="text-muted small mb-0">

                    Menampilkan
                    <strong><?= (int) $jumlahHasil ?></strong>
                    peralatan

                    <?php if ($keyword !== ''): ?>

                        untuk pencarian
                        "<strong><?= $escape($keyword) ?></strong>"

                    <?php endif; ?>

                </p>

            </div>

            <?php if (
                $keyword !== ''
                || $idKategori !== null
                || $pengurutan !== 'nama_asc'
            ): ?>

                <a
                    href="index.php?page=katalog"
                    class="btn btn-outline-secondary btn-sm"
                >
                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    Reset Filter
                </a>

            <?php endif; ?>

        </div>

        <?php if (empty($daftarPeralatan)): ?>

            <!-- Kondisi hasil pencarian kosong -->
            <div class="card border-0 shadow-sm">

                <div class="card-body text-center py-5">

                    <i
                        class="bi bi-search
                               display-3 text-secondary"
                    ></i>

                    <h3 class="h5 fw-bold mt-4">
                        Peralatan Tidak Ditemukan
                    </h3>

                    <p class="text-muted">
                        Coba gunakan kata kunci atau
                        kategori yang berbeda.
                    </p>

                    <a
                        href="index.php?page=katalog"
                        class="btn btn-success"
                    >
                        Lihat Semua Peralatan
                    </a>

                </div>

            </div>

        <?php else: ?>

            <!-- Daftar peralatan -->
            <div class="row g-4">

                <?php foreach ($daftarPeralatan as $item): ?>

                    <?php

                    $foto = (string) (
                        $item['lokasi_foto'] ?? ''
                    );

                    $fotoValid =
                        preg_match(
                            '/\Auploads\/peralatan\/[a-f0-9]{32}\.(jpg|png|webp)\z/',
                            $foto
                        ) === 1
                        && is_file(
                            __DIR__
                            . '/../../../public/'
                            . $foto
                        );

                    ?>

                    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">

                        <article
                            class="card h-100 border-0 shadow-sm overflow-hidden"
                        >

                            <!-- Foto peralatan -->
                            <?php if ($fotoValid): ?>

                                <img
                                    src="<?= $escape($foto) ?>"
                                    alt="<?= $escape($item['nama_peralatan']) ?>"
                                    class="card-img-top"
                                    loading="lazy"
                                    style="height: 200px; object-fit: cover;"
                                >

                            <?php else: ?>

                                <div
                                    class="d-flex align-items-center
                                           justify-content-center"
                                    style="height: 200px;
                                           background-color: #E8EFE9;
                                           color: #3F7250;"
                                >

                                    <i
                                        class="bi bi-backpack display-3"
                                    ></i>

                                </div>

                            <?php endif; ?>

                            <div class="card-body d-flex flex-column">

                                <!-- Kategori -->
                                <div class="mb-2">

                                    <span class="badge bg-success-subtle text-success">

                                        <?= $escape($item['nama_kategori']) ?>

                                    </span>

                                </div>

                                <!-- Nama peralatan -->
                                <h3 class="h6 fw-bold mb-2">

                                    <?= $escape($item['nama_peralatan']) ?>

                                </h3>

                                <!-- Merek -->
                                <p class="text-muted small mb-3">

                                    Merek:

                                    <?= $escape(
                                        !empty($item['merek'])
                                            ? $item['merek']
                                            : '-'
                                    ) ?>

                                </p>

                                <!-- Deskripsi singkat -->
                                <p class="text-muted small">

                                    <?= $escape(
                                        !empty($item['deskripsi'])
                                            ? mb_strimwidth(
                                                $item['deskripsi'],
                                                0,
                                                100,
                                                '...',
                                                'UTF-8'
                                            )
                                            : 'Lihat detail untuk informasi lebih lanjut.'
                                    ) ?>

                                </p>

                                <!-- Harga sewa -->
                                <div class="mt-auto">

                                    <p class="text-success fw-bold fs-5 mb-1">

                                        Rp<?= number_format(
                                            (float) $item['harga_sewa_per_hari'],
                                            0,
                                            ',',
                                            '.'
                                        ) ?>

                                        <small
                                            class="text-muted
                                                   fw-normal fs-6"
                                        >
                                            /hari
                                        </small>

                                    </p>

                                    <p class="small text-muted mb-3">

                                        <i class="bi bi-calendar-check me-1"></i>
                                        Cek ketersediaan sesuai tanggal

                                    </p>

                                    <!-- Tombol detail -->
                                    <a
                                        href="index.php?page=katalog-detail&id=<?= (int) $item['id_peralatan'] ?>"
                                        class="btn btn-outline-success w-100"
                                    >

                                        <i class="bi bi-eye me-1"></i>
                                        Lihat Detail

                                    </a>

                                </div>

                            </div>

                        </article>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</main>

<?php

require __DIR__ . '/../layouts/footer.php';

?>