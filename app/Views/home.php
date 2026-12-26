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

                <!-- Peralatan Berkualitas -->
                <div class="col-md-4">

                    <div class="rentara-benefit-card">

                        <div class="rentara-benefit-icon">

                            <i class="bi bi-shield-check"></i>

                        </div>

                        <h3 class="rentara-benefit-title">
                            Peralatan Berkualitas
                        </h3>

                        <p class="rentara-benefit-description">
                            Peralatan diperiksa sebelum
                            diserahkan kepada pelanggan.
                        </p>

                    </div>

                </div>

                <!-- Harga Terjangkau -->
                <div class="col-md-4">

                    <div class="rentara-benefit-card">

                        <div class="rentara-benefit-icon">

                            <i class="bi bi-wallet2"></i>

                        </div>

                        <h3 class="rentara-benefit-title">
                            Harga Terjangkau
                        </h3>

                        <p class="rentara-benefit-description">
                            Pilihan perlengkapan dengan
                            harga sewa yang ekonomis.
                        </p>

                    </div>

                </div>

                <!-- Penyewaan Mudah -->
                <div class="col-md-4">

                    <div class="rentara-benefit-card">

                        <div class="rentara-benefit-icon">

                            <i class="bi bi-calendar-check"></i>

                        </div>

                        <h3 class="rentara-benefit-title">
                            Penyewaan Mudah
                        </h3>

                        <p class="rentara-benefit-description">
                            Rencanakan penyewaan peralatan
                            sesuai kebutuhan perjalananmu.
                        </p>

                    </div>

                </div>

            </div>

        </div>

    </section>

    <!-- Kategori Peralatan -->
    <section id="kategori"
             class="py-5"
             style="background-color: #F6F5EF;">

        <div class="container py-4">

            <div class="text-center mb-5">

                <p class="fw-semibold text-success mb-2">
                    EXPLORE OUR EQUIPMENT
                </p>

                <h2 class="fw-bold"
                    style="color: #234D35;">
                    Kategori Peralatan
                </h2>

                <p class="text-secondary">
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

            <div class="row g-4 justify-content-center">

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

                            <div class="card h-100 border-0
                                        shadow-sm rounded-4">

                                <div class="card-body
                                            text-center py-4">

                                    <div class="rounded-circle
                                                d-flex
                                                align-items-center
                                                justify-content-center
                                                mx-auto mb-3"
                                         style="width: 70px;
                                                height: 70px;
                                                background-color: #E8EFE8;">

                                        <i class="bi <?= $ikon; ?> fs-2"
                                           style="color: #234D35;">
                                        </i>

                                    </div>

                                    <h6 class="fw-bold mb-2"
                                        style="color: #234D35;">

                                        <?= htmlspecialchars(
                                            $item['nama_kategori'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>

                                    </h6>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </div>

    </section>


    <!-- Katalog Peralatan -->
    <section id="katalog" class="py-5">

        <div class="container py-4">

            <div class="text-center mb-5">

                <p class="fw-semibold text-success mb-2">
                    GEAR UP FOR YOUR ADVENTURE
                </p>

                <h2 class="fw-bold"
                    style="color: #234D35;">
                    Katalog Peralatan
                </h2>

                <p class="text-secondary">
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
                        ) === 1
                        && is_file(
                            __DIR__ . '/../../public/'
                            . $lokasiFoto
                        );
                        ?>

                        <div class="col-12 col-md-6 col-lg-4">

                            <div class="card h-100 border-0
                                        shadow-sm rounded-4
                                        overflow-hidden">

                                <!-- Foto atau Ilustrasi Peralatan -->

                                <?php if ($fotoTersedia): ?>

                                    <img src="<?= htmlspecialchars(
                                             $lokasiFoto,
                                             ENT_QUOTES,
                                             'UTF-8'
                                         ); ?>"
                                         alt="<?= htmlspecialchars(
                                             $item['nama_peralatan'],
                                             ENT_QUOTES,
                                             'UTF-8'
                                         ); ?>"
                                         class="card-img-top"
                                         style="height: 220px;
                                                object-fit: contain;
                                                background-color: #E8EFE8;"
                                         loading="lazy">

                                <?php else: ?>

                                    <div class="d-flex
                                                align-items-center
                                                justify-content-center"
                                         style="height: 220px;
                                                background-color: #E8EFE8;">

                                        <i class="bi <?= $ikon; ?>"
                                           style="font-size: 80px;
                                                  color: #3F7250;">
                                        </i>

                                    </div>

                                <?php endif; ?>

                                <div class="card-body p-4
                                            d-flex flex-column">

                                    <!-- Kategori -->
                                    <span class="badge
                                                 align-self-start mb-3"
                                          style="background-color: #E8EFE8;
                                                 color: #234D35;">

                                        <?= htmlspecialchars(
                                            $item['nama_kategori'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>

                                    </span>

                                    <!-- Nama Peralatan -->
                                    <h5 class="fw-bold"
                                        style="color: #234D35;">

                                        <?= htmlspecialchars(
                                            $item['nama_peralatan'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>

                                    </h5>

                                    <!-- Merek -->
                                    <p class="text-secondary mb-2">

                                        Merek:
                                        <?= htmlspecialchars(
                                            $item['merek'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>

                                    </p>

                                    <!-- Deskripsi -->
                                    <p class="text-secondary small">

                                        <?= htmlspecialchars(
                                            $item['deskripsi']
                                                ?? 'Belum ada deskripsi.',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>

                                    </p>

                                    <div class="mt-auto">

                                        <hr>

                                        <!-- Harga Sewa -->
                                        <div class="mb-3">

                                            <span class="fs-4 fw-bold"
                                                  style="color: #234D35;">

                                                Rp<?= number_format(
                                                    (float) $item[
                                                        'harga_sewa_per_hari'
                                                    ],
                                                    0,
                                                    ',',
                                                    '.'
                                                ); ?>

                                            </span>

                                            <span class="text-secondary">
                                                / hari
                                            </span>

                                        </div>

                                        <!-- Tombol Penyewaan -->
                                        <a
                                            href="index.php?page=katalog-detail&id=<?= (int) $item['id_peralatan'] ?>"
                                            class="btn btn-outline-success w-100">
                                            <i class="bi bi-eye me-1"></i>
                                            Lihat Detail
                                        </a>

                                    </div>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>
            
            <div class="text-center mt-4">

                <a
                    href="index.php?page=katalog"
                    class="btn btn-success px-4"
                >
                    Lihat Semua Peralatan
                    <i class="bi bi-arrow-right ms-2"></i>
                </a>

            </div>

        </div>

    </section>


</main>

<?php require __DIR__ . '/layouts/footer.php'; ?>