
<?php

require __DIR__ . '/../layouts/header.php';

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$ikonKategori = [
    'tenda' => 'bi-house-door',
    'carrier' => 'bi-backpack',
    'sleeping bag' => 'bi-moon-stars',
    'matras' => 'bi-layers',
    'peralatan masak' => 'bi-cup-hot',
    'peralatan pendakian' => 'bi-compass'
];

?>

<main class="rentara-catalog-page min-vh-100">

    <!-- Judul Halaman Katalog -->
    <section class="rentara-page-banner">

        <div class="container">

            <nav aria-label="breadcrumb">

                <ol class="breadcrumb rentara-breadcrumb">

                    <li class="breadcrumb-item">

                        <a href="index.php?page=home">

                            <i class="bi bi-house-door me-1"></i>

                            Beranda

                        </a>

                    </li>

                    <li
                        class="breadcrumb-item active"
                        aria-current="page"
                    >
                        Katalog
                    </li>

                </ol>

            </nav>

            <div class="rentara-page-heading">

                <p class="rentara-page-label">

                    FIND YOUR ADVENTURE GEAR

                </p>

                <h1 class="rentara-page-title">

                    Katalog Peralatan Hiking

                </h1>

                <p class="rentara-page-description">

                    Temukan peralatan hiking sesuai kebutuhan
                    dan rencana perjalanan Anda.

                </p>

            </div>

        </div>

    </section>


    <!-- Konten Katalog -->
    <section class="rentara-catalog-content">

        <div class="container">

            <!-- Form Pencarian dan Pengurutan -->
            <div class="rentara-filter-card">

                <div class="rentara-filter-heading">

                    <i class="bi bi-sliders"></i>

                    <h2>Temukan Peralatanmu</h2>

                </div>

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
                                class="form-label rentara-filter-label"
                            >
                                Cari Peralatan
                            </label>

                            <div class="input-group">

                                <span class="input-group-text rentara-search-icon">

                                    <i class="bi bi-search"></i>

                                </span>

                                <input
                                    type="search"
                                    class="form-control rentara-filter-input"
                                    id="keyword"
                                    name="keyword"
                                    maxlength="150"
                                    placeholder="Nama alat, merek, atau kategori..."
                                    value="<?= $escape($keyword) ?>"
                                >

                            </div>

                        </div>


                        <!-- Filter Kategori -->
                        <div class="col-lg-3 col-md-6">

                            <label
                                for="id_kategori"
                                class="form-label rentara-filter-label"
                            >
                                Kategori
                            </label>

                            <select
                                class="form-select rentara-filter-input"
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
                                class="form-label rentara-filter-label"
                            >
                                Urutkan
                            </label>

                            <select
                                class="form-select rentara-filter-input"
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


                        <!-- Tombol Pencarian -->
                        <div class="col-lg-2 col-md-12">

                            <button
                                type="submit"
                                class="rentara-filter-submit"
                            >

                                <i class="bi bi-search"></i>

                                Terapkan

                            </button>

                        </div>

                    </div>

                </form>

            </div>


            <!-- Informasi Hasil Pencarian -->
            <div class="rentara-results-header">

                <div>

                    <h2 class="rentara-results-title">

                        Daftar Peralatan

                    </h2>

                    <p class="rentara-results-description">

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
                        class="rentara-reset-button"
                    >

                        <i class="bi bi-arrow-counterclockwise"></i>

                        Reset Filter

                    </a>

                <?php endif; ?>

            </div>


            <?php if (empty($daftarPeralatan)): ?>

                <!-- Kondisi Hasil Pencarian Kosong -->
                <div class="rentara-empty-state">

                    <div class="rentara-empty-icon">

                        <i class="bi bi-search"></i>

                    </div>

                    <h3 class="rentara-empty-title">

                        Peralatan Tidak Ditemukan

                    </h3>

                    <p class="rentara-empty-description">

                        Coba gunakan kata kunci atau
                        kategori yang berbeda.

                    </p>

                    <a
                        href="index.php?page=katalog"
                        class="rentara-catalog-button"
                    >

                        Lihat Semua Peralatan

                        <i class="bi bi-arrow-right"></i>

                    </a>

                </div>

            <?php else: ?>

                <!-- Daftar Peralatan -->
                <div class="row g-4">

                    <?php foreach ($daftarPeralatan as $item): ?>

                        <?php

                        $namaKategori = strtolower(
                            trim($item['nama_kategori'])
                        );

                        $ikon = $ikonKategori[$namaKategori]
                            ?? 'bi-box-seam';

                        // Mengambil lokasi foto peralatan.
                        $foto = (string) (
                            $item['lokasi_foto'] ?? ''
                        );

                        // Memastikan lokasi dan file foto valid.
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

                            <article class="rentara-product-card">

                                <!-- Foto Peralatan -->
                                <div class="rentara-product-media">

                                    <?php if ($fotoValid): ?>

                                        <img
                                            src="<?= $escape($foto) ?>"
                                            alt="<?= $escape($item['nama_peralatan']) ?>"
                                            class="rentara-product-image"
                                            loading="lazy"
                                        >

                                    <?php else: ?>

                                        <div class="rentara-product-placeholder">

                                            <i class="bi <?= $ikon ?>"></i>

                                        </div>

                                    <?php endif; ?>

                                </div>


                                <!-- Informasi Peralatan -->
                                <div class="rentara-product-body">

                                    <!-- Kategori -->
                                    <span class="rentara-product-category">

                                        <?= $escape($item['nama_kategori']) ?>

                                    </span>


                                    <!-- Nama Peralatan -->
                                    <h3 class="rentara-product-name">

                                        <?= $escape($item['nama_peralatan']) ?>

                                    </h3>


                                    <!-- Merek -->
                                    <p class="rentara-product-brand">

                                        Merek:

                                        <?= $escape(
                                            !empty($item['merek'])
                                                ? $item['merek']
                                                : '-'
                                        ) ?>

                                    </p>


                                    <!-- Deskripsi Singkat -->
                                    <p class="rentara-product-description">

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


                                    <!-- Harga dan Tombol Detail -->
                                    <div class="rentara-product-bottom">

                                        <div class="rentara-product-price">

                                            <span class="rentara-price-value">

                                                Rp<?= number_format(
                                                    (float) $item['harga_sewa_per_hari'],
                                                    0,
                                                    ',',
                                                    '.'
                                                ) ?>

                                            </span>

                                            <span class="rentara-price-unit">

                                                / hari

                                            </span>

                                        </div>


                                        <!-- Informasi Ketersediaan -->
                                        <p class="rentara-product-availability">

                                            <i class="bi bi-calendar-check"></i>

                                            <span>
                                                Cek ketersediaan sesuai tanggal
                                            </span>

                                        </p>


                                        <!-- Tombol Detail -->
                                        <a
                                            href="index.php?page=katalog-detail&id=<?= (int) $item['id_peralatan'] ?>"
                                            class="rentara-product-button"
                                        >

                                            <span>Lihat Detail</span>

                                            <i class="bi bi-arrow-right"></i>

                                        </a>

                                    </div>

                                </div>

                            </article>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>

</main>

<?php

require __DIR__ . '/../layouts/footer.php';

?>