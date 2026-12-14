<?php

declare(strict_types=1);

// Pengujian hanya boleh dijalankan melalui terminal.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Akses ditolak.');
}

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../app/Models/UnitInventaris.php';
require_once __DIR__ . '/../app/Models/Peralatan.php';
require_once __DIR__ . '/../app/Services/UnitInventarisService.php';

$lulus = 0;
$gagal = 0;
$nomor = 0;

/**
 * Menampilkan hasil setiap pengujian.
 */
function check(
    bool $condition,
    string $description
): void {
    global $lulus, $gagal, $nomor;

    $nomor++;

    if ($condition) {

        $lulus++;

        echo "[PASS] {$nomor}. {$description}"
            . PHP_EOL;

    } else {

        $gagal++;

        echo "[FAIL] {$nomor}. {$description}"
            . PHP_EOL;
    }
}

$connection = null;

echo PHP_EOL;
echo "========================================" . PHP_EOL;
echo " PENGUJIAN MODEL DAN SERVICE INVENTARIS " . PHP_EOL;
echo "========================================" . PHP_EOL;
echo PHP_EOL;

try {

    $database = new Database();

    $connection = $database->getConnection();

    $model = new UnitInventaris($connection);

    $service = new UnitInventarisService(
        $connection
    );

    $peralatanModel = new Peralatan($connection);

    // Memulai transaksi pengujian.
    $connection->beginTransaction();

    $suffix = strtoupper(bin2hex(random_bytes(4)));

    $kodeUnit = 'TEST-' . $suffix;

    $kodeRevisi = 'REV-' . $suffix;

    // Mengambil master peralatan aktif.
    $peralatan = $peralatanModel->getAllAktif();

    if (empty($peralatan)) {

        throw new RuntimeException(
            'Tidak tersedia master peralatan aktif.'
        );
    }

    $idPeralatan = (int) $peralatan[0]['id_peralatan'];

    // Statistik sebelum pengujian.
    $statistikAwal = $model->getStatistik();

    echo "--- PENGUJIAN MODEL ---" . PHP_EOL;

    // 1. Daftar unit.
    check(
        is_array($model->getAll()),
        'Model dapat mengambil daftar unit.'
    );

    // 2. Statistik unit.
    check(
        isset($statistikAwal['total_unit']),
        'Model dapat mengambil statistik inventaris.'
    );

    // 3. ID tidak ditemukan.
    check(
        $model->getById(0) === null,
        'Model menangani ID unit tidak valid.'
    );

    // 4. Kode baru belum digunakan.
    check(
        !$model->kodeExists($kodeUnit),
        'Kode unit pengujian belum digunakan.'
    );

    echo PHP_EOL;
    echo "--- PENGUJIAN PENAMBAHAN UNIT ---" . PHP_EOL;

    // 5. Menambah unit valid.
    $hasil = $service->tambahUnit(
        $idPeralatan,
        strtolower($kodeUnit),
        'Baik',
        'Siap',
        date('Y-m-d'),
        'Unit pengujian sementara.'
    );

    check(
        $hasil['success'],
        'Service berhasil menambahkan unit valid.'
    );

    if (!$hasil['success']) {

        echo $hasil['message'] . PHP_EOL;

        print_r($hasil['errors']);

        throw new RuntimeException(
            'Penambahan unit pengujian gagal.'
        );
    }

    // Mengambil unit berdasarkan kode pengujian.
    $daftar = $model->getAll($kodeUnit);

    if (count($daftar) !== 1) {

        throw new RuntimeException(
            'Unit pengujian tidak ditemukan.'
        );
    }

    $idUnit = (int) $daftar[0]['id_unit'];

    // 6. Normalisasi kode.
    check(
        $daftar[0]['kode_unit'] === $kodeUnit,
        'Kode unit otomatis menjadi huruf kapital.'
    );

    // 7. Detail unit.
    $unit = $service->getDetailUnit($idUnit);

    check(
        $unit !== null
        && (int) $unit['id_unit'] === $idUnit,
        'Service dapat mengambil detail unit.'
    );

    // 8. Kode sudah digunakan.
    check(
        $model->kodeExists($kodeUnit),
        'Model mendeteksi kode unit yang sudah digunakan.'
    );

    // 9. Statistik bertambah.
    $statistikBaru = $model->getStatistik();

    check(
        $statistikBaru['total_unit']
        === $statistikAwal['total_unit'] + 1,
        'Jumlah inventaris bertambah satu unit.'
    );

    // 10. Statistik unit siap bertambah.
    check(
        $statistikBaru['unit_siap']
        === $statistikAwal['unit_siap'] + 1,
        'Jumlah unit Siap bertambah satu.'
    );

    echo PHP_EOL;
    echo "--- PENGUJIAN VALIDASI ---" . PHP_EOL;

    // 11. Kode duplikat.
    $hasil = $service->tambahUnit(
        $idPeralatan,
        $kodeUnit,
        'Baik',
        'Siap'
    );

    check(
        !$hasil['success']
        && isset($hasil['errors']['kode_unit']),
        'Kode unit duplikat ditolak.'
    );

    // 12. Kode kosong.
    $hasil = $service->tambahUnit(
        $idPeralatan,
        '',
        'Baik',
        'Siap'
    );

    check(
        !$hasil['success']
        && isset($hasil['errors']['kode_unit']),
        'Kode unit kosong ditolak.'
    );

    // 13. Kode terlalu pendek.
    $hasil = $service->tambahUnit(
        $idPeralatan,
        'AB',
        'Baik',
        'Siap'
    );

    check(
        !$hasil['success']
        && isset($hasil['errors']['kode_unit']),
        'Kode kurang dari tiga karakter ditolak.'
    );

    // 14. Karakter kode tidak valid.
    $hasil = $service->tambahUnit(
        $idPeralatan,
        'UNIT @ 01',
        'Baik',
        'Siap'
    );

    check(
        !$hasil['success']
        && isset($hasil['errors']['kode_unit']),
        'Format kode unit tidak valid ditolak.'
    );

    // 15. Master peralatan tidak valid.
    $hasil = $service->tambahUnit(
        0,
        'INVALID-' . $suffix,
        'Baik',
        'Siap'
    );

    check(
        !$hasil['success']
        && isset($hasil['errors']['id_peralatan']),
        'Master peralatan tidak valid ditolak.'
    );

    // 16. Kondisi tidak valid.
    $hasil = $service->tambahUnit(
        $idPeralatan,
        'INVALID-' . $suffix,
        'Tidak Diketahui',
        'Siap'
    );

    check(
        !$hasil['success']
        && isset($hasil['errors']['kondisi_unit']),
        'Kondisi unit tidak valid ditolak.'
    );

    // 17. Status tidak valid.
    $hasil = $service->tambahUnit(
        $idPeralatan,
        'INVALID-' . $suffix,
        'Baik',
        'Disewa'
    );

    check(
        !$hasil['success']
        && isset($hasil['errors']['status_operasional']),
        'Status operasional tidak valid ditolak.'
    );

    // 18. Rusak berat tidak boleh siap.
    $hasil = $service->tambahUnit(
        $idPeralatan,
        'INVALID-' . $suffix,
        'Rusak Berat',
        'Siap'
    );

    check(
        !$hasil['success']
        && isset($hasil['errors']['status_operasional']),
        'Kombinasi Rusak Berat dan Siap ditolak.'
    );

    // 19. Tanggal tidak valid.
    $hasil = $service->tambahUnit(
        $idPeralatan,
        'INVALID-' . $suffix,
        'Baik',
        'Siap',
        '2026-02-30'
    );

    check(
        !$hasil['success']
        && isset($hasil['errors']['tanggal_pengadaan']),
        'Tanggal pengadaan tidak valid ditolak.'
    );

    // 20. Tanggal masa depan.
    $hasil = $service->tambahUnit(
        $idPeralatan,
        'INVALID-' . $suffix,
        'Baik',
        'Siap',
        date('Y-m-d', strtotime('+1 day'))
    );

    check(
        !$hasil['success']
        && isset($hasil['errors']['tanggal_pengadaan']),
        'Tanggal pengadaan masa depan ditolak.'
    );

    // 21. Catatan terlalu panjang.
    $hasil = $service->tambahUnit(
        $idPeralatan,
        'INVALID-' . $suffix,
        'Baik',
        'Siap',
        null,
        str_repeat('A', 1001)
    );

    check(
        !$hasil['success']
        && isset($hasil['errors']['catatan']),
        'Catatan lebih dari 1000 karakter ditolak.'
    );

    echo PHP_EOL;
    echo "--- PENGUJIAN PENCARIAN DAN FILTER ---"
        . PHP_EOL;

    // 22. Pencarian kode.
    $daftar = $service->getDaftarUnit($kodeUnit);

    check(
        count($daftar) === 1
        && (int) $daftar[0]['id_unit'] === $idUnit,
        'Pencarian berdasarkan kode unit berhasil.'
    );

    // 23. Filter peralatan.
    $daftar = $service->getDaftarUnit(
        $kodeUnit,
        $idPeralatan
    );

    check(
        count($daftar) === 1,
        'Filter berdasarkan master peralatan berhasil.'
    );

    // 24. Filter kondisi.
    $daftar = $service->getDaftarUnit(
        $kodeUnit,
        null,
        'Baik'
    );

    check(
        count($daftar) === 1,
        'Filter berdasarkan kondisi berhasil.'
    );

    // 25. Filter status.
    $daftar = $service->getDaftarUnit(
        $kodeUnit,
        null,
        null,
        'Siap'
    );

    check(
        count($daftar) === 1,
        'Filter berdasarkan status berhasil.'
    );

    // 26. Filter status berbeda.
    $daftar = $service->getDaftarUnit(
        $kodeUnit,
        null,
        null,
        'Perawatan'
    );

    check(
        count($daftar) === 0,
        'Filter status berbeda tidak menampilkan unit.'
    );

    echo PHP_EOL;
    echo "--- PENGUJIAN EDIT UNIT ---" . PHP_EOL;

    // 27. Edit informasi unit.
    $hasil = $service->editUnit(
        $idUnit,
        $kodeRevisi,
        date('Y-m-d'),
        'Catatan setelah revisi.'
    );

    check(
        $hasil['success'],
        'Perubahan informasi administratif berhasil.'
    );

    // 28. Memeriksa hasil edit.
    $unit = $service->getDetailUnit($idUnit);

    check(
        $unit['kode_unit'] === $kodeRevisi
        && $unit['catatan'] === 'Catatan setelah revisi.',
        'Perubahan kode dan catatan tersimpan.'
    );

    // 29. Edit tanpa perubahan.
    $hasil = $service->editUnit(
        $idUnit,
        $kodeRevisi,
        date('Y-m-d'),
        'Catatan setelah revisi.'
    );

    check(
        $hasil['success']
        && $hasil['message'] ===
            'Tidak ada perubahan data unit.',
        'Edit tanpa perubahan ditangani dengan benar.'
    );

    // 30. Edit ID tidak valid.
    $hasil = $service->editUnit(
        0,
        $kodeRevisi
    );

    check(
        !$hasil['success'],
        'Edit unit tidak ditemukan ditolak.'
    );

    echo PHP_EOL;
    echo "--- PENGUJIAN KONDISI DAN STATUS ---"
        . PHP_EOL;

    // 31. Rusak berat dan perawatan.
    $hasil = $service->ubahKondisiStatus(
        $idUnit,
        'Rusak Berat',
        'Perawatan'
    );

    check(
        $hasil['success'],
        'Perubahan menjadi Rusak Berat dan Perawatan berhasil.'
    );

    // 32. Memeriksa perubahan.
    $unit = $service->getDetailUnit($idUnit);

    check(
        $unit['kondisi_unit'] === 'Rusak Berat'
        && $unit['status_operasional'] === 'Perawatan',
        'Kondisi dan status baru tersimpan.'
    );

    // 33. Kombinasi tidak diperbolehkan.
    $hasil = $service->ubahKondisiStatus(
        $idUnit,
        'Rusak Berat',
        'Siap'
    );

    check(
        !$hasil['success'],
        'Perubahan Rusak Berat menjadi Siap ditolak.'
    );

    // 34. Rusak ringan masih dapat siap.
    $hasil = $service->ubahKondisiStatus(
        $idUnit,
        'Rusak Ringan',
        'Siap'
    );

    check(
        $hasil['success'],
        'Unit Rusak Ringan dapat berstatus Siap.'
    );

    // 35. Nonaktivasi unit.
    $hasil = $service->ubahKondisiStatus(
        $idUnit,
        'Baik',
        'Tidak Aktif'
    );

    check(
        $hasil['success'],
        'Nonaktivasi unit berhasil.'
    );

    // 36. Aktivasi kembali.
    $hasil = $service->ubahKondisiStatus(
        $idUnit,
        'Baik',
        'Siap'
    );

    check(
        $hasil['success'],
        'Aktivasi kembali unit berhasil.'
    );

    // 37. Tidak ada perubahan status.
    $hasil = $service->ubahKondisiStatus(
        $idUnit,
        'Baik',
        'Siap'
    );

    check(
        $hasil['success']
        && $hasil['message'] ===
            'Tidak ada perubahan kondisi atau status.',
        'Perubahan status yang sama ditangani dengan benar.'
    );

    echo PHP_EOL;
    echo "--- PENGUJIAN PENGHAPUSAN UNIT ---"
        . PHP_EOL;

    // 38. Belum memiliki alokasi.
    check(
        !$model->hasAlokasi($idUnit),
        'Unit pengujian belum memiliki riwayat alokasi.'
    );

    // 39. Belum memiliki alokasi aktif.
    check(
        !$model->hasAlokasiAktif($idUnit),
        'Unit pengujian belum memiliki alokasi aktif.'
    );

    // 40. Hard Delete unit.
    $hasil = $service->hapusUnit($idUnit);

    check(
        $hasil['success'],
        'Hard Delete unit tanpa referensi berhasil.'
    );

    // 41. Memastikan unit terhapus.
    check(
        $service->getDetailUnit($idUnit) === null,
        'Unit yang dihapus tidak ditemukan kembali.'
    );

    // 42. Statistik kembali seperti awal.
    $statistikAkhir = $model->getStatistik();

    check(
        $statistikAkhir === $statistikAwal,
        'Statistik inventaris kembali seperti semula.'
    );

    // 43. Menghapus ID tidak valid.
    $hasil = $service->hapusUnit(0);

    check(
        !$hasil['success'],
        'Penghapusan unit tidak ditemukan ditolak.'
    );

} catch (Throwable $e) {

    $gagal++;

    echo PHP_EOL;
    echo '[ERROR] ' . $e->getMessage() . PHP_EOL;

} finally {

    // Membatalkan seluruh perubahan selama pengujian.
    if (
        $connection instanceof PDO
        && $connection->inTransaction()
    ) {

        $connection->rollBack();

        echo PHP_EOL;
        echo 'Rollback berhasil dilakukan.' . PHP_EOL;
    }
}

echo PHP_EOL;
echo "========================================" . PHP_EOL;
echo " HASIL AKHIR PENGUJIAN                   " . PHP_EOL;
echo "========================================" . PHP_EOL;

echo "Lulus : {$lulus}" . PHP_EOL;
echo "Gagal : {$gagal}" . PHP_EOL;

echo "========================================" . PHP_EOL;

exit($gagal > 0 ? 1 : 0);