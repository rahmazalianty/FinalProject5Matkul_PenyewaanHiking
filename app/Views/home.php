
<?php require __DIR__ . '/layouts/header.php'; ?>

<main>

    <!-- Hero Section -->
    <section class="rentara-hero">

        <div class="container">

            <div class="row align-items-center">

                <div class="col-lg-8 col-xl-7">

                    <div class="rentara-hero-content">

                        <p class="rentara-hero-brand">

                            <i class="bi bi-compass me-2"></i>
                            EXPLORE MORE, WORRY LESS

                        </p>

                        <h1 class="rentara-hero-title">

                            Petualangan Dimulai dari
                            <span>Peralatan yang Tepat.</span>

                        </h1>

                        <div class="rentara-hero-line"></div>

                        <p class="rentara-hero-description">

                            Temukan berbagai perlengkapan
                            hiking berkualitas dengan harga
                            terjangkau. Persiapkan perjalananmu
                            dengan mudah dan praktis.

                        </p>

                        <div class="d-flex flex-wrap gap-3">

                            <a href="#katalog"
                               class="btn rentara-btn-primary">

                                <i class="bi bi-backpack me-2"></i>
                                Jelajahi Katalog
                                <i class="bi bi-arrow-right ms-2"></i>

                            </a>

                            <a href="#kategori"
                               class="btn rentara-btn-outline">

                                Lihat Kategori

                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- Keunggulan Layanan -->
    <section class="rentara-benefits">

        <div class="container">

            <div class="rentara-section-heading">

                <p class="rentara-section-label">
                    THE RENTARA EXPERIENCE
                </p>

                <h2 class="rentara-section-title">
                    Mengapa Memilih Rentara?
                </h2>

                <p class="rentara-section-description">
                    Persiapan lebih mudah,
                    petualangan lebih nyaman.
                </p>

            </div>

            <div class="row g-4">

                <div class="col-md-4">

                    <div class="rentara-benefit-card">

                        <div class="rentara-benefit-icon">

                            <i class="bi bi-shield-check"></i>

                        </div>

                        <h3 class="rentara-benefit-title">

                            Peralatan Berkualitas

                        </h3>

                        <p class="rentara-benefit-description">

                            Peralatan hiking diperiksa dan
                            dirawat untuk mendukung kenyamanan
                            selama perjalananmu.

                        </p>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="rentara-benefit-card">

                        <div class="rentara-benefit-icon">

                            <i class="bi bi-wallet2"></i>

                        </div>

                        <h3 class="rentara-benefit-title">

                            Harga Terjangkau

                        </h3>

                        <p class="rentara-benefit-description">

                            Nikmati penyewaan peralatan hiking
                            dengan harga terjangkau sesuai
                            kebutuhan petualanganmu.

                        </p>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="rentara-benefit-card">

                        <div class="rentara-benefit-icon">

                            <i class="bi bi-calendar-check"></i>

                        </div>

                        <h3 class="rentara-benefit-title">

                            Penyewaan Mudah

                        </h3>

                        <p class="rentara-benefit-description">

                            Pilih peralatan, cek ketersediaan,
                            dan ajukan penyewaan secara online
                            dengan mudah dan praktis.

                        </p>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- Kategori Peralatan -->
    <section id="kategori"
             class="rentara-categories">

        <div class="container">

            <div class="rentara-section-heading">

                <p class="rentara-section-label">
                    EXPLORE OUR EQUIPMENT
                </p>

                <h2 class="rentara-section-title">
                    Kategori Peralatan
                </h2>

                <p class="rentara-section-description">
                    Temukan perlengkapan sesuai
                    kebutuhan petualanganmu.
                </p>

            </div>

            <?php
            $ikonKategori = [
                'tenda' => 'bi-house-door',
                'carrier' => 'bi-backpack',
                'sleeping bag' => 'bi-moon-stars',
                'matras' => 'bi-layers',
                'peralatan masak' => 'bi-cup-hot',
                'peralatan pendakian' => 'bi-compass'
            ];
            ?>

            <div class="row g-3 g-lg-4 justify-content-center">

                <?php if (empty($kategori)): ?>

                    <div class="col-12">

                        <div class="alert alert-info text-center">

                            Belum ada kategori peralatan.

                        </div>

                    </div>

                <?php else: ?>

                    <?php foreach ($kategori as $item): ?>

                        <?php
                        $namaKategori = strtolower(
                            trim($item['nama_kategori'])
                        );

                        $ikon = $ikonKategori[$namaKategori]
                            ?? 'bi-box-seam';
                        ?>

                        <div class="col-6 col-md-4 col-lg-2">

                            <div class="rentara-category-card">

                                <div class="rentara-category-icon">

                                    <i class="bi <?= $ikon; ?>"></i>

                                </div>

                                <h3 class="rentara-category-name">

                                    <?= htmlspecialchars(
                                        $item['nama_kategori'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>

                                </h3>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </div>

    </section>


    <!-- Katalog Peralatan -->
    <section id="katalog"
             class="rentara-catalog">

        <div class="container">

            <div class="rentara-section-heading">

                <p class="rentara-section-label">
                    GEAR UP FOR YOUR ADVENTURE
                </p>

                <h2 class="rentara-section-title">
                    Katalog Peralatan
                </h2>

                <p class="rentara-section-description">
                    Pilih perlengkapan hiking sesuai
                    kebutuhan perjalananmu.
                </p>

            </div>

            <div class="row g-4">

                <?php if (empty($peralatan)): ?>

                    <div class="col-12">

                        <div class="alert alert-info text-center">

                            Belum ada peralatan yang ditampilkan.

                        </div>

                    </div>

                <?php else: ?>

                    <?php foreach ($peralatan as $item): ?>

                        <?php
                        $namaKategori = strtolower(
                            trim($item['nama_kategori'])
                        );

                        $ikon = $ikonKategori[$namaKategori]
                            ?? 'bi-box-seam';

                        // Mengambil lokasi foto peralatan.
                        $lokasiFoto = (string) (
                            $item['lokasi_foto'] ?? ''
                        );

                        // Memastikan lokasi dan file foto valid.
                        $fotoTersedia = preg_match(
                            '/\Auploads\/peralatan\/[a-f0-9]{32}\.(jpg|png|webp)\z/',
                            $lokasiFoto
                        ) === 1 && is_file(
                            __DIR__ . '/../../public/' . $lokasiFoto
                        );
                        ?>

                        <div class="col-12 col-md-6 col-lg-4">

                            <article class="rentara-product-card">

                                <!-- Foto Peralatan -->
                                <div class="rentara-product-media">

                                    <?php if ($fotoTersedia): ?>

                                        <img
                                            src="<?= htmlspecialchars(
                                                $lokasiFoto,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ); ?>"
                                            alt="<?= htmlspecialchars(
                                                $item['nama_peralatan'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ); ?>"
                                            class="rentara-product-image"
                                            loading="lazy"
                                        >

                                    <?php else: ?>

                                        <div class="rentara-product-placeholder">

                                            <i class="bi <?= $ikon; ?>"></i>

                                        </div>

                                    <?php endif; ?>

                                </div>

                                <!-- Informasi Peralatan -->
                                <div class="rentara-product-body">

                                    <span class="rentara-product-category">

                                        <?= htmlspecialchars(
                                            $item['nama_kategori'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>

                                    </span>

                                    <h3 class="rentara-product-name">

                                        <?= htmlspecialchars(
                                            $item['nama_peralatan'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>

                                    </h3>

                                    <p class="rentara-product-brand">

                                        Merek:
                                        <?= htmlspecialchars(
                                            $item['merek'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>

                                    </p>

                                    <p class="rentara-product-description">

                                        <?= htmlspecialchars(
                                            $item['deskripsi']
                                                ?? 'Belum ada deskripsi.',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>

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
                                                ); ?>

                                            </span>

                                            <span class="rentara-price-unit">
                                                / hari
                                            </span>

                                        </div>

                                        <a
                                            href="index.php?page=katalog-detail&id=<?= (int) $item['id_peralatan']; ?>"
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

                <?php endif; ?>

            </div>

            <!-- Tombol Lihat Semua Peralatan -->
            <div class="rentara-catalog-action">

                <a
                    href="index.php?page=katalog"
                    class="rentara-catalog-button"
                >

                    Lihat Semua Peralatan

                    <i class="bi bi-arrow-right"></i>

                </a>

            </div>

        </div>

    </section>

</main>

<?php require __DIR__ . '/layouts/footer.php'; ?>
