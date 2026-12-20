<?php

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$idPenyewaan = (int) $penyewaan['id_penyewaan'];

$pilihanLama = $old['pilihan_unit'] ?? [];

$warnaAlokasi = [
    'Dipesan' => 'primary',
    'Diserahkan' => 'info text-dark',
    'Dikembalikan' => 'success',
    'Hilang' => 'danger',
    'Dibatalkan' => 'secondary'
];

$persentase = $totalUnit > 0
    ? min(
        100,
        max(
            0,
            (int) round(
                $totalDialokasikan / $totalUnit * 100
            )
        )
    )
    : 0;

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap
                justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">
                Detail Alokasi Unit
            </h4>

            <p class="text-muted mb-0">
                Pilih unit inventaris sesuai kebutuhan penyewaan.
            </p>

        </div>

        <a
            href="index.php?page=alokasi-unit"
            class="btn btn-outline-secondary"
        >

            <i class="bi bi-arrow-left me-2"></i>

            Kembali

        </a>

    </div>

    <!-- Pesan keberhasilan -->
    <?php if (!empty($success)): ?>

        <div class="alert alert-success">

            <i class="bi bi-check-circle me-2"></i>

            <?= $escape($success) ?>

        </div>

    <?php endif; ?>

    <!-- Pesan kesalahan -->
    <?php if (!empty($error)): ?>

        <div class="alert alert-danger">

            <i class="bi bi-exclamation-circle me-2"></i>

            <?= $escape($error) ?>

        </div>

    <?php endif; ?>

    <?php if (isset($errors['pilihan_unit'])): ?>

        <div class="alert alert-danger">

            <?= $escape($errors['pilihan_unit']) ?>

        </div>

    <?php endif; ?>

    <div class="row g-4">

        <!-- Kolom utama -->
        <div class="col-lg-8">

            <!-- Informasi penyewaan -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-calendar-check
                                  text-success me-2"></i>

                        Informasi Penyewaan

                    </h5>

                    <div class="row g-3">

                        <div class="col-md-6">

                            <small class="text-muted">
                                Kode Penyewaan
                            </small>

                            <div class="fw-semibold text-success">

                                <?= $escape(
                                    $penyewaan['kode_penyewaan']
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Nama Pelanggan
                            </small>

                            <div class="fw-semibold">

                                <?= $escape(
                                    $penyewaan['nama_pelanggan']
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Tanggal Mulai
                            </small>

                            <div class="fw-semibold">

                                <?= date(
                                    'd/m/Y',
                                    strtotime(
                                        $penyewaan['tanggal_mulai']
                                    )
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Tanggal Selesai
                            </small>

                            <div class="fw-semibold">

                                <?= date(
                                    'd/m/Y',
                                    strtotime(
                                        $penyewaan['tanggal_selesai']
                                    )
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Status Penyewaan
                            </small>

                            <div>

                                <span class="badge bg-primary">

                                    <?= $escape(
                                        $penyewaan['status_penyewaan']
                                    ) ?>

                                </span>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <small class="text-muted">
                                Status Pembayaran
                            </small>

                            <div>

                                <span class="badge bg-success">

                                    <?= $escape(
                                        $pembayaran['status_pembayaran']
                                    ) ?>

                                </span>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

            <!-- Formulir pemilihan unit -->
            <?php if ($bolehAlokasi): ?>

                <form
                    action="index.php?page=alokasi-unit-store"
                    method="POST"
                    id="formAlokasi"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= $escape(
                            Session::csrfToken()
                        ) ?>"
                    >

                    <input
                        type="hidden"
                        name="id_penyewaan"
                        value="<?= $idPenyewaan ?>"
                    >

                    <?php foreach (
                        $detailPeralatan as $item
                    ): ?>

                        <?php

                        $idDetail = (int) (
                            $item['id_detail_penyewaan']
                        );

                        $jumlah = (int) $item['jumlah'];

                        $dialokasikan = (int) (
                            $item['jumlah_dialokasikan']
                        );

                        $sisa = (int) $item['sisa_unit'];

                        $unitTersedia =
                            $item['unit_tersedia'];

                        $keyError = 'unit_' . $idDetail;

                        $pilihanSebelumnya =
                            $pilihanLama[$idDetail] ?? [];

                        ?>

                        <div
                            class="card border-0 shadow-sm mb-4
                                   kelompok-unit"
                            data-limit="<?= $sisa ?>"
                        >

                            <div class="card-body p-4">

                                <!-- Informasi jenis peralatan -->
                                <div class="d-flex flex-wrap
                                            justify-content-between
                                            align-items-start gap-3 mb-3">

                                    <div>

                                        <h5 class="fw-bold mb-1">

                                            <i class="bi bi-backpack
                                                      text-success me-2">
                                            </i>

                                            <?= $escape(
                                                $item['nama_peralatan']
                                            ) ?>

                                        </h5>

                                        <small class="text-muted">

                                            <?= $escape(
                                                $item['nama_kategori']
                                            ) ?>

                                        </small>

                                    </div>

                                    <?php if ($sisa === 0): ?>

                                        <span class="badge bg-success">
                                            Alokasi Lengkap
                                        </span>

                                    <?php else: ?>

                                        <span class="badge
                                                     bg-warning
                                                     text-dark">

                                            Sisa <?= $sisa ?> unit

                                        </span>

                                    <?php endif; ?>

                                </div>

                                <!-- Ringkasan kebutuhan -->
                                <div class="row g-3 mb-3">

                                    <div class="col-4">

                                        <div class="bg-light
                                                    rounded p-3
                                                    text-center">

                                            <small class="text-muted">
                                                Dibutuhkan
                                            </small>

                                            <div class="fw-bold fs-5">

                                                <?= $jumlah ?>

                                            </div>

                                        </div>

                                    </div>

                                    <div class="col-4">

                                        <div class="bg-light
                                                    rounded p-3
                                                    text-center">

                                            <small class="text-muted">
                                                Dialokasikan
                                            </small>

                                            <div class="fw-bold
                                                        fs-5 text-success">

                                                <?= $dialokasikan ?>

                                            </div>

                                        </div>

                                    </div>

                                    <div class="col-4">

                                        <div class="bg-light
                                                    rounded p-3
                                                    text-center">

                                            <small class="text-muted">
                                                Sisa
                                            </small>

                                            <div class="fw-bold fs-5">

                                                <?= $sisa ?>

                                            </div>

                                        </div>

                                    </div>

                                </div>

                                <!-- Pesan validasi -->
                                <?php if (
                                    isset($errors[$keyError])
                                ): ?>

                                    <div class="alert alert-danger small">

                                        <?= $escape(
                                            $errors[$keyError]
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                                <?php if ($sisa === 0): ?>

                                    <div class="alert alert-success mb-0">

                                        <i class="bi bi-check-circle me-2">
                                        </i>

                                        Seluruh kebutuhan unit
                                        telah dialokasikan.

                                    </div>

                                <?php elseif (
                                    empty($unitTersedia)
                                ): ?>

                                    <div class="alert alert-warning mb-0">

                                        <i class="bi
                                                  bi-exclamation-triangle
                                                  me-2"></i>

                                        Tidak ada kandidat unit
                                        yang tersedia pada periode ini.

                                    </div>

                                <?php else: ?>

                                    <!-- Daftar kandidat unit -->
                                    <div class="d-flex
                                                justify-content-between
                                                align-items-center mb-3">

                                        <h6 class="fw-semibold mb-0">
                                            Pilih Unit Inventaris
                                        </h6>

                                        <small class="text-muted">

                                            Dipilih

                                            <strong
                                                class="jumlah-pilihan"
                                            >
                                                0
                                            </strong>

                                            / <?= $sisa ?> unit

                                        </small>

                                    </div>

                                    <div class="table-responsive">

                                        <table
                                            class="table table-hover
                                                   align-middle mb-0"
                                        >

                                            <thead class="table-light">

                                                <tr>

                                                    <th>Pilih</th>
                                                    <th>Kode Unit</th>
                                                    <th>Kondisi</th>
                                                    <th>Status</th>

                                                </tr>

                                            </thead>

                                            <tbody>

                                                <?php foreach (
                                                    $unitTersedia as $unit
                                                ): ?>

                                                    <?php

                                                    $idUnit = (int) (
                                                        $unit['id_unit']
                                                    );

                                                    $checkboxId =
                                                        'unit-'
                                                        . $idDetail
                                                        . '-'
                                                        . $idUnit;

                                                    ?>

                                                    <tr>

                                                        <td>

                                                            <input
                                                                type="checkbox"
                                                                class="form-check-input pilihan-unit"
                                                                name="pilihan_unit[<?= $idDetail ?>][]"
                                                                id="<?= $checkboxId ?>"
                                                                value="<?= $idUnit ?>"
                                                                <?= in_array(
                                                                    (string) $idUnit,
                                                                    $pilihanSebelumnya,
                                                                    true
                                                                )
                                                                    ? 'checked'
                                                                    : '' ?>
                                                            >

                                                        </td>

                                                        <td>

                                                            <label
                                                                for="<?= $checkboxId ?>"
                                                                class="fw-semibold
                                                                       text-success"
                                                            >

                                                                <?= $escape(
                                                                    $unit['kode_unit']
                                                                ) ?>

                                                            </label>

                                                        </td>

                                                        <td>

                                                            <span
                                                                class="badge
                                                                    <?= $unit['kondisi_unit']
                                                                        === 'Baik'
                                                                        ? 'bg-success'
                                                                        : 'bg-warning text-dark' ?>"
                                                            >

                                                                <?= $escape(
                                                                    $unit['kondisi_unit']
                                                                ) ?>

                                                            </span>

                                                        </td>

                                                        <td>

                                                            <span
                                                                class="badge
                                                                       bg-success
                                                                       bg-opacity-10
                                                                       text-success"
                                                            >

                                                                <?= $escape(
                                                                    $unit['status_operasional']
                                                                ) ?>

                                                            </span>

                                                        </td>

                                                    </tr>

                                                <?php endforeach; ?>

                                            </tbody>

                                        </table>

                                    </div>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                    <!-- Tombol simpan alokasi -->
                    <div class="card border-0 shadow-sm mb-4">

                        <div class="card-body p-4">

                            <div class="d-flex flex-wrap
                                        justify-content-between
                                        align-items-center gap-3">

                                <div>

                                    <small class="text-muted">
                                        Total unit dipilih
                                    </small>

                                    <div class="fw-bold fs-5">

                                        <span id="totalPilihan">
                                            0
                                        </span>

                                        unit

                                    </div>

                                </div>

                                <button
                                    type="submit"
                                    id="btnSimpanAlokasi"
                                    class="btn btn-success"
                                >

                                    <i class="bi bi-check-circle me-2">
                                    </i>

                                    Simpan Alokasi

                                </button>

                            </div>

                        </div>

                    </div>

                </form>

            <?php endif; ?>

            <!-- Riwayat alokasi -->
            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-clock-history
                                  text-success me-2"></i>

                        Daftar Unit yang Dialokasikan

                    </h5>

                    <?php if (empty($daftarAlokasi)): ?>

                        <div class="text-center py-4">

                            <i class="bi bi-box-seam
                                      fs-1 text-secondary">
                            </i>

                            <p class="text-muted mt-2 mb-0">

                                Belum ada unit yang dialokasikan.

                            </p>

                        </div>

                    <?php else: ?>

                        <div class="table-responsive">

                            <table class="table table-hover align-middle">

                                <thead class="table-light">

                                    <tr>

                                        <th>Kode Unit</th>
                                        <th>Peralatan</th>
                                        <th>Petugas</th>
                                        <th>Tanggal Alokasi</th>
                                        <th>Status</th>

                                    </tr>

                                </thead>

                                <tbody>

                                    <?php foreach (
                                        $daftarAlokasi as $alokasi
                                    ): ?>

                                        <?php

                                        $statusAlokasi =
                                            $alokasi['status_alokasi'];

                                        $warna =
                                            $warnaAlokasi[$statusAlokasi]
                                            ?? 'secondary';

                                        ?>

                                        <tr>

                                            <td class="fw-semibold
                                                       text-success">

                                                <?= $escape(
                                                    $alokasi['kode_unit']
                                                ) ?>

                                            </td>

                                            <td>

                                                <?= $escape(
                                                    $alokasi['nama_peralatan']
                                                ) ?>

                                            </td>

                                            <td>

                                                <?= $escape(
                                                    $alokasi['nama_petugas_alokasi']
                                                ) ?>

                                            </td>

                                            <td class="text-nowrap">

                                                <?= date(
                                                    'd/m/Y H:i',
                                                    strtotime(
                                                        $alokasi['tanggal_alokasi']
                                                    )
                                                ) ?>

                                            </td>

                                            <td>

                                                <span
                                                    class="badge
                                                           bg-<?= $escape($warna) ?>"
                                                >

                                                    <?= $escape(
                                                        $statusAlokasi
                                                    ) ?>

                                                </span>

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

        <!-- Ringkasan alokasi -->
        <div class="col-lg-4">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">
                        Ringkasan Alokasi
                    </h5>

                    <div class="d-flex
                                justify-content-between mb-3">

                        <span class="text-muted">
                            Total Kebutuhan
                        </span>

                        <strong>

                            <?= (int) $totalUnit ?> unit

                        </strong>

                    </div>

                    <div class="d-flex
                                justify-content-between mb-3">

                        <span class="text-muted">
                            Sudah Dialokasikan
                        </span>

                        <strong class="text-success">

                            <?= (int) $totalDialokasikan ?> unit

                        </strong>

                    </div>

                    <div class="d-flex
                                justify-content-between mb-3">

                        <span class="text-muted">
                            Sisa Kebutuhan
                        </span>

                        <strong>

                            <?= (int) $totalSisa ?> unit

                        </strong>

                    </div>

                    <hr>

                    <!-- Progres alokasi -->
                    <div class="d-flex
                                justify-content-between mb-2">

                        <small class="text-muted">
                            Progres Alokasi
                        </small>

                        <strong>

                            <?= $persentase ?>%

                        </strong>

                    </div>

                    <div
                        class="progress mb-4"
                        style="height: 10px;"
                    >

                        <div
                            class="progress-bar bg-success"
                            role="progressbar"
                            style="width: <?= $persentase ?>%;"
                            aria-label="Progres alokasi"
                            aria-valuenow="<?= $persentase ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"
                        >
                        </div>

                    </div>

                    <?php if ($bolehAlokasi): ?>

                        <div class="alert alert-warning
                                    small mb-0">

                            <i class="bi bi-info-circle me-2"></i>

                            Sistem akan memeriksa kembali
                            ketersediaan unit dan kemungkinan
                            bentrok dengan reservasi lain
                            sebelum alokasi disimpan.

                        </div>

                    <?php elseif (
                        $totalUnit > 0
                        && $totalSisa === 0
                        && $totalDialokasikan === $totalUnit
                    ): ?>

                        <div class="alert alert-success mb-0">

                            <i class="bi bi-check-circle me-2"></i>

                            Seluruh kebutuhan unit telah
                            dialokasikan. Penyewaan dapat
                            dilanjutkan ke tahap pemeriksaan
                            dan penyerahan peralatan.

                        </div>

                    <?php else: ?>

                        <div class="alert alert-secondary mb-0">

                            Alokasi tidak dapat dilakukan.
                            Periksa kembali data penyewaan.

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('formAlokasi');

    if (!form) {
        return;
    }

    const kelompokUnit =
        form.querySelectorAll('.kelompok-unit');

    const totalPilihan =
        document.getElementById('totalPilihan');

    const tombolSimpan =
        document.getElementById('btnSimpanAlokasi');

    /**
     * Menghitung dan membatasi unit yang dipilih.
     */
    function perbaruiPilihan() {

        let total = 0;

        let melebihiBatas = false;

        kelompokUnit.forEach(function (kelompok) {

            const batas = Number(
                kelompok.dataset.limit
            );

            const checkbox =
                kelompok.querySelectorAll('.pilihan-unit');

            const jumlahTerpilih =
                kelompok.querySelectorAll(
                    '.pilihan-unit:checked'
                ).length;

            const jumlahPilihan =
                kelompok.querySelector('.jumlah-pilihan');

            total += jumlahTerpilih;

            if (jumlahTerpilih > batas) {
                melebihiBatas = true;
            }

            if (jumlahPilihan) {
                jumlahPilihan.textContent =
                    jumlahTerpilih;
            }

            // Menonaktifkan pilihan tambahan
            // jika batas kebutuhan telah tercapai.
            checkbox.forEach(function (input) {

                input.disabled =
                    !input.checked
                    && jumlahTerpilih >= batas;
            });

        });

        totalPilihan.textContent = total;

        tombolSimpan.disabled =
            total === 0 || melebihiBatas;
    }

    // Memperbarui jumlah pilihan saat checkbox berubah.
    form.addEventListener('change', perbaruiPilihan);

    // Konfirmasi sebelum menyimpan alokasi.
    form.addEventListener('submit', function (event) {

        perbaruiPilihan();

        if (tombolSimpan.disabled) {
            event.preventDefault();
            return;
        }

        const setuju = window.confirm(
            'Simpan unit inventaris yang telah dipilih?'
        );

        if (!setuju) {
            event.preventDefault();
        }

    });

    // Memeriksa kondisi awal formulir.
    perbaruiPilihan();

});

</script>

<?php

require __DIR__ . '/../layouts/dashboard_footer.php';

?>