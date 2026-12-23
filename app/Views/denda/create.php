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

$formatTanggal = static fn($value): string =>
    !empty($value)
        ? date('d/m/Y', strtotime($value))
        : '-';

$jenisDipilih = $old['jenis_denda']
    ?? ($jenisDendaTersedia[0] ?? '');

if (!in_array(
    $jenisDipilih,
    $jenisDendaTersedia,
    true
)) {
    $jenisDipilih = $jenisDendaTersedia[0] ?? '';
}

$nominal = $jenisDipilih === 'Keterlambatan'
    ? ($estimasiDendaKeterlambatan ?? '')
    : ($old['nominal_usulan'] ?? '');

require __DIR__
    . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap
                justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">

                Ajukan Denda

            </h4>

            <p class="text-muted mb-0">

                Ajukan denda berdasarkan hasil
                pengembalian peralatan.

            </p>

        </div>

        <a href="index.php?page=denda"
           class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left me-2"></i>

            Kembali

        </a>

    </div>

    <!-- Notifikasi kesalahan -->
    <?php if (!empty($error)): ?>

        <div class="alert alert-danger">

            <i class="bi bi-exclamation-circle me-2"></i>

            <?= $escape($error) ?>

        </div>

    <?php endif; ?>

    <div class="row g-4">

        <!-- Informasi dasar pengajuan -->
        <div class="col-lg-5">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-clipboard-data
                                  text-success me-2"></i>

                        Informasi Pengembalian

                    </h5>

                    <dl class="mb-0">

                        <dt class="text-muted small">

                            Kode Penyewaan

                        </dt>

                        <dd class="fw-semibold text-success mb-3">

                            <?= $escape(
                                $dasar['kode_penyewaan']
                            ) ?>

                        </dd>

                        <dt class="text-muted small">

                            Nama Pelanggan

                        </dt>

                        <dd class="mb-3">

                            <?= $escape(
                                $dasar['nama_pelanggan']
                            ) ?>

                        </dd>

                        <dt class="text-muted small">

                            Nama Peralatan

                        </dt>

                        <dd class="mb-3">

                            <?= $escape(
                                $dasar['nama_peralatan']
                            ) ?>

                        </dd>

                        <dt class="text-muted small">

                            Kode Unit

                        </dt>

                        <dd class="mb-3">

                            <?= $escape(
                                $dasar['kode_unit']
                            ) ?>

                        </dd>

                        <dt class="text-muted small">

                            Tanggal Jatuh Tempo

                        </dt>

                        <dd class="mb-3">

                            <?= $formatTanggal(
                                $dasar['tanggal_selesai']
                            ) ?>

                        </dd>

                        <dt class="text-muted small">

                            Tanggal Pencatatan Pengembalian

                        </dt>

                        <dd class="mb-3">

                            <?= $formatTanggal(
                                $dasar['tanggal_pengembalian']
                            ) ?>

                        </dd>

                        <dt class="text-muted small">

                            Status Pengembalian

                        </dt>

                        <dd class="mb-3">

                            <span class="badge bg-<?=
                                $dasar['status_pengembalian']
                                    === 'Hilang'
                                    ? 'danger'
                                    : 'success' ?>">

                                <?= $escape(
                                    $dasar['status_pengembalian']
                                ) ?>

                            </span>

                        </dd>

                        <dt class="text-muted small">

                            Jumlah Hari Keterlambatan

                        </dt>

                        <dd class="mb-3">

                            <?= (int) $dasar[
                                'jumlah_hari_terlambat'
                            ] ?> hari

                        </dd>

                        <dt class="text-muted small">

                            Tarif Denda per Hari

                        </dt>

                        <dd class="mb-3">

                            <?= $formatRupiah(
                                $dasar['denda_per_hari']
                            ) ?>

                        </dd>

                        <dt class="text-muted small">

                            Estimasi Denda Keterlambatan

                        </dt>

                        <dd class="fs-5 fw-bold text-success mb-0">

                            <?= $formatRupiah(
                                $estimasiDendaKeterlambatan
                            ) ?>

                        </dd>

                    </dl>

                </div>

            </div>

        </div>

        <!-- Formulir pengajuan denda -->
        <div class="col-lg-7">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-wallet2
                                  text-success me-2"></i>

                        Formulir Pengajuan Denda

                    </h5>

                    <form method="POST"
                          action="index.php?page=denda-store">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= $escape(
                                Session::csrfToken()
                            ) ?>"
                        >

                        <input
                            type="hidden"
                            name="id_detail_pengembalian"
                            value="<?= (int) $dasar[
                                'id_detail_pengembalian'
                            ] ?>"
                        >

                        <!-- Jenis denda -->
                        <div class="mb-4">

                            <label for="jenis_denda"
                                   class="form-label fw-semibold">

                                Jenis Denda

                                <span class="text-danger">*</span>

                            </label>

                            <select
                                id="jenis_denda"
                                name="jenis_denda"
                                class="form-select <?= isset(
                                    $errors['jenis_denda']
                                ) ? 'is-invalid' : '' ?>"
                                required
                            >

                                <?php foreach (
                                    $jenisDendaTersedia as $jenis
                                ): ?>

                                    <option
                                        value="<?= $escape($jenis) ?>"
                                        <?= $jenisDipilih === $jenis
                                            ? 'selected'
                                            : '' ?>
                                    >

                                        <?= $escape($jenis) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <?php if (
                                isset($errors['jenis_denda'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= $escape(
                                        $errors['jenis_denda']
                                    ) ?>

                                </div>

                            <?php endif; ?>

                        </div>

                        <!-- Nominal usulan -->
                        <div class="mb-4">

                            <label for="nominal_usulan"
                                   class="form-label fw-semibold">

                                Nominal Usulan

                                <span class="text-danger">*</span>

                            </label>

                            <div class="input-group">

                                <span class="input-group-text">

                                    Rp

                                </span>

                                <input
                                    type="number"
                                    id="nominal_usulan"
                                    name="nominal_usulan"
                                    min="0.01"
                                    max="9999999999.99"
                                    step="0.01"
                                    class="form-control <?= isset(
                                        $errors['nominal_usulan']
                                    ) ? 'is-invalid' : '' ?>"
                                    value="<?= $escape($nominal) ?>"
                                    data-estimasi="<?= $escape(
                                        $estimasiDendaKeterlambatan
                                    ) ?>"
                                    placeholder="Masukkan nominal"
                                >

                                <?php if (
                                    isset($errors['nominal_usulan'])
                                ): ?>

                                    <div class="invalid-feedback">

                                        <?= $escape(
                                            $errors['nominal_usulan']
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="form-text"
                                 id="petunjukNominal">

                                Nominal keterlambatan dihitung
                                otomatis oleh sistem.

                            </div>

                        </div>

                        <!-- Deskripsi denda -->
                        <div class="mb-4">

                            <label for="deskripsi"
                                   class="form-label fw-semibold">

                                Deskripsi Pengajuan

                            </label>

                            <textarea
                                id="deskripsi"
                                name="deskripsi"
                                rows="5"
                                maxlength="2000"
                                class="form-control <?= isset(
                                    $errors['deskripsi']
                                ) ? 'is-invalid' : '' ?>"
                                placeholder="Masukkan keterangan pengajuan denda..."
                            ><?= $escape(
                                $old['deskripsi'] ?? ''
                            ) ?></textarea>

                            <?php if (
                                isset($errors['deskripsi'])
                            ): ?>

                                <div class="invalid-feedback">

                                    <?= $escape(
                                        $errors['deskripsi']
                                    ) ?>

                                </div>

                            <?php endif; ?>

                            <div class="form-text">

                                Maksimal 2000 karakter.

                            </div>

                        </div>

                        <div class="alert alert-warning">

                            <i class="bi bi-info-circle me-2"></i>

                            Denda yang diajukan belum menjadi
                            tagihan pelanggan sampai disetujui
                            oleh Admin.

                        </div>

                        <!-- Tombol aksi -->
                        <div class="d-flex flex-wrap
                                    justify-content-end gap-2">

                            <a href="index.php?page=denda"
                               class="btn btn-outline-secondary">

                                Batal

                            </a>

                            <button type="submit"
                                    class="btn btn-success">

                                <i class="bi bi-send me-2"></i>

                                Ajukan Denda

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

<!-- Mengatur input nominal berdasarkan jenis denda -->
<script>

document.addEventListener('DOMContentLoaded', function () {

    const jenis = document.getElementById('jenis_denda');

    const nominal = document.getElementById('nominal_usulan');

    const petunjuk = document.getElementById('petunjukNominal');

    let nominalManual = jenis.value === 'Keterlambatan'
        ? ''
        : nominal.value;

    nominal.addEventListener('input', function () {

        if (jenis.value !== 'Keterlambatan') {

            nominalManual = nominal.value;

        }

    });

    function aturNominal() {

        if (jenis.value === 'Keterlambatan') {

            nominal.value = nominal.dataset.estimasi;

            nominal.readOnly = true;

            nominal.required = false;

            petunjuk.textContent =
                'Nominal dihitung otomatis berdasarkan '
                + 'jumlah hari terlambat dan tarif denda.';

        } else {

            nominal.value = nominalManual;

            nominal.readOnly = false;

            nominal.required = true;

            petunjuk.textContent =
                'Masukkan nominal berdasarkan '
                + 'hasil pemeriksaan dan laporan kejadian.';

        }

    }

    jenis.addEventListener('change', aturNominal);

    aturNominal();

});

</script>

<?php

require __DIR__
    . '/../layouts/dashboard_footer.php';