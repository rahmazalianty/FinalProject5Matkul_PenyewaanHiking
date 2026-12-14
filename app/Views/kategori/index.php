<?php require __DIR__ . '/../layouts/dashboard_header.php'; ?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>
            <h4 class="fw-bold mb-1">
                Pengelolaan Kategori
            </h4>

            <p class="text-muted mb-0">
                Kelola kategori peralatan hiking.
            </p>
        </div>

        <a href="index.php?page=kategori-create"
           class="btn btn-success">

            <i class="bi bi-plus-circle me-1"></i>
            Tambah Kategori

        </a>
    </div>

    <!-- Notifikasi keberhasilan -->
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

    <!-- Notifikasi kesalahan -->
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

    <!-- Statistik kategori -->
    <?php
    $kartuStatistik = [
        [
            'label' => 'Total Kategori',
            'nilai' => $statistik['total_kategori'],
            'icon' => 'bi-folder',
            'warna' => 'primary'
        ],
        [
            'label' => 'Kategori Aktif',
            'nilai' => $statistik['kategori_aktif'],
            'icon' => 'bi-check-circle',
            'warna' => 'success'
        ],
        [
            'label' => 'Kategori Nonaktif',
            'nilai' => $statistik['kategori_nonaktif'],
            'icon' => 'bi-archive',
            'warna' => 'secondary'
        ]
    ];
    ?>

    <div class="row g-3 mb-4">

        <?php foreach ($kartuStatistik as $kartu): ?>

            <div class="col-12 col-md-4">

                <div class="card border-0 shadow-sm h-100">

                    <div class="card-body">

                        <div class="d-flex
                                    justify-content-between
                                    align-items-center">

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
                       value="kategori">

                <div class="row g-3 align-items-end">

                    <div class="col-12 col-lg-5">

                        <label for="keyword"
                               class="form-label">

                            Cari Kategori

                        </label>

                        <div class="input-group">

                            <span class="input-group-text">
                                <i class="bi bi-search"></i>
                            </span>

                            <input type="text"
                                   class="form-control"
                                   id="keyword"
                                   name="keyword"
                                   maxlength="100"
                                   placeholder="Nama atau deskripsi..."
                                   value="<?= htmlspecialchars(
                                       $keyword,
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>">

                        </div>

                    </div>

                    <div class="col-12 col-md-6 col-lg-3">

                        <label for="status_aktif"
                               class="form-label">

                            Status Kategori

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

                    <div class="col-12 col-md-6 col-lg-4">

                        <div class="d-flex flex-wrap gap-2">

                            <button type="submit"
                                    class="btn btn-success">

                                <i class="bi bi-search me-1"></i>
                                Cari

                            </button>

                            <a href="index.php?page=kategori"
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

    <!-- Tabel kategori -->
    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">

            <h6 class="fw-bold mb-0">

                <i class="bi bi-list-ul me-2"></i>
                Daftar Kategori

            </h6>

        </div>

        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-hover
                              align-middle mb-0">

                    <thead class="table-light">

                        <tr>
                            <th class="ps-3">No.</th>
                            <th>Nama Kategori</th>
                            <th>Deskripsi</th>
                            <th class="text-center">
                                Jumlah Peralatan
                            </th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($daftarKategori)): ?>

                            <tr>

                                <td colspan="6"
                                    class="text-center py-5">

                                    <i class="bi bi-folder2-open
                                              fs-1 text-muted">
                                    </i>

                                    <p class="text-muted mt-3 mb-0">
                                        Data kategori tidak ditemukan.
                                    </p>

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach (
                                $daftarKategori as $index => $kategori
                            ): ?>

                                <?php
                                $idKategori =
                                    (int) $kategori['id_kategori'];

                                $jumlahPeralatan =
                                    (int) $kategori['jumlah_peralatan'];

                                $isAktif =
                                    (int) $kategori['status_aktif'] === 1;

                                $deskripsi =
                                    (string) ($kategori['deskripsi'] ?? '');

                                if (mb_strlen($deskripsi) > 80) {
                                    $deskripsi =
                                        mb_substr($deskripsi, 0, 80)
                                        . '...';
                                }
                                ?>

                                <tr>

                                    <td class="ps-3">
                                        <?= $index + 1 ?>
                                    </td>

                                    <td>

                                        <div class="d-flex
                                                    align-items-center
                                                    gap-2">

                                            <i class="bi bi-folder
                                                      text-success">
                                            </i>

                                            <span class="fw-semibold">

                                                <?= htmlspecialchars(
                                                    $kategori['nama_kategori'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>

                                            </span>

                                        </div>

                                    </td>

                                    <td class="text-muted small">

                                        <?= htmlspecialchars(
                                            $deskripsi !== ''
                                                ? $deskripsi
                                                : '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </td>

                                    <td class="text-center">

                                        <span class="badge
                                                     text-bg-light">

                                            <?= $jumlahPeralatan ?>
                                            peralatan

                                        </span>

                                    </td>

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

                                    </td>

                                    <td>

                                        <div class="d-flex
                                                    justify-content-center
                                                    gap-2">

                                            <!-- Tombol detail -->
                                            <a href="index.php?page=kategori-detail&id=<?= $idKategori ?>"
                                               class="btn btn-sm
                                                      btn-outline-success"
                                               title="Detail kategori"
                                               aria-label="Detail kategori">

                                                <i class="bi bi-eye"></i>

                                            </a>

                                            <!-- Tombol edit -->
                                            <a href="index.php?page=kategori-edit&id=<?= $idKategori ?>"
                                               class="btn btn-sm
                                                      btn-outline-warning"
                                               title="Edit kategori"
                                               aria-label="Edit kategori">

                                                <i class="bi bi-pencil-square">
                                                </i>

                                            </a>

                                            <!-- Tombol hapus -->
                                            <?php if ($jumlahPeralatan === 0): ?>

                                                <form method="POST"
                                                      action="index.php?page=kategori-delete"
                                                      class="m-0"
                                                      onsubmit="return confirm('Hapus kategori ini secara permanen? Tindakan ini tidak dapat dibatalkan.');">

                                                    <input type="hidden"
                                                           name="csrf_token"
                                                           value="<?= htmlspecialchars(
                                                               Session::csrfToken(),
                                                               ENT_QUOTES,
                                                               'UTF-8'
                                                           ) ?>">

                                                    <input type="hidden"
                                                           name="id_kategori"
                                                           value="<?= $idKategori ?>">

                                                    <button type="submit"
                                                            class="btn btn-sm
                                                                   btn-outline-danger"
                                                            title="Hapus kategori"
                                                            aria-label="Hapus kategori">

                                                        <i class="bi bi-trash">
                                                        </i>

                                                    </button>

                                                </form>

                                            <?php else: ?>

                                                <button type="button"
                                                        class="btn btn-sm
                                                               btn-outline-secondary"
                                                        title="Kategori masih memiliki peralatan"
                                                        aria-label="Kategori tidak dapat dihapus"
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

                Menampilkan <?= count($daftarKategori) ?> kategori.

            </small>

        </div>

    </div>

    <!-- Informasi aturan penghapusan -->
    <div class="alert alert-light border mt-4 mb-0">

        <div class="d-flex gap-3">

            <i class="bi bi-info-circle
                      text-success fs-5">
            </i>

            <div>

                <h6 class="fw-bold mb-1">
                    Informasi Pengelolaan Kategori
                </h6>

                <p class="small text-muted mb-0">

                    Kategori yang belum memiliki peralatan
                    dapat dihapus secara permanen.
                    Kategori yang masih memiliki peralatan
                    tidak dapat dihapus, tetapi dapat
                    dinonaktifkan melalui halaman detail.

                </p>

            </div>

        </div>

    </div>

</div>

<?php require __DIR__ . '/../layouts/dashboard_footer.php'; ?>
