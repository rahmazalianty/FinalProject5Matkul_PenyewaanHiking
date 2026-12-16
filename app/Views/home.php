<?php require __DIR__ . '/layouts/header.php'; ?>

<main>

    <!-- Hero Section -->
    <section class="text-white py-5"
             style="background: linear-gradient(
                 135deg, #234D35, #3F7250
             );">

        <div class="container py-5">

            <div class="row align-items-center g-5">

                <div class="col-lg-7">

                    <p class="fw-semibold mb-3"
                       style="color: #D9A441;">

                        EXPLORE MORE, WORRY LESS

                    </p>

                    <h1 class="display-4 fw-bold mb-4">

                        Petualangan Dimulai dari
                        Peralatan yang Tepat.

                    </h1>

                    <p class="lead mb-4">

                        Temukan berbagai perlengkapan
                        hiking berkualitas dengan harga
                        terjangkau. Persiapkan perjalananmu
                        dengan mudah dan praktis.

                    </p>

                    <div class="d-flex flex-wrap gap-3">

                        <a href="#katalog"
                           class="btn btn-lg fw-semibold"
                           style="background-color: #D9A441;">

                            <i class="bi bi-backpack me-2"></i>
                            Jelajahi Katalog

                        </a>

                        <a href="#kategori"
                           class="btn btn-outline-light btn-lg">

                            Lihat Kategori

                        </a>

                    </div>

                </div>

                <div class="col-lg-5 text-center">

                    <i class="bi bi-tree-fill"
                       style="font-size: 180px;
                              color: #D9A441;">
                    </i>

                </div>

            </div>

        </div>

    </section>


    <!-- Keunggulan Layanan -->
    <section class="py-5"
             style="background-color: #F6F5EF;">

        <div class="container">

            <div class="row g-4 text-center">

                <div class="col-md-4">

                    <i class="bi bi-shield-check
                              fs-1 text-success"></i>

                    <h5 class="fw-bold mt-3">
                        Peralatan Berkualitas
                    </h5>

                    <p class="text-secondary">
                        Peralatan diperiksa sebelum
                        diserahkan kepada pelanggan.
                    </p>

                </div>

                <div class="col-md-4">

                    <i class="bi bi-wallet2
                              fs-1 text-success"></i>

                    <h5 class="fw-bold mt-3">
                        Harga Terjangkau
                    </h5>

                    <p class="text-secondary">
                        Pilihan perlengkapan dengan
                        harga sewa yang ekonomis.
                    </p>

                </div>

                <div class="col-md-4">

                    <i class="bi bi-calendar-check
                              fs-1 text-success"></i>

                    <h5 class="fw-bold mt-3">
                        Penyewaan Mudah
                    </h5>

                    <p class="text-secondary">
                        Rencanakan penyewaan peralatan
                        sesuai kebutuhan perjalananmu.
                    </p>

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