<?php

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$formatRupiah = static fn($value): string =>
    $value !== null
        ? 'Rp' . number_format(
            (float) $value,
            2,
            ',',
            '.'
        )
        : '-';

$warnaStatus = [
    'Diusulkan' => 'warning text-dark',
    'Disetujui' => 'success',
    'Dibebaskan' => 'secondary'
];

$kartuStatistik = [
    [
        'label' => 'Total Denda',
        'key' => 'total_denda',
        'icon' => 'bi-wallet2',
        'color' => 'primary'
    ],
    [
        'label' => 'Diusulkan',
        'key' => 'total_diusulkan',
        'icon' => 'bi-hourglass-split',
        'color' => 'warning'
    ],
    [
        'label' => 'Disetujui',
        'key' => 'total_disetujui',
        'icon' => 'bi-check-circle',
        'color' => 'success'
    ],
    [
        'label' => 'Dibebaskan',
        'key' => 'total_dibebaskan',
        'icon' => 'bi-shield-check',
        'color' => 'secondary'
    ]
];

require __DIR__
    . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="mb-4">

        <h4 class="fw-bold mb-1">

            <?= $isAdmin
                ? 'Persetujuan Denda'
                : 'Pengajuan Denda' ?>

        </h4>

        <p class="text-muted mb-0">

            <?= $isAdmin
                ? 'Tinjau dan tentukan keputusan terhadap usulan denda.'
                : 'Ajukan dan pantau denda penyewaan peralatan.' ?>

        </p>

    </div>

    <!-- Notifikasi -->
    <?php if (!empty($success)): ?>

        <div class="alert alert-success">

            <i class="bi bi-check-circle me-2"></i>

            <?= $escape($success) ?>

        </div>

    <?php endif; ?>

    <?php if (!empty($error)): ?>

        <div class="alert alert-danger">

            <i class="bi bi-exclamation-circle me-2"></i>

            <?= $escape($error) ?>

        </div>

    <?php endif; ?>

    <!-- Statistik denda -->
    <div class="row row-cols-1 row-cols-md-2
                row-cols-xl-4 g-3 mb-4">

        <?php foreach ($kartuStatistik as $kartu): ?>

            <div class="col">

                <div class="card border-0 shadow-sm h-100">

                    <div class="card-body p-3">

                        <div class="d-flex
                                    justify-content-between
                                    align-items-center gap-2">

                            <div>

                                <small class="text-muted">

                                    <?= $escape(
                                        $kartu['label']
                                    ) ?>

                                </small>

                                <h3 class="fw-bold mb-0 mt-2">

                                    <?= (int) (
                                        $statistik[
                                            $kartu['key']
                                        ] ?? 0
                                    ) ?>

                                </h3>

                            </div>

                            <div class="rounded-circle p-3
                                bg-<?= $escape(
                                    $kartu['color']
                                ) ?> bg-opacity-10">

                                <i class="bi <?= $escape(
                                    $kartu['icon']
                                ) ?> text-<?= $escape(
                                    $kartu['color']
                                ) ?> fs-4"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <!-- Kandidat pengajuan denda -->
    <?php if (!$isAdmin): ?>

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-2">

                    <i class="bi bi-exclamation-circle
                              text-warning me-2"></i>

                    Kandidat Pengajuan Denda

                </h5>

                <p class="text-muted small mb-4">

                    Daftar unit yang memenuhi kriteria
                    pengajuan denda keterlambatan,
                    kerusakan, atau kehilangan.

                </p>

                <?php if (empty($daftarKandidat)): ?>

                    <div class="text-center text-muted py-4">

                        <i class="bi bi-clipboard-check
                                  fs-1 text-success"></i>

                        <p class="mt-3 mb-0">

                            Tidak ada kandidat pengajuan denda.

                        </p>

                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table align-middle">

                            <thead class="table-light">

                                <tr>

                                    <th>Kode Penyewaan</th>
                                    <th>Pelanggan</th>
                                    <th>Unit Peralatan</th>
                                    <th>Keterlambatan</th>
                                    <th>Jenis Denda Tersedia</th>
                                    <th>Aksi</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach (
                                    $daftarKandidat as $item
                                ): ?>

                                    <tr>

                                        <td class="fw-semibold
                                                   text-success">

                                            <?= $escape(
                                                $item['kode_penyewaan']
                                            ) ?>

                                        </td>

                                        <td>

                                            <?= $escape(
                                                $item['nama_pelanggan']
                                            ) ?>

                                        </td>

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

                                            <?= (int) $item[
                                                'jumlah_hari_terlambat'
                                            ] ?> hari

                                        </td>

                                        <td>

                                            <?php if (
                                                (int) $item[
                                                    'boleh_denda_keterlambatan'
                                                ] === 1
                                            ): ?>

                                                <span class="badge
                                                    bg-warning text-dark">

                                                    Keterlambatan

                                                </span>

                                            <?php endif; ?>

                                            <?php if (
                                                (int) $item[
                                                    'boleh_denda_kerusakan'
                                                ] === 1
                                            ): ?>

                                                <span class="badge
                                                             bg-danger">

                                                    Kerusakan

                                                </span>

                                            <?php endif; ?>

                                            <?php if (
                                                (int) $item[
                                                    'boleh_denda_kehilangan'
                                                ] === 1
                                            ): ?>

                                                <span class="badge
                                                             bg-dark">

                                                    Kehilangan

                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <a
                                                href="index.php?page=denda-create&id=<?= (int) $item['id_detail_pengembalian'] ?>"
                                                class="btn btn-success
                                                       btn-sm text-nowrap"
                                            >

                                                <i class="bi bi-plus-circle
                                                          me-1"></i>

                                                Ajukan Denda

                                            </a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    <?php endif; ?>

    <!-- Daftar pengajuan denda -->
    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-4">

                <i class="bi bi-wallet2 text-success me-2"></i>

                Daftar Pengajuan Denda

            </h5>

            <!-- Pencarian dan filter -->
            <form method="GET"
                  action="index.php"
                  class="row g-3 align-items-end mb-4">

                <input type="hidden"
                       name="page"
                       value="denda">

                <div class="col-lg-4">

                    <label class="form-label"
                           for="keyword">

                        Pencarian

                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="keyword"
                        name="keyword"
                        maxlength="150"
                        placeholder="Kode sewa, pelanggan, atau unit..."
                        value="<?= $escape($keyword) ?>"
                    >

                </div>

                <div class="col-lg-3">

                    <label class="form-label"
                           for="status">

                        Status Denda

                    </label>

                    <select class="form-select"
                            id="status"
                            name="status">

                        <option value="">

                            Semua Status

                        </option>

                        <?php foreach (
                            $daftarStatus as $pilihan
                        ): ?>

                            <option
                                value="<?= $escape($pilihan) ?>"
                                <?= $status === $pilihan
                                    ? 'selected'
                                    : '' ?>
                            >

                                <?= $escape($pilihan) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-lg-3">

                    <label class="form-label"
                           for="jenis_denda">

                        Jenis Denda

                    </label>

                    <select class="form-select"
                            id="jenis_denda"
                            name="jenis_denda">

                        <option value="">

                            Semua Jenis

                        </option>

                        <?php foreach (
                            $daftarJenisDenda as $pilihan
                        ): ?>

                            <option
                                value="<?= $escape($pilihan) ?>"
                                <?= $jenisDenda === $pilihan
                                    ? 'selected'
                                    : '' ?>
                            >

                                <?= $escape($pilihan) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-lg-2">

                    <div class="d-flex gap-2">

                        <button type="submit"
                                class="btn btn-success">

                            <i class="bi bi-search me-1"></i>

                            Cari

                        </button>

                        <a href="index.php?page=denda"
                           class="btn btn-outline-secondary">

                            Reset

                        </a>

                    </div>

                </div>

            </form>

            <p class="text-muted small">

                Menampilkan <?= count($daftarDenda) ?>
                data pengajuan denda.

            </p>

            <?php if (empty($daftarDenda)): ?>

                <div class="text-center text-muted py-5">

                    <i class="bi bi-wallet2 fs-1"></i>

                    <p class="mt-3 mb-0">

                        Belum terdapat data pengajuan denda.

                    </p>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>No.</th>
                                <th>Kode Penyewaan</th>
                                <th>Unit Peralatan</th>
                                <th>Jenis Denda</th>

                                <?php if ($isAdmin): ?>

                                    <th>Petugas Pengusul</th>

                                <?php endif; ?>

                                <th>Nominal Usulan</th>
                                <th>Nominal Disetujui</th>
                                <th>Status</th>
                                <th>Aksi</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $daftarDenda as $index => $item
                            ): ?>

                                <tr>

                                    <td><?= $index + 1 ?></td>

                                    <td>

                                        <div class="fw-semibold
                                                    text-success">

                                            <?= $escape(
                                                $item['kode_penyewaan']
                                            ) ?>

                                        </div>

                                        <small class="text-muted">

                                            <?= $escape(
                                                $item['nama_pelanggan']
                                            ) ?>

                                        </small>

                                    </td>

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

                                        <?= $escape(
                                            $item['jenis_denda']
                                        ) ?>

                                    </td>

                                    <?php if ($isAdmin): ?>

                                        <td>

                                            <?= $escape(
                                                $item['nama_pengusul']
                                            ) ?>

                                        </td>

                                    <?php endif; ?>

                                    <td class="text-nowrap">

                                        <?= $formatRupiah(
                                            $item['nominal_usulan']
                                        ) ?>

                                    </td>

                                    <td class="fw-semibold text-nowrap">

                                        <?= $formatRupiah(
                                            $item['nominal_disetujui']
                                        ) ?>

                                    </td>

                                    <td>

                                        <span class="badge bg-<?= $escape(
                                            $warnaStatus[
                                                $item['status_denda']
                                            ] ?? 'secondary'
                                        ) ?>">

                                            <?= $escape(
                                                $item['status_denda']
                                            ) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <a
                                            href="index.php?page=denda-detail&id=<?= (int) $item['id_denda'] ?>"
                                            class="btn btn-sm
                                                   btn-outline-success
                                                   text-nowrap"
                                        >

                                            <i class="bi bi-eye me-1"></i>

                                            <?= $isAdmin
                                                && $item['status_denda']
                                                    === 'Diusulkan'
                                                ? 'Tinjau'
                                                : 'Detail' ?>

                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php

require __DIR__
    . '/../layouts/dashboard_footer.php';