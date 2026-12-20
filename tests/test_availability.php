<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Pengujian hanya dapat dijalankan melalui CLI.');
}

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../app/Models/Ketersediaan.php';
require_once __DIR__ . '/../app/Services/KetersediaanService.php';

$lulus = 0;
$gagal = 0;

function periksa(
    string $nama,
    bool $hasil
): void {
    global $lulus, $gagal;

    if ($hasil) {
        $lulus++;

        echo "[LULUS] {$nama}" . PHP_EOL;
    } else {
        $gagal++;

        echo "[GAGAL] {$nama}" . PHP_EOL;
    }
}

function judul(string $nama): void
{
    echo PHP_EOL;
    echo str_repeat('=', 60) . PHP_EOL;
    echo $nama . PHP_EOL;
    echo str_repeat('=', 60) . PHP_EOL;
}

function tanggal(int $offset): string
{
    return (new DateTimeImmutable('today'))
        ->modify("+{$offset} days")
        ->format('Y-m-d');
}

function jalankanInsert(
    PDO $connection,
    string $sql,
    array $params
): int {
    $stmt = $connection->prepare($sql);
    $stmt->execute($params);

    return (int) $connection->lastInsertId();
}

function buatPenyewaan(
    PDO $connection,
    int $idPelanggan,
    int $idPeralatan,
    int $jumlah,
    string $mulai,
    string $selesai,
    string $status
): array {
    $kode = 'TEST-' . bin2hex(random_bytes(6));

    $idPenyewaan = jalankanInsert(
        $connection,
        "INSERT INTO penyewaan (
            kode_penyewaan,
            id_pelanggan,
            id_pembuat,
            tanggal_mulai,
            tanggal_selesai,
            status_penyewaan
        ) VALUES (?, ?, ?, ?, ?, ?)",
        [
            $kode,
            $idPelanggan,
            $idPelanggan,
            $mulai,
            $selesai,
            $status
        ]
    );

    $idDetail = jalankanInsert(
        $connection,
        "INSERT INTO detail_penyewaan (
            id_penyewaan,
            id_peralatan,
            jumlah,
            harga_sewa_per_hari,
            denda_per_hari
        ) VALUES (?, ?, ?, ?, ?)",
        [
            $idPenyewaan,
            $idPeralatan,
            $jumlah,
            50000,
            25000
        ]
    );

    return [
        'id_penyewaan' => $idPenyewaan,
        'id_detail' => $idDetail
    ];
}

function buatAlokasi(
    PDO $connection,
    int $idDetail,
    int $idUnit,
    int $idPetugas
): int {
    return jalankanInsert(
        $connection,
        "INSERT INTO alokasi_unit (
            id_detail_penyewaan,
            id_unit,
            id_petugas_alokasi,
            status_alokasi
        ) VALUES (?, ?, ?, 'Dipesan')",
        [
            $idDetail,
            $idUnit,
            $idPetugas
        ]
    );
}

function ubahStatusPenyewaan(
    PDO $connection,
    int $idPenyewaan,
    string $status
): void {
    $stmt = $connection->prepare(
        "UPDATE penyewaan
         SET status_penyewaan = ?
         WHERE id_penyewaan = ?"
    );

    $stmt->execute([
        $status,
        $idPenyewaan
    ]);

    if ($status === 'Dibatalkan') {
        $stmt = $connection->prepare(
            "UPDATE alokasi_unit au
             INNER JOIN detail_penyewaan dp
                 ON au.id_detail_penyewaan =
                    dp.id_detail_penyewaan
             SET au.status_alokasi = 'Dibatalkan'
             WHERE dp.id_penyewaan = ?"
        );

        $stmt->execute([$idPenyewaan]);
    }
}

$connection = null;

try {
    $database = new Database();

    $connection = $database->getConnection();

    $service = new KetersediaanService(
        $connection
    );

    $connection->beginTransaction();

    /*
     * Mengambil akun pelanggan dan petugas gudang
     * yang telah tersedia.
     */
    $idPelanggan = (int) $connection->query(
        "SELECT p.id_pengguna
         FROM pengguna p
         INNER JOIN peran r
             ON p.id_peran = r.id_peran
         WHERE r.nama_peran = 'Pelanggan'
             AND p.status_aktif = 1
         ORDER BY p.id_pengguna
         LIMIT 1"
    )->fetchColumn();

    $idPetugas = (int) $connection->query(
        "SELECT p.id_pengguna
         FROM pengguna p
         INNER JOIN peran r
             ON p.id_peran = r.id_peran
         WHERE r.nama_peran = 'Petugas Gudang'
             AND p.status_aktif = 1
         ORDER BY p.id_pengguna
         LIMIT 1"
    )->fetchColumn();

    if ($idPelanggan <= 0 || $idPetugas <= 0) {
        throw new RuntimeException(
            'Akun pelanggan atau petugas gudang '
            . 'untuk pengujian belum tersedia.'
        );
    }

    /*
     * Membuat kategori dan peralatan khusus
     * agar tidak mengganggu data katalog asli.
     */
    $suffix = bin2hex(random_bytes(4));

    $idKategori = jalankanInsert(
        $connection,
        "INSERT INTO kategori (
            nama_kategori,
            deskripsi,
            status_aktif
        ) VALUES (?, ?, 1)",
        [
            'Kategori Test ' . $suffix,
            'Data sementara untuk pengujian DAA'
        ]
    );

    $idPeralatan = jalankanInsert(
        $connection,
        "INSERT INTO peralatan (
            id_kategori,
            nama_peralatan,
            harga_sewa_per_hari,
            denda_per_hari,
            status_aktif
        ) VALUES (?, ?, ?, ?, 1)",
        [
            $idKategori,
            'Peralatan Test ' . $suffix,
            50000,
            25000
        ]
    );

    /*
     * Membuat empat unit:
     * 1. Baik dan Siap
     * 2. Rusak Ringan dan Siap
     * 3. Rusak Berat dan Perawatan
     * 4. Baik dan Perawatan
     */
    $dataUnit = [
        ['Baik', 'Siap'],
        ['Rusak Ringan', 'Siap'],
        ['Rusak Berat', 'Perawatan'],
        ['Baik', 'Perawatan']
    ];

    $idUnits = [];

    foreach ($dataUnit as $index => $unit) {
        $idUnits[] = jalankanInsert(
            $connection,
            "INSERT INTO unit_inventaris (
                id_peralatan,
                kode_unit,
                kondisi_unit,
                status_operasional
            ) VALUES (?, ?, ?, ?)",
            [
                $idPeralatan,
                'TEST-' . $suffix . '-' . ($index + 1),
                $unit[0],
                $unit[1]
            ]
        );
    }

    judul('A. PENGUJIAN INTERVAL TANGGAL');

    periksa(
        'Periode tidak bertabrakan',
        !$service->periodeBertabrakan(
            tanggal(1),
            tanggal(3),
            tanggal(4),
            tanggal(6)
        )
    );

    periksa(
        'Periode sama persis',
        $service->periodeBertabrakan(
            tanggal(1),
            tanggal(3),
            tanggal(1),
            tanggal(3)
        )
    );

    periksa(
        'Periode bertabrakan sebagian',
        $service->periodeBertabrakan(
            tanggal(1),
            tanggal(4),
            tanggal(3),
            tanggal(6)
        )
    );

    periksa(
        'Periode berada di dalam periode lain',
        $service->periodeBertabrakan(
            tanggal(1),
            tanggal(8),
            tanggal(3),
            tanggal(5)
        )
    );

    periksa(
        'Tanggal batas yang sama dianggap bentrok',
        $service->periodeBertabrakan(
            tanggal(1),
            tanggal(3),
            tanggal(3),
            tanggal(6)
        )
    );

    judul('B. PENGUJIAN DURASI');

    periksa(
        'Durasi satu hari',
        $service->hitungDurasi(
            tanggal(1),
            tanggal(1)
        ) === 1
    );

    periksa(
        'Durasi lima hari inklusif',
        $service->hitungDurasi(
            tanggal(1),
            tanggal(5)
        ) === 5
    );

    $exceptionTerjadi = false;

    try {
        $service->hitungDurasi(
            tanggal(5),
            tanggal(1)
        );
    } catch (InvalidArgumentException $e) {
        $exceptionTerjadi = true;
    }

    periksa(
        'Durasi dengan periode terbalik ditolak',
        $exceptionTerjadi
    );

    judul('C. PENGUJIAN VALIDASI INPUT');

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        'tanggal-salah',
        tanggal(5),
        1
    );

    periksa(
        'Format tanggal tidak valid ditolak',
        $hasil['success'] === false
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        '2026-02-30',
        tanggal(5),
        1
    );

    periksa(
        'Tanggal kalender tidak valid ditolak',
        $hasil['success'] === false
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(5),
        tanggal(1),
        1
    );

    periksa(
        'Tanggal selesai sebelum mulai ditolak',
        $hasil['success'] === false
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(1),
        tanggal(5),
        0
    );

    periksa(
        'Jumlah nol ditolak',
        $hasil['success'] === false
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(1),
        tanggal(5),
        -1
    );

    periksa(
        'Jumlah negatif ditolak',
        $hasil['success'] === false
    );

    $hasil = $service->cekKetersediaan(
        0,
        tanggal(1),
        tanggal(5),
        1
    );

    periksa(
        'ID peralatan tidak valid ditolak',
        $hasil['success'] === false
    );

    $hasil = $service->cekKetersediaan(
        2147483647,
        tanggal(1),
        tanggal(5),
        1
    );

    periksa(
        'Peralatan tidak ditemukan ditolak',
        $hasil['success'] === false
    );

    judul('D. PENGUJIAN KONDISI UNIT DAN BIAYA');

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(1),
        tanggal(3),
        2
    );

    periksa(
        'Pengecekan ketersediaan berhasil',
        $hasil['success'] === true
    );

    periksa(
        'Jumlah unit fisik adalah empat',
        ($hasil['jumlah_unit_fisik'] ?? 0) === 4
    );

    periksa(
        'Jumlah unit layak adalah dua',
        ($hasil['jumlah_unit_layak'] ?? 0) === 2
    );

    periksa(
        'Unit Baik dan Rusak Ringan berstatus Siap dihitung',
        ($hasil['jumlah_tersedia'] ?? 0) === 2
    );

    periksa(
        'Permintaan dua unit dapat dipenuhi',
        $hasil['tersedia'] === true
    );

    periksa(
        'Durasi transaksi adalah tiga hari',
        ($hasil['durasi_hari'] ?? 0) === 3
    );

    periksa(
        'Estimasi biaya dua unit selama tiga hari',
        abs(
            (float) ($hasil['estimasi_total_biaya'] ?? 0)
            - 300000
        ) < 0.01
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(1),
        tanggal(3),
        3
    );

    periksa(
        'Permintaan melebihi stok ditolak',
        $hasil['success'] === true
            && $hasil['tersedia'] === false
            && $hasil['jumlah_tersedia'] === 2
    );

    judul('E. PENGUJIAN RESERVASI');

    $sewa = buatPenyewaan(
        $connection,
        $idPelanggan,
        $idPeralatan,
        1,
        tanggal(2),
        tanggal(4),
        'Menunggu'
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(2),
        tanggal(4),
        2
    );

    periksa(
        'Pengajuan Menunggu belum mengunci kapasitas',
        $hasil['success'] === true
            && $hasil['jumlah_tersedia'] === 2
    );

    ubahStatusPenyewaan(
        $connection,
        $sewa['id_penyewaan'],
        'Dikonfirmasi'
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(2),
        tanggal(4),
        1
    );

    periksa(
        'Reservasi tanpa alokasi mengurangi kapasitas',
        $hasil['success'] === true
            && $hasil['jumlah_tersedia'] === 1
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(2),
        tanggal(4),
        2
    );

    periksa(
        'Reservasi dikonfirmasi mencegah overbooking',
        $hasil['success'] === true
            && $hasil['tersedia'] === false
    );

    buatAlokasi(
        $connection,
        $sewa['id_detail'],
        $idUnits[0],
        $idPetugas
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(2),
        tanggal(4),
        1
    );

    periksa(
        'Reservasi dengan alokasi tidak dihitung ganda',
        $hasil['success'] === true
            && $hasil['jumlah_tersedia'] === 1
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(5),
        tanggal(6),
        2
    );

    periksa(
        'Periode sesudah reservasi tetap tersedia',
        $hasil['success'] === true
            && $hasil['jumlah_tersedia'] === 2
    );

    ubahStatusPenyewaan(
        $connection,
        $sewa['id_penyewaan'],
        'Dibatalkan'
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(2),
        tanggal(4),
        2
    );

    periksa(
        'Pembatalan transaksi melepaskan kapasitas',
        $hasil['success'] === true
            && $hasil['jumlah_tersedia'] === 2
    );

    judul('F. PENGUJIAN ALOKASI TERFRAGMENTASI');

    $sewaA = buatPenyewaan(
        $connection,
        $idPelanggan,
        $idPeralatan,
        1,
        tanggal(10),
        tanggal(12),
        'Dikonfirmasi'
    );

    buatAlokasi(
        $connection,
        $sewaA['id_detail'],
        $idUnits[0],
        $idPetugas
    );

    $sewaB = buatPenyewaan(
        $connection,
        $idPelanggan,
        $idPeralatan,
        1,
        tanggal(13),
        tanggal(15),
        'Dikonfirmasi'
    );

    buatAlokasi(
        $connection,
        $sewaB['id_detail'],
        $idUnits[1],
        $idPetugas
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(11),
        tanggal(14),
        1
    );

    periksa(
        'Tidak ada unit yang bebas sepanjang periode',
        $hasil['success'] === true
            && $hasil['jumlah_tersedia'] === 0
            && $hasil['tersedia'] === false
    );

    ubahStatusPenyewaan(
        $connection,
        $sewaA['id_penyewaan'],
        'Dibatalkan'
    );

    ubahStatusPenyewaan(
        $connection,
        $sewaB['id_penyewaan'],
        'Dibatalkan'
    );

    judul('G. PENGUJIAN RESERVASI BERANTAI');

    $sewaA = buatPenyewaan(
        $connection,
        $idPelanggan,
        $idPeralatan,
        1,
        tanggal(20),
        tanggal(22),
        'Dikonfirmasi'
    );

    $sewaB = buatPenyewaan(
        $connection,
        $idPelanggan,
        $idPeralatan,
        1,
        tanggal(22),
        tanggal(24),
        'Dikonfirmasi'
    );

    /*
     * A dan B bertabrakan pada tanggal 22.
     * Permintaan baru bertabrakan dengan B
     * tetapi tidak langsung dengan A.
     */
    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(24),
        tanggal(26),
        1
    );

    periksa(
        'Reservasi berantai masih dapat ditempatkan',
        $hasil['success'] === true
            && $hasil['jumlah_tersedia'] === 1
    );

    /*
     * Reservasi fisik tambahan menyebabkan
     * A dan permintaan baru harus memakai
     * unit kedua, sehingga B tidak memiliki
     * penempatan yang memenuhi seluruh periode.
     */
    $sewaTetap = buatPenyewaan(
        $connection,
        $idPelanggan,
        $idPeralatan,
        1,
        tanggal(20),
        tanggal(21),
        'Dikonfirmasi'
    );

    buatAlokasi(
        $connection,
        $sewaTetap['id_detail'],
        $idUnits[0],
        $idPetugas
    );

    $sewaTetapB = buatPenyewaan(
        $connection,
        $idPelanggan,
        $idPeralatan,
        1,
        tanggal(25),
        tanggal(26),
        'Dikonfirmasi'
    );

    buatAlokasi(
        $connection,
        $sewaTetapB['id_detail'],
        $idUnits[1],
        $idPetugas
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(24),
        tanggal(26),
        1
    );

    periksa(
        'Reservasi tidak langsung tetap diperhitungkan',
        $hasil['success'] === true
            && $hasil['jumlah_tersedia'] === 0
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(30),
        tanggal(32),
        2
    );

    periksa(
        'Reservasi yang tidak berkaitan diabaikan',
        $hasil['success'] === true
            && $hasil['jumlah_tersedia'] === 2
    );

    judul('H. PENGUJIAN STATUS MASTER DATA');

    $stmt = $connection->prepare(
        "UPDATE kategori
         SET status_aktif = 0
         WHERE id_kategori = ?"
    );

    $stmt->execute([$idKategori]);

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(1),
        tanggal(3),
        1
    );

    periksa(
        'Kategori nonaktif tidak dapat disewakan',
        $hasil['success'] === false
    );

    $stmt = $connection->prepare(
        "UPDATE kategori
         SET status_aktif = 1
         WHERE id_kategori = ?"
    );

    $stmt->execute([$idKategori]);

    $stmt = $connection->prepare(
        "UPDATE peralatan
         SET status_aktif = 0
         WHERE id_peralatan = ?"
    );

    $stmt->execute([$idPeralatan]);

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(1),
        tanggal(3),
        1
    );

    periksa(
        'Peralatan nonaktif tidak dapat disewakan',
        $hasil['success'] === false
    );

    $stmt = $connection->prepare(
        "UPDATE peralatan
         SET status_aktif = 1
         WHERE id_peralatan = ?"
    );

    $stmt->execute([$idPeralatan]);

    judul('I. PENGUJIAN BATAS ALGORITMA');

    buatPenyewaan(
        $connection,
        $idPelanggan,
        $idPeralatan,
        201,
        tanggal(40),
        tanggal(42),
        'Dikonfirmasi'
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(40),
        tanggal(42),
        1
    );

    periksa(
        'Batas slot reservasi ditangani dengan aman',
        $hasil['success'] === false
            && $hasil['tersedia'] === false
    );

    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(50),
        tanggal(52),
        2
    );

    periksa(
        'Reservasi besar di luar periode tidak mengganggu',
        $hasil['success'] === true
            && $hasil['jumlah_tersedia'] === 2
    );

        judul('I.1. PENGUJIAN KELAYAKAN ALOKASI UNIT');

    // Reservasi tetap pada unit pertama.
    $sewaTetapAlokasi = buatPenyewaan(
        $connection,
        $idPelanggan,
        $idPeralatan,
        1,
        tanggal(60),
        tanggal(61),
        'Dikonfirmasi'
    );

    buatAlokasi(
        $connection,
        $sewaTetapAlokasi['id_detail'],
        $idUnits[0],
        $idPetugas
    );

    // Reservasi yang belum mendapat alokasi fisik.
    $sewaReservasi = buatPenyewaan(
        $connection,
        $idPelanggan,
        $idPeralatan,
        1,
        tanggal(61),
        tanggal(64),
        'Dikonfirmasi'
    );

    // Penyewaan yang akan mendapatkan alokasi.
    $sewaTarget = buatPenyewaan(
        $connection,
        $idPelanggan,
        $idPeralatan,
        1,
        tanggal(64),
        tanggal(65),
        'Dikonfirmasi'
    );

    // Memeriksa kelayakan sebelum alokasi fisik.
    $hasil = $service->cekKelayakanAlokasi(
        $idPeralatan,
        tanggal(64),
        tanggal(65)
    );

    periksa(
        'Reservasi awal masih dapat dipenuhi',
        $hasil['success'] === true
            && $hasil['tersedia'] === true
    );

    // Simulasi pemilihan unit yang salah.
    $idAlokasiSalah = buatAlokasi(
        $connection,
        $sewaTarget['id_detail'],
        $idUnits[1],
        $idPetugas
    );

    $hasil = $service->cekKelayakanAlokasi(
        $idPeralatan,
        tanggal(64),
        tanggal(65)
    );

    periksa(
        'Menolak kombinasi alokasi yang mengganggu reservasi',
        $hasil['success'] === true
            && $hasil['tersedia'] === false
    );

    // Membatalkan alokasi yang salah.
    $stmt = $connection->prepare(
        "UPDATE alokasi_unit
         SET status_alokasi = 'Dibatalkan'
         WHERE id_alokasi = ?"
    );

    $stmt->execute([$idAlokasiSalah]);

    // Memilih unit yang tepat.
    buatAlokasi(
        $connection,
        $sewaTarget['id_detail'],
        $idUnits[0],
        $idPetugas
    );

    $hasil = $service->cekKelayakanAlokasi(
        $idPeralatan,
        tanggal(64),
        tanggal(65)
    );

    periksa(
        'Menerima kombinasi alokasi yang tepat',
        $hasil['success'] === true
            && $hasil['tersedia'] === true
    );

    // Memeriksa kapasitas tambahan pada tanggal penuh.
    $hasil = $service->cekKetersediaan(
        $idPeralatan,
        tanggal(64),
        tanggal(64),
        1
    );

    periksa(
        'Alokasi valid tidak menyebabkan overbooking',
        $hasil['success'] === true
            && $hasil['tersedia'] === false
    );

    judul('J. PEMERIKSAAN ROLLBACK');

    $connection->rollBack();

    $stmt = $connection->prepare(
        "SELECT COUNT(*)
         FROM kategori
         WHERE id_kategori = ?"
    );

    $stmt->execute([$idKategori]);

    periksa(
        'Data sementara berhasil dibersihkan',
        (int) $stmt->fetchColumn() === 0
    );

} catch (Throwable $e) {
    if (
        $connection instanceof PDO
        && $connection->inTransaction()
    ) {
        $connection->rollBack();
    }

    $gagal++;

    echo PHP_EOL;
    echo '[ERROR] ' . $e->getMessage() . PHP_EOL;
}

judul('HASIL PENGUJIAN ALGORITMA KETERSEDIAAN');

echo "Lulus : {$lulus}" . PHP_EOL;
echo "Gagal : {$gagal}" . PHP_EOL;
echo "Total : " . ($lulus + $gagal) . PHP_EOL;

if ($gagal === 0) {
    echo PHP_EOL;
    echo 'SELURUH PENGUJIAN BERHASIL.' . PHP_EOL;

    exit(0);
}

echo PHP_EOL;
echo 'TERDAPAT PENGUJIAN YANG BELUM BERHASIL.' . PHP_EOL;

exit(1);