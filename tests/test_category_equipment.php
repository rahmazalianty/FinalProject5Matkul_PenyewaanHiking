<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Pengujian hanya dapat dijalankan melalui terminal.');
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../app/Models/Kategori.php';
require_once __DIR__ . '/../app/Models/Peralatan.php';

$database = new Database();
$connection = $database->getConnection();

$kategoriModel = new Kategori($connection);
$peralatanModel = new Peralatan($connection);

$totalTest = 0;
$lulus = 0;
$gagal = 0;

/**
 * Menampilkan hasil setiap pengujian.
 */
function check(
    string $namaTest,
    bool $hasil
): void {
    global $totalTest, $lulus, $gagal;

    $totalTest++;

    if ($hasil) {
        $lulus++;
        echo "[PASS] {$namaTest}" . PHP_EOL;
    } else {
        $gagal++;
        echo "[FAIL] {$namaTest}" . PHP_EOL;
    }
}

/**
 * Memeriksa keberadaan ID pada hasil query.
 */
function containsId(
    array $data,
    string $column,
    int $id
): bool {
    foreach ($data as $item) {
        if ((int) $item[$column] === $id) {
            return true;
        }
    }

    return false;
}

echo "========================================" . PHP_EOL;
echo " TEST MODEL KATEGORI DAN PERALATAN" . PHP_EOL;
echo "========================================" . PHP_EOL;

try {
    $connection->beginTransaction();

    $suffix = bin2hex(random_bytes(4));

    $namaKategori = 'Kategori Test ' . $suffix;
    $namaKategoriBaru = 'Kategori Revisi ' . $suffix;

    $namaPeralatan = 'Peralatan Test ' . $suffix;
    $namaPeralatanBaru = 'Peralatan Revisi ' . $suffix;

    /*
    |--------------------------------------------------------------------------
    | PENGUJIAN MODEL KATEGORI
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "A. MODEL KATEGORI" . PHP_EOL;
    echo "----------------------------------------" . PHP_EOL;

    // 1. Membaca daftar kategori.
    check(
        'Membaca daftar kategori',
        is_array($kategoriModel->getAll())
    );

    // 2. Membaca statistik kategori.
    $statistikKategori = $kategoriModel->getStatistik();

    check(
        'Membaca statistik kategori',
        isset(
            $statistikKategori['total_kategori'],
            $statistikKategori['kategori_aktif'],
            $statistikKategori['kategori_nonaktif']
        )
    );

    // 3. Menambahkan kategori.
    $hasilCreateKategori = $kategoriModel->create(
        $namaKategori,
        'Kategori sementara untuk pengujian.'
    );

    check(
        'Menambahkan kategori baru',
        $hasilCreateKategori
    );

    if (!$hasilCreateKategori) {
        throw new RuntimeException(
            'Gagal membuat kategori pengujian.'
        );
    }

    $idKategori = (int) $connection->lastInsertId();

    // 4. Membaca detail kategori.
    $kategori = $kategoriModel->getById($idKategori);

    check(
        'Membaca detail kategori',
        $kategori !== null
        && $kategori['nama_kategori'] === $namaKategori
        && (int) $kategori['status_aktif'] === 1
    );

    // 5. Mencari kategori.
    check(
        'Pencarian kategori',
        containsId(
            $kategoriModel->getAll($namaKategori),
            'id_kategori',
            $idKategori
        )
    );

    // 6. Memeriksa nama kategori duplikat.
    check(
        'Pemeriksaan nama kategori duplikat',
        $kategoriModel->namaExists($namaKategori)
    );

    // 7. Memeriksa pengecualian ID sendiri.
    check(
        'Pengecualian nama kategori saat edit',
        !$kategoriModel->namaExists(
            $namaKategori,
            $idKategori
        )
    );

    // 8. Memperbarui kategori.
    check(
        'Memperbarui kategori',
        $kategoriModel->update(
            $idKategori,
            $namaKategoriBaru,
            'Deskripsi kategori diperbarui.'
        )
    );

    $kategori = $kategoriModel->getById($idKategori);

    check(
        'Hasil perubahan kategori tersimpan',
        $kategori !== null
        && $kategori['nama_kategori'] === $namaKategoriBaru
    );

    /*
    |--------------------------------------------------------------------------
    | PENGUJIAN MODEL PERALATAN
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "B. MODEL PERALATAN" . PHP_EOL;
    echo "----------------------------------------" . PHP_EOL;

    // 10. Membaca daftar peralatan.
    check(
        'Membaca daftar peralatan',
        is_array($peralatanModel->getAll())
    );

    // 11. Membaca statistik peralatan.
    $statistikPeralatan = $peralatanModel->getStatistik();

    check(
        'Membaca statistik peralatan',
        isset(
            $statistikPeralatan['total_peralatan'],
            $statistikPeralatan['peralatan_aktif'],
            $statistikPeralatan['peralatan_nonaktif'],
            $statistikPeralatan['tampil_di_katalog']
        )
    );

    // 12. Menambahkan peralatan.
    $hasilCreatePeralatan = $peralatanModel->create(
        $idKategori,
        $namaPeralatan,
        'Merek Testing',
        'Peralatan sementara untuk pengujian.',
        'Spesifikasi pengujian',
        '50000.00',
        '25000.00',
        null
    );

    check(
        'Menambahkan peralatan baru',
        $hasilCreatePeralatan
    );

    if (!$hasilCreatePeralatan) {
        throw new RuntimeException(
            'Gagal membuat peralatan pengujian.'
        );
    }

    $idPeralatan = (int) $connection->lastInsertId();

    // 13. Membaca detail peralatan.
    $peralatan = $peralatanModel->getDetailById(
        $idPeralatan
    );

    check(
        'Membaca detail peralatan',
        $peralatan !== null
        && $peralatan['nama_peralatan'] === $namaPeralatan
        && (int) $peralatan['id_kategori'] === $idKategori
    );

    // 14. Memeriksa jumlah unit awal.
    check(
        'Jumlah unit peralatan baru adalah nol',
        $peralatan !== null
        && (int) $peralatan['jumlah_unit'] === 0
    );

    // 15. Mencari peralatan.
    check(
        'Pencarian peralatan',
        containsId(
            $peralatanModel->getAll($namaPeralatan),
            'id_peralatan',
            $idPeralatan
        )
    );

    // 16. Filter berdasarkan kategori.
    check(
        'Filter peralatan berdasarkan kategori',
        containsId(
            $peralatanModel->getAll('', $idKategori),
            'id_peralatan',
            $idPeralatan
        )
    );

    // 17. Memperbarui informasi peralatan.
    check(
        'Memperbarui peralatan',
        $peralatanModel->update(
            $idPeralatan,
            $idKategori,
            $namaPeralatanBaru,
            'Merek Revisi',
            'Deskripsi diperbarui.',
            'Spesifikasi diperbarui',
            '60000.00',
            '30000.00',
            null
        )
    );

    // 18. Memeriksa harga setelah perubahan.
    $peralatan = $peralatanModel->getDetailById(
        $idPeralatan
    );

    check(
        'Perubahan informasi dan harga tersimpan',
        $peralatan !== null
        && $peralatan['nama_peralatan'] === $namaPeralatanBaru
        && (string) $peralatan['harga_sewa_per_hari'] === '60000.00'
        && (string) $peralatan['denda_per_hari'] === '30000.00'
    );

    // 19. Peralatan aktif muncul pada katalog.
    check(
        'Peralatan aktif tampil pada katalog',
        $peralatanModel->getById($idPeralatan) !== null
    );

    // 20. Nonaktivasi peralatan.
    check(
        'Menonaktifkan peralatan',
        $peralatanModel->updateStatus($idPeralatan, 0)
    );

    // 21. Peralatan nonaktif tidak tampil pada katalog.
    check(
        'Peralatan nonaktif tersembunyi dari katalog',
        $peralatanModel->getById($idPeralatan) === null
        && !containsId(
            $peralatanModel->getAllAktif(),
            'id_peralatan',
            $idPeralatan
        )
    );

    // 22. Filter peralatan nonaktif.
    check(
        'Filter peralatan nonaktif',
        containsId(
            $peralatanModel->getAll('', null, 0),
            'id_peralatan',
            $idPeralatan
        )
    );

    // 23. Detail peralatan nonaktif tetap tersedia.
    check(
        'Admin dapat membaca peralatan nonaktif',
        $peralatanModel->getDetailById($idPeralatan) !== null
    );

    // 24. Aktivasi kembali peralatan.
    check(
        'Mengaktifkan kembali peralatan',
        $peralatanModel->updateStatus($idPeralatan, 1)
    );

    /*
    |--------------------------------------------------------------------------
    | PENGUJIAN INTEGRASI KATEGORI DAN PERALATAN
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "C. INTEGRASI KATEGORI DAN PERALATAN" . PHP_EOL;
    echo "----------------------------------------" . PHP_EOL;

    // 25. Jumlah peralatan dalam kategori.
    $kategori = $kategoriModel->getById($idKategori);

    check(
        'Jumlah peralatan dalam kategori sesuai',
        $kategori !== null
        && (int) $kategori['jumlah_peralatan'] === 1
    );

    // 26. Nonaktivasi kategori.
    check(
        'Menonaktifkan kategori',
        $kategoriModel->updateStatus($idKategori, 0)
    );

    // 27. Filter kategori nonaktif.
    check(
        'Filter kategori nonaktif',
        containsId(
            $kategoriModel->getAll('', 0),
            'id_kategori',
            $idKategori
        )
    );

    // 28. Kategori nonaktif tersembunyi.
    check(
        'Kategori nonaktif tersembunyi dari publik',
        !containsId(
            $kategoriModel->getAllAktif(),
            'id_kategori',
            $idKategori
        )
    );

    // 29. Peralatan dalam kategori nonaktif tersembunyi.
    check(
        'Peralatan dari kategori nonaktif tersembunyi',
        $peralatanModel->getById($idPeralatan) === null
        && !containsId(
            $peralatanModel->getAllAktif(),
            'id_peralatan',
            $idPeralatan
        )
    );

    // 30. Status peralatan tidak ikut berubah.
    $peralatan = $peralatanModel->getDetailById(
        $idPeralatan
    );

    check(
        'Status peralatan tetap aktif',
        $peralatan !== null
        && (int) $peralatan['status_aktif'] === 1
        && (int) $peralatan['status_kategori'] === 0
    );

    // 31. Menolak peralatan baru pada kategori nonaktif.
    check(
        'Menolak penambahan pada kategori nonaktif',
        !$peralatanModel->create(
            $idKategori,
            'Peralatan Ditolak ' . $suffix,
            null,
            null,
            null,
            '10000.00',
            '0.00',
            null
        )
    );

    // 32. Aktivasi kembali kategori.
    check(
        'Mengaktifkan kembali kategori',
        $kategoriModel->updateStatus($idKategori, 1)
    );

    // 33. Peralatan muncul kembali pada katalog.
    check(
        'Peralatan kembali tampil pada katalog',
        $peralatanModel->getById($idPeralatan) !== null
    );

    // 34. Menolak status kategori tidak valid.
    check(
        'Menolak status kategori tidak valid',
        !$kategoriModel->updateStatus($idKategori, 2)
    );

    // 35. Menolak status peralatan tidak valid.
    check(
        'Menolak status peralatan tidak valid',
        !$peralatanModel->updateStatus($idPeralatan, 2)
    );

} catch (Throwable $exception) {
    $totalTest++;
    $gagal++;

    echo PHP_EOL;
    echo '[ERROR] ' . $exception->getMessage() . PHP_EOL;

} finally {
    if ($connection->inTransaction()) {
        $connection->rollBack();

        echo PHP_EOL;
        echo 'ROLLBACK berhasil dilakukan.' . PHP_EOL;
        echo 'Data pengujian tidak disimpan permanen.' . PHP_EOL;
    }
}

echo PHP_EOL;
echo "========================================" . PHP_EOL;
echo " HASIL PENGUJIAN" . PHP_EOL;
echo "========================================" . PHP_EOL;

echo "Total pengujian : {$totalTest}" . PHP_EOL;
echo "Berhasil        : {$lulus}" . PHP_EOL;
echo "Gagal           : {$gagal}" . PHP_EOL;

echo "========================================" . PHP_EOL;

if ($gagal === 0 && $totalTest === 35) {
    echo "SELURUH PENGUJIAN BERHASIL." . PHP_EOL;
    exit(0);
}

echo "TERDAPAT PENGUJIAN YANG PERLU DIPERIKSA." . PHP_EOL;
exit(1);