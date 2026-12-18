<?php

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

if (empty($peralatanDipilih)) {
    $peralatanDipilih = [
        [
            'id_peralatan' => '',
            'jumlah' => 1
        ]
    ];
}

require __DIR__ . '/../layouts/dashboard_header.php';

?>

<div class="container-fluid px-0">

    <!-- Judul halaman -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>
            <h4 class="fw-bold mb-1">
                Pengajuan Penyewaan
            </h4>

            <p class="text-muted mb-0">
                Pilih peralatan dan tentukan periode penyewaan.
            </p>
        </div>

        <a href="index.php?page=katalog"
           class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left me-1"></i>
            Kembali ke Katalog

        </a>

    </div>

    <!-- Pesan kesalahan -->
    <?php if (!empty($error)): ?>

        <div class="alert alert-danger">

            <i class="bi bi-exclamation-circle me-2"></i>

            <?= $escape($error) ?>

        </div>

    <?php endif; ?>

    <?php if (!empty($errors)): ?>

        <div class="alert alert-danger">

            <ul class="mb-0">

                <?php foreach ($errors as $pesan): ?>

                    <li><?= $escape($pesan) ?></li>

                <?php endforeach; ?>

            </ul>

        </div>

    <?php endif; ?>

    <?php if (empty($daftarPeralatan)): ?>

        <div class="alert alert-warning">
            Belum ada peralatan aktif yang dapat diajukan.
        </div>

    <?php endif; ?>

    <form
        action="index.php?page=penyewaan-store"
        method="POST"
        id="formPenyewaan"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= $escape(Session::csrfToken()) ?>"
        >

        <div class="row g-4">

            <div class="col-lg-8">

                <!-- Informasi periode penyewaan -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-3">

                            <i class="bi bi-calendar-event
                                      text-success me-2"></i>

                            Periode Penyewaan

                        </h5>

                        <div class="row g-3">

                            <div class="col-md-6">

                                <label
                                    for="tanggal_mulai"
                                    class="form-label"
                                >
                                    Tanggal Mulai
                                    <span class="text-danger">*</span>
                                </label>

                                <input
                                    type="date"
                                    name="tanggal_mulai"
                                    id="tanggal_mulai"
                                    class="form-control"
                                    min="<?= date('Y-m-d') ?>"
                                    value="<?= $escape($tanggalMulai) ?>"
                                    required
                                >

                            </div>

                            <div class="col-md-6">

                                <label
                                    for="tanggal_selesai"
                                    class="form-label"
                                >
                                    Tanggal Selesai
                                    <span class="text-danger">*</span>
                                </label>

                                <input
                                    type="date"
                                    name="tanggal_selesai"
                                    id="tanggal_selesai"
                                    class="form-control"
                                    min="<?= date('Y-m-d') ?>"
                                    value="<?= $escape($tanggalSelesai) ?>"
                                    required
                                >

                            </div>

                        </div>

                    </div>

                </div>

                <!-- Daftar peralatan -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-3">

                            <i class="bi bi-backpack
                                      text-success me-2"></i>

                            Pilihan Peralatan

                        </h5>

                        <div id="daftarPilihan">

                            <?php foreach (
                                $peralatanDipilih as $index => $item
                            ): ?>

                                <div class="row g-3 align-items-end
                                            mb-3 pilihan-peralatan">

                                    <div class="col-md-7">

                                        <label class="form-label">
                                            Nama Peralatan
                                        </label>

                                        <select
                                            name="peralatan[<?= $index ?>][id_peralatan]"
                                            class="form-select select-peralatan"
                                            aria-label="Nama peralatan"
                                            required
                                        >

                                            <option value="">
                                                Pilih peralatan
                                            </option>

                                            <?php foreach (
                                                $daftarPeralatan as $alat
                                            ): ?>

                                                <option
                                                    value="<?= (int) $alat['id_peralatan'] ?>"
                                                    data-harga="<?= $escape($alat['harga_sewa_per_hari']) ?>"

                                                    <?= (string) $item['id_peralatan']
                                                        === (string) $alat['id_peralatan']
                                                        ? 'selected'
                                                        : '' ?>
                                                >

                                                    <?= $escape($alat['nama_peralatan']) ?>

                                                    - Rp<?= number_format(
                                                        (float) $alat['harga_sewa_per_hari'],
                                                        2,
                                                        ',',
                                                        '.'
                                                    ) ?>/hari

                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                    </div>

                                    <div class="col-md-3">

                                        <label class="form-label">
                                            Jumlah
                                        </label>

                                        <input
                                            type="number"
                                            name="peralatan[<?= $index ?>][jumlah]"
                                            class="form-control input-jumlah"
                                            aria-label="Jumlah unit"
                                            min="1"
                                            max="2147483647"
                                            step="1"
                                            value="<?= $escape($item['jumlah']) ?>"
                                            required
                                        >

                                    </div>

                                    <div class="col-md-2">

                                        <button
                                            type="button"
                                            class="btn btn-outline-danger
                                                   w-100 hapus-peralatan"
                                            aria-label="Hapus peralatan"
                                            title="Hapus peralatan"
                                        >

                                            <i class="bi bi-trash"></i>

                                        </button>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                        <button
                            type="button"
                            id="tambahPeralatan"
                            class="btn btn-outline-success"
                            <?= empty($daftarPeralatan)
                                ? 'disabled'
                                : '' ?>
                        >

                            <i class="bi bi-plus-circle me-1"></i>

                            Tambah Peralatan

                        </button>

                    </div>

                </div>

                <!-- Catatan penyewaan -->
                <div class="card border-0 shadow-sm">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-3">

                            <i class="bi bi-journal-text
                                      text-success me-2"></i>

                            Catatan Penyewaan

                        </h5>

                        <label for="catatan" class="form-label">
                            Catatan tambahan (opsional)
                        </label>

                        <textarea
                            name="catatan"
                            id="catatan"
                            class="form-control"
                            rows="4"
                            placeholder="Masukkan catatan jika diperlukan..."
                        ><?= $escape($catatan) ?></textarea>

                    </div>

                </div>

            </div>

            <!-- Ringkasan penyewaan -->
            <div class="col-lg-4">

                <div class="card border-0 shadow-sm">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">

                            Ringkasan Penyewaan

                        </h5>

                        <div class="d-flex
                                    justify-content-between mb-3">

                            <span class="text-muted">
                                Durasi
                            </span>

                            <span
                                class="fw-semibold"
                                id="ringkasanDurasi"
                            >
                                0 hari
                            </span>

                        </div>

                        <div class="d-flex
                                    justify-content-between mb-3">

                            <span class="text-muted">
                                Jenis peralatan
                            </span>

                            <span
                                class="fw-semibold"
                                id="ringkasanJenis"
                            >
                                0 jenis
                            </span>

                        </div>

                        <div class="d-flex
                                    justify-content-between mb-3">

                            <span class="text-muted">
                                Jumlah unit
                            </span>

                            <span
                                class="fw-semibold"
                                id="ringkasanUnit"
                            >
                                0 unit
                            </span>

                        </div>

                        <hr>

                        <p class="text-muted mb-1">
                            Estimasi Total Biaya
                        </p>

                        <h3
                            class="fw-bold text-success mb-4"
                            id="ringkasanBiaya"
                        >
                            Rp0
                        </h3>

                        <div class="alert alert-light
                                    border small">

                            <i class="bi bi-info-circle me-1"></i>

                            Ketersediaan peralatan akan diperiksa
                            kembali oleh sistem saat pengajuan dikirim.

                            Pembayaran dilakukan setelah pengajuan
                            dikonfirmasi oleh Petugas Administrasi.

                        </div>

                        <button
                            type="submit"
                            class="btn btn-success w-100 py-2"
                            <?= empty($daftarPeralatan)
                                ? 'disabled'
                                : '' ?>
                        >

                            <i class="bi bi-send me-2"></i>

                            Ajukan Penyewaan

                        </button>

                    </div>

                </div>

            </div>

        </div>

    </form>

</div>

<script>
    const daftarPilihan = document.getElementById(
        'daftarPilihan'
    );

    const tombolTambah = document.getElementById(
        'tambahPeralatan'
    );

    const tanggalMulai = document.getElementById(
        'tanggal_mulai'
    );

    const tanggalSelesai = document.getElementById(
        'tanggal_selesai'
    );

    const formatRupiah = new Intl.NumberFormat(
        'id-ID',
        {
            style: 'currency',
            currency: 'IDR'
        }
    );

    // Memperbarui nama input setiap baris.
    function perbaruiIndex() {
        const baris = daftarPilihan.querySelectorAll(
            '.pilihan-peralatan'
        );

        baris.forEach(function (item, index) {
            item.querySelector(
                '.select-peralatan'
            ).name = `peralatan[${index}][id_peralatan]`;

            item.querySelector(
                '.input-jumlah'
            ).name = `peralatan[${index}][jumlah]`;

            item.querySelector(
                '.hapus-peralatan'
            ).disabled = baris.length === 1;
        });
    }

    // Menghitung estimasi durasi dan biaya sewa.
    function hitungRingkasan() {
        const mulai = new Date(tanggalMulai.value);
        const selesai = new Date(tanggalSelesai.value);

        let durasi = 0;

        if (
            !isNaN(mulai.getTime())
            && !isNaN(selesai.getTime())
            && selesai >= mulai
        ) {
            durasi = Math.round(
                (selesai - mulai) / 86400000
            ) + 1;
        }

        let totalUnit = 0;
        let totalBiaya = 0;

        const jenisPeralatan = new Set();

        daftarPilihan.querySelectorAll(
            '.pilihan-peralatan'
        ).forEach(function (item) {

            const select = item.querySelector(
                '.select-peralatan'
            );

            const jumlah = Number(
                item.querySelector('.input-jumlah').value
            );

            if (
                !select.value
                || !Number.isInteger(jumlah)
                || jumlah <= 0
            ) {
                return;
            }

            const pilihan = select.options[
                select.selectedIndex
            ];

            const harga = Number(
                pilihan.dataset.harga || 0
            );

            jenisPeralatan.add(select.value);
            totalUnit += jumlah;
            totalBiaya += harga * jumlah * durasi;
        });

        document.getElementById(
            'ringkasanDurasi'
        ).textContent = durasi + ' hari';

        document.getElementById(
            'ringkasanJenis'
        ).textContent = jenisPeralatan.size + ' jenis';

        document.getElementById(
            'ringkasanUnit'
        ).textContent = totalUnit + ' unit';

        document.getElementById(
            'ringkasanBiaya'
        ).textContent = formatRupiah.format(totalBiaya);
    }

    // Menambahkan pilihan peralatan.
    tombolTambah.addEventListener(
        'click',
        function () {
            const barisPertama = daftarPilihan.querySelector(
                '.pilihan-peralatan'
            );

            const barisBaru = barisPertama.cloneNode(true);

            barisBaru.querySelector(
                '.select-peralatan'
            ).value = '';

            barisBaru.querySelector(
                '.input-jumlah'
            ).value = 1;

            daftarPilihan.appendChild(barisBaru);

            perbaruiIndex();
            hitungRingkasan();
        }
    );

    // Menghapus pilihan peralatan.
    daftarPilihan.addEventListener(
        'click',
        function (event) {
            const tombol = event.target.closest(
                '.hapus-peralatan'
            );

            if (!tombol || tombol.disabled) {
                return;
            }

            tombol.closest(
                '.pilihan-peralatan'
            ).remove();

            perbaruiIndex();
            hitungRingkasan();
        }
    );

    // Memperbarui estimasi ketika input berubah.
    daftarPilihan.addEventListener(
        'input',
        hitungRingkasan
    );

    daftarPilihan.addEventListener(
        'change',
        hitungRingkasan
    );

    tanggalMulai.addEventListener(
        'change',
        function () {
            tanggalSelesai.min = tanggalMulai.value;

            if (tanggalSelesai.value < tanggalMulai.value) {
                tanggalSelesai.value = tanggalMulai.value;
            }

            hitungRingkasan();
        }
    );

    tanggalSelesai.addEventListener(
        'change',
        hitungRingkasan
    );

    tanggalSelesai.min = tanggalMulai.value
        || tanggalMulai.min;

    perbaruiIndex();
    hitungRingkasan();
</script>

<?php

require __DIR__ . '/../layouts/dashboard_footer.php';

?>