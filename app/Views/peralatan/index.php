<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>
            <h4 class="fw-bold mb-1">
                Pengelolaan Peralatan
            </h4>

            <p class="text-muted mb-0">
                Kelola data master peralatan hiking.
            </p>
        </div>

        <a href="index.php?page=peralatan-create"
           class="btn btn-success">

            <i class="bi bi-plus-circle me-1"></i>
            Tambah Peralatan

        </a>

    </div>

    <!-- Notifikasi -->
    <?php if (!empty($success)): ?>

        <div class="alert alert-success
                    alert-dismissible fade show"
             role="alert">

            <i class="bi bi-check-circle me-2"></i>

            <?= htmlspecialchars(
                $success,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup">
            </button>

        </div>

    <?php endif; ?>

    <?php if (!empty($error)): ?>

        <div class="alert alert-danger
                    alert-dismissible fade show"
             role="alert">

            <i class="bi bi-exclamation-circle me-2"></i>

            <?= htmlspecialchars(
                $error,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup">
            </button>

        </div>

    <?php endif; ?>

    <!-- Statistik peralatan -->
    <?php
    $kartuStatistik = [
        [
            'label' => 'Total Peralatan',
            'nilai' => $statistik['total_peralatan'],
            'icon' => 'bi-box-seam',
            'warna' => 'primary'
        ],
        [
            'label' => 'Peralatan Aktif',
            'nilai' => $statistik['peralatan_aktif'],
            'icon' => 'bi-check-circle',
            'warna' => 'success'
        ],
        [
            'label' => 'Peralatan Nonaktif',
            'nilai' => $statistik['peralatan_nonaktif'],
            'icon' => 'bi-archive',
            'warna' => 'secondary'
        ],
        [
            'label' => 'Tampil di Katalog',
            'nilai' => $statistik['tampil_di_katalog'],
            'icon' => 'bi-shop',
            'warna' => 'warning'
        ]
    ];
    ?>

    <div class="row g-3 mb-4">

        <?php foreach ($kartuStatistik as $kartu): ?>

            <div class="col-12 col-sm-6 col-xl-3">

                <div class="card border-0 shadow-sm h-100">

                    <div class="card-body">

                        <div class="d-flex
                                    justify-content-between
                                    align-items-center gap-2">

                            <div>

                                <p class="text-muted small mb-1">

                                    <?= htmlspecialchars(
                                        $kartu['label'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </p>

                                <h3 class="fw-bold mb-0">

                                    <?= number_format(
                                        (int) $kartu['nilai'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?>

                                </h3>

                            </div>

                            <div class="rounded-3 p-3
                                bg-<?= $kartu['warna'] ?>-subtle
                                text-<?= $kartu['warna'] ?>">

                                <i class="bi
                                    <?= $kartu['icon'] ?>
                                    fs-4">
                                </i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <!-- Pencarian dan filter -->
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <form method="GET"
                  action="index.php">

                <input type="hidden"
                       name="page"
                       value="peralatan">

                <div class="row g-3 align-items-end">

                    <!-- Pencarian -->
                    <div class="col-12 col-lg-4">

                        <label for="keyword"
                               class="form-label">

                            Cari Peralatan

                        </label>

                        <div class="input-group">

                            <span class="input-group-text">
                                <i class="bi bi-search"></i>
                            </span>

                            <input type="text"
                                   class="form-control"
                                   id="keyword"
                                   name="keyword"
                                   maxlength="150"
                                   placeholder="Nama, merek, kategori..."
                                   value="<?= htmlspecialchars(
                                       $keyword,
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>">

                        </div>

                    </div>

                    <!-- Filter kategori -->
                    <div class="col-12 col-md-6 col-lg-3">

                        <label for="id_kategori"
                               class="form-label">

                            Kategori

                        </label>

                        <select class="form-select"
                                id="id_kategori"
                                name="id_kategori">

                            <option value="">
                                Semua Kategori
                            </option>

                            <?php foreach (
                                $daftarKategori as $kategori
                            ): ?>

                                <option
                                    value="<?= (int) $kategori['id_kategori'] ?>"
                                    <?= $idKategori === (int) $kategori['id_kategori']
                                        ? 'selected'
                                        : '' ?>>

                                    <?= htmlspecialchars(
                                        $kategori['nama_kategori'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                    <?= (int) $kategori['status_aktif'] === 0
                                        ? ' (Nonaktif)'
                                        : '' ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- Filter status -->
                    <div class="col-12 col-md-6 col-lg-2">

                        <label for="status_aktif"
                               class="form-label">

                            Status

                        </label>

                        <select class="form-select"
                                id="status_aktif"
                                name="status_aktif">

                            <option value="">
                                Semua Status
                            </option>

                            <option value="1"
                                <?= $statusAktif === 1
                                    ? 'selected'
                                    : '' ?>>

                                Aktif

                            </option>

                            <option value="0"
                                <?= $statusAktif === 0
                                    ? 'selected'
                                    : '' ?>>

                                Nonaktif

                            </option>

                        </select>

                    </div>

                    <!-- Tombol pencarian -->
                    <div class="col-12 col-lg-3">

                        <div class="d-flex flex-wrap gap-2">

                            <button type="submit"
                                    class="btn btn-success">

                                <i class="bi bi-search me-1"></i>
                                Cari

                            </button>

                            <a href="index.php?page=peralatan"
                               class="btn btn-outline-secondary">

                                <i class="bi bi-arrow-clockwise me-1"></i>
                                Reset

                            </a>

                        </div>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- Tabel peralatan -->
    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">

            <h6 class="fw-bold mb-0">

                <i class="bi bi-list-ul me-2"></i>
                Daftar Peralatan

            </h6>

        </div>

        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-hover
                              align-middle mb-0">

                    <thead class="table-light">

                        <tr>
                            <th class="ps-3">No.</th>
                            <th>Peralatan</th>
                            <th>Kategori</th>
                            <th>Harga Sewa/Hari</th>
                            <th>Denda/Hari</th>
                            <th class="text-center">Unit</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($daftarPeralatan)): ?>

                            <tr>

                                <td colspan="8"
                                    class="text-center py-5">

                                    <i class="bi bi-box-seam
                                              fs-1 text-muted">
                                    </i>

                                    <p class="text-muted mt-3 mb-0">
                                        Data peralatan tidak ditemukan.
                                    </p>

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach (
                                $daftarPeralatan as $index => $peralatan
                            ): ?>

                                <?php

                                $idPeralatan =
                                    (int) $peralatan['id_peralatan'];

                                $jumlahUnit =
                                    (int) $peralatan['jumlah_unit'];

                                $jumlahUnitSiap =
                                    (int) $peralatan['jumlah_unit_siap'];

                                $isAktif =
                                    (int) $peralatan['status_aktif'] === 1;

                                $kategoriAktif =
                                    (int) $peralatan['status_kategori'] === 1;

                                ?>

                                <tr>

                                    <td class="ps-3">
                                        <?= $index + 1 ?>
                                    </td>

                                    <!-- Nama dan merek -->
                                    <td>

                                        <div class="d-flex
                                                    align-items-center
                                                    gap-3">

                                            <?php
                                            $lokasiFoto = (string) (
                                                $peralatan['lokasi_foto']
                                                ?? ''
                                            );

                                            $fotoTersedia = preg_match(
                                                '/\Auploads\/peralatan\/[a-f0-9]{32}\.(jpg|png|webp)\z/',
                                                $lokasiFoto
                                            ) === 1
                                            && is_file(
                                                __DIR__
                                                . '/../../../public/'
                                                . $lokasiFoto
                                            );
                                            ?>

                                            <?php if ($fotoTersedia): ?>

                                                <img
                                                    src="<?= htmlspecialchars(
                                                        $lokasiFoto,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>"
                                                    alt="<?= htmlspecialchars(
                                                        $peralatan['nama_peralatan'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>"
                                                    class="rounded-3 flex-shrink-0"
                                                    style="width: 60px;
                                                           height: 60px;
                                                           object-fit: cover;"
                                                    loading="lazy">

                                            <?php else: ?>

                                                <div class="rounded-3
                                                            bg-success-subtle
                                                            text-success
                                                            p-3 flex-shrink-0">

                                                    <i class="bi bi-box-seam fs-5">
                                                    </i>

                                                </div>

                                            <?php endif; ?>

                                            <div>

                                                <div class="fw-semibold">

                                                    <?= htmlspecialchars(
                                                        $peralatan['nama_peralatan'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>

                                                </div>

                                                <small class="text-muted">

                                                    <?= htmlspecialchars(
                                                        $peralatan['merek'] ?? '-',
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>

                                                </small>

                                            </div>

                                        </div>

                                    </td>

                                    <!-- Kategori -->
                                    <td>

                                        <?= htmlspecialchars(
                                            $peralatan['nama_kategori'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                        <?php if (!$kategoriAktif): ?>

                                            <div class="small text-danger">
                                                Kategori nonaktif
                                            </div>

                                        <?php endif; ?>

                                    </td>

                                    <!-- Harga sewa -->
                                    <td class="text-nowrap">

                                        Rp<?= number_format(
                                            (float) $peralatan['harga_sewa_per_hari'],
                                            2,
                                            ',',
                                            '.'
                                        ) ?>

                                    </td>

                                    <!-- Tarif denda -->
                                    <td class="text-nowrap">

                                        Rp<?= number_format(
                                            (float) $peralatan['denda_per_hari'],
                                            2,
                                            ',',
                                            '.'
                                        ) ?>

                                    </td>

                                    <!-- Jumlah unit -->
                                    <td class="text-center">

                                        <span class="fw-semibold">

                                            <?= $jumlahUnit ?> unit

                                        </span>

                                        <div class="small text-success">

                                            <?= $jumlahUnitSiap ?> siap

                                        </div>

                                    </td>

                                    <!-- Status peralatan -->
                                    <td>

                                        <?php if ($isAktif): ?>

                                            <span class="badge
                                                         text-bg-success">

                                                Aktif

                                            </span>

                                        <?php else: ?>

                                            <span class="badge
                                                         text-bg-secondary">

                                                Nonaktif

                                            </span>

                                        <?php endif; ?>

                                        <?php if (
                                            !$isAktif
                                            || !$kategoriAktif
                                        ): ?>

                                            <div class="small
                                                        text-muted mt-1">

                                                Tidak tampil di katalog

                                            </div>

                                        <?php endif; ?>

                                    </td>

                                    <!-- Tombol aksi -->
                                    <td>

                                        <div class="d-flex
                                                    justify-content-center
                                                    gap-2">

                                            <!-- Detail -->
                                            <a href="index.php?page=peralatan-detail&id=<?= $idPeralatan ?>"
                                               class="btn btn-sm
                                                      btn-outline-success"
                                               title="Detail peralatan"
                                               aria-label="Detail peralatan">

                                                <i class="bi bi-eye"></i>

                                            </a>

                                            <!-- Edit -->
                                            <a href="index.php?page=peralatan-edit&id=<?= $idPeralatan ?>"
                                               class="btn btn-sm
                                                      btn-outline-warning"
                                               title="Edit peralatan"
                                               aria-label="Edit peralatan">

                                                <i class="bi bi-pencil-square">
                                                </i>

                                            </a>

                                            <!-- Hapus -->
                                            <?php if ($jumlahUnit === 0): ?>

                                                <form method="POST"
                                                      action="index.php?page=peralatan-delete"
                                                      class="m-0"
                                                      onsubmit="return confirm('Hapus peralatan ini secara permanen? Penghapusan hanya berhasil jika tidak memiliki referensi data lain.');">

                                                    <input type="hidden"
                                                           name="csrf_token"
                                                           value="<?= htmlspecialchars(
                                                               Session::csrfToken(),
                                                               ENT_QUOTES,
                                                               'UTF-8'
                                                           ) ?>">

                                                    <input type="hidden"
                                                           name="id_peralatan"
                                                           value="<?= $idPeralatan ?>">

                                                    <button type="submit"
                                                            class="btn btn-sm
                                                                   btn-outline-danger"
                                                            title="Hapus peralatan"
                                                            aria-label="Hapus peralatan">

                                                        <i class="bi bi-trash">
                                                        </i>

                                                    </button>

                                                </form>

                                            <?php else: ?>

                                                <button type="button"
                                                        class="btn btn-sm
                                                               btn-outline-secondary"
                                                        title="Peralatan masih memiliki unit inventaris"
                                                        aria-label="Peralatan tidak dapat dihapus"
                                                        disabled>

                                                    <i class="bi bi-trash"></i>

                                                </button>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

        <div class="card-footer bg-white py-3">

            <small class="text-muted">

                Menampilkan <?= count($daftarPeralatan) ?>
                jenis peralatan.

            </small>

        </div>

    </div>

    <!-- Informasi pengelolaan peralatan -->
    <div class="alert alert-light border mt-4 mb-0">

        <div class="d-flex gap-3">

            <i class="bi bi-info-circle
                      text-success fs-5">
            </i>

            <div>

                <h6 class="fw-bold mb-2">

                    Informasi Pengelolaan Peralatan

                </h6>

                <p class="small text-muted mb-2">

                    Data peralatan merupakan data master
                    yang dikelola oleh Admin. Data fisik
                    setiap unit inventaris dikelola oleh
                    Petugas Gudang.

                </p>

                <p class="small text-muted mb-2">

                    Jumlah unit siap menunjukkan unit
                    dengan status operasional Siap,
                    bukan jumlah unit yang tersedia
                    pada tanggal penyewaan tertentu.

                </p>

                <p class="small text-muted mb-0">

                    Peralatan hanya dapat dihapus
                    secara permanen apabila tidak memiliki
                    unit inventaris dan riwayat penyewaan.
                    Peralatan yang masih memiliki referensi
                    dapat dinonaktifkan melalui halaman detail.

                </p>

            </div>

        </div>

    </div>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>
