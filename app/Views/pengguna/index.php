<?php

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<!-- Judul halaman -->
<div class="mb-4">
    <h4 class="fw-bold mb-1">
        Pengelolaan Pengguna
    </h4>

    <p class="text-muted mb-0">
        Kelola akun petugas dan pelanggan
        dalam sistem penyewaan alat hiking.
    </p>
</div>

<!-- Notifikasi berhasil -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success
                alert-dismissible fade show"
         role="alert">

        <i class="bi bi-check-circle-fill me-2"></i>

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

        <i class="bi bi-exclamation-circle-fill me-2"></i>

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

<!-- Statistik pengguna -->
<?php

$kartuStatistik = [
    [
        'judul' => 'Total Pengguna',
        'nilai' => $statistik['total_pengguna'],
        'ikon' => 'bi-people-fill',
        'warna' => 'success'
    ],
    [
        'judul' => 'Pengguna Aktif',
        'nilai' => $statistik['pengguna_aktif'],
        'ikon' => 'bi-person-check-fill',
        'warna' => 'success'
    ],
    [
        'judul' => 'Pengguna Nonaktif',
        'nilai' => $statistik['pengguna_nonaktif'],
        'ikon' => 'bi-person-x-fill',
        'warna' => 'danger'
    ],
    [
        'judul' => 'Total Petugas',
        'nilai' => $statistik['total_petugas'],
        'ikon' => 'bi-person-badge-fill',
        'warna' => 'primary'
    ],
    [
        'judul' => 'Total Pelanggan',
        'nilai' => $statistik['total_pelanggan'],
        'ikon' => 'bi-person-fill',
        'warna' => 'warning'
    ]
];

?>

<div class="row row-cols-1 row-cols-sm-2
            row-cols-lg-3 row-cols-xl-5 g-3 mb-4">

    <?php foreach ($kartuStatistik as $kartu): ?>

        <div class="col">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">

                    <div class="d-flex
                                justify-content-between
                                align-items-center mb-3">

                        <div class="rounded-3 p-3
                                    bg-<?= $kartu['warna'] ?>-subtle
                                    text-<?= $kartu['warna'] ?>">

                            <i class="bi
                                <?= $kartu['ikon'] ?>
                                fs-5"></i>
                        </div>

                    </div>

                    <h3 class="fw-bold mb-1">

                        <?= number_format(
                            (int) $kartu['nilai'],
                            0,
                            ',',
                            '.'
                        ) ?>

                    </h3>

                    <p class="text-muted small mb-0">

                        <?= htmlspecialchars(
                            $kartu['judul'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </p>

                </div>
            </div>
        </div>

    <?php endforeach; ?>

</div>

<!-- Daftar pengguna -->
<div class="card border-0 shadow-sm">

    <div class="card-body p-3 p-md-4">

        <!-- Judul tabel dan tombol tambah -->
        <div class="d-flex flex-wrap
                    justify-content-between
                    align-items-center gap-3 mb-4">

            <div>
                <h5 class="fw-bold mb-1">
                    Daftar Pengguna
                </h5>

                <p class="text-muted small mb-0">
                    Informasi akun pengguna yang
                    terdaftar dalam sistem.
                </p>
            </div>

            <a href="index.php?page=pengguna-create"
               class="btn btn-success">

                <i class="bi bi-person-plus-fill me-1"></i>

                Tambah Petugas
            </a>

        </div>

        <!-- Pencarian dan filter pengguna -->
        <form method="GET"
              action="index.php"
              class="mb-4">

            <input type="hidden"
                   name="page"
                   value="pengguna">

            <div class="row g-3 align-items-end">

                <!-- Pencarian nama atau email -->
                <div class="col-12 col-md-6 col-xl-4">

                    <label for="keyword"
                           class="form-label fw-semibold">
                        Cari Pengguna
                    </label>

                    <div class="input-group">

                        <span class="input-group-text bg-white">
                            <i class="bi bi-search"></i>
                        </span>

                        <input type="search"
                               class="form-control"
                               id="keyword"
                               name="keyword"
                               maxlength="150"
                               placeholder="Cari nama atau email..."
                               value="<?= htmlspecialchars(
                                   $keyword,
                                   ENT_QUOTES,
                                   'UTF-8'
                               ) ?>">

                    </div>

                </div>

                <!-- Filter peran -->
                <div class="col-12 col-md-6 col-xl-3">

                    <label for="id_peran"
                           class="form-label fw-semibold">
                        Peran
                    </label>

                    <select class="form-select"
                            id="id_peran"
                            name="id_peran">

                        <option value="">
                            Semua Peran
                        </option>

                        <?php foreach ($daftarPeran as $peran): ?>

                            <option
                                value="<?= (int) $peran['id_peran'] ?>"

                                <?= $idPeran !== null
                                    && $idPeran ===
                                        (int) $peran['id_peran']
                                    ? 'selected'
                                    : '' ?>>

                                <?= htmlspecialchars(
                                    $peran['nama_peran'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Filter status akun -->
                <div class="col-12 col-md-6 col-xl-2">

                    <label for="status_aktif"
                           class="form-label fw-semibold">
                        Status Akun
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

                <!-- Tombol pencarian dan reset -->
                <div class="col-12 col-md-6 col-xl-3">

                    <div class="d-flex gap-2">

                        <button type="submit"
                                class="btn btn-success flex-fill">

                            <i class="bi bi-search me-1"></i>

                            Cari

                        </button>

                        <a href="index.php?page=pengguna"
                           class="btn btn-outline-secondary flex-fill">

                            <i class="bi bi-arrow-clockwise me-1"></i>

                            Reset

                        </a>

                    </div>

                </div>

            </div>

        </form>

        <!-- Informasi filter aktif -->
        <?php if (
            $keyword !== ''
            || $idPeran !== null
            || $statusAktif !== null
        ): ?>

            <div class="alert alert-light border
                        d-flex align-items-center gap-2
                        small mb-3">

                <i class="bi bi-funnel-fill text-success"></i>

                <span>
                    Menampilkan
                    <strong><?= count($daftarPengguna) ?></strong>
                    pengguna sesuai kriteria pencarian.
                </span>

            </div>

        <?php endif; ?>

        <!-- Tabel pengguna -->
        <div class="table-responsive">

            <table class="table table-hover
                          align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th scope="col">No.</th>
                        <th scope="col">Nama Pengguna</th>
                        <th scope="col">Email</th>
                        <th scope="col">Nomor Telepon</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Status</th>
                        <th scope="col">Tanggal Daftar</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($daftarPengguna)): ?>

                        <tr>
                            <td colspan="8"
                                class="text-center py-5">

                                <i class="bi bi-people
                                          fs-1 text-muted">
                                </i>

                                <h6 class="mt-3 mb-1">
                                    Data pengguna tidak ditemukan
                                </h6>

                                <p class="text-muted
                                          small mb-0">
                                    Belum ada pengguna yang
                                    sesuai dengan kriteria.
                                </p>

                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach (
                            $daftarPengguna
                            as $index => $pengguna
                        ): ?>

                            <?php

                            $id = (int) $pengguna[
                                'id_pengguna'
                            ];

                            $isAdmin = $pengguna[
                                'nama_peran'
                            ] === 'Admin';

                            $isAktif = (int) $pengguna[
                                'status_aktif'
                            ] === 1;

                            ?>

                            <tr>

                                <!-- Nomor urut -->
                                <td>
                                    <?= $index + 1 ?>
                                </td>

                                <!-- Nama pengguna -->
                                <td>
                                    <div class="d-flex
                                                align-items-center
                                                gap-2">

                                        <div class="rounded-circle
                                                    bg-success-subtle
                                                    text-success
                                                    p-2">

                                            <i class="bi
                                                bi-person-fill">
                                            </i>

                                        </div>

                                        <span class="fw-semibold">

                                            <?= htmlspecialchars(
                                                $pengguna['nama_lengkap'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </span>

                                    </div>
                                </td>

                                <!-- Email -->
                                <td>

                                    <?= htmlspecialchars(
                                        $pengguna['email'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </td>

                                <!-- Nomor telepon -->
                                <td>

                                    <?= htmlspecialchars(
                                        $pengguna['nomor_telepon'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </td>

                                <!-- Peran -->
                                <td>

                                    <span class="badge
                                                 text-bg-light
                                                 border">

                                        <?= htmlspecialchars(
                                            $pengguna['nama_peran'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </span>

                                </td>

                                <!-- Status -->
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

                                <!-- Tanggal daftar -->
                                <td class="text-nowrap">

                                    <?= date(
                                        'd/m/Y',
                                        strtotime(
                                            $pengguna['dibuat_pada']
                                        )
                                    ) ?>

                                </td>

                                <!-- Aksi -->
                                <td>

                                    <div class="d-flex gap-1">

                                        <a href="index.php?page=pengguna-detail&id=<?= $id ?>"
                                           class="btn btn-sm
                                                  btn-outline-success"
                                           title="Detail pengguna"
                                           aria-label="Detail pengguna">

                                            <i class="bi bi-eye"></i>

                                        </a>

                                        <?php if (!$isAdmin): ?>

                                            <a href="index.php?page=pengguna-edit&id=<?= $id ?>"
                                               class="btn btn-sm
                                                      btn-outline-warning"
                                               title="Edit pengguna"
                                               aria-label="Edit pengguna">

                                                <i class="bi bi-pencil-square"></i>

                                            </a>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <!-- Jumlah data yang ditampilkan -->
        <div class="text-muted small mt-3">

            Menampilkan
            <?= count($daftarPengguna) ?>
            pengguna.

        </div>

    </div>

</div>

<?php

require __DIR__ . '/../layouts/dashboard_footer.php';

?>