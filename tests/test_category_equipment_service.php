<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Pengujian hanya dapat dijalankan melalui terminal.');
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../app/Services/KategoriService.php';
require_once __DIR__ . '/../app/Services/PeralatanService.php';

$database = new Database();
$connection = $database->getConnection();

$kategoriService = new KategoriService($connection);
$peralatanService = new PeralatanService($connection);

$kategoriModel = new Kategori($connection);
$peralatanModel = new Peralatan($connection);

$total = 0;
$lulus = 0;
$gagal = 0;

function check(string $nama, bool $hasil): void
{
    global $total, $lulus, $gagal;

    $total++;

    if ($hasil) {
        $lulus++;
        echo "[PASS] {$nama}" . PHP_EOL;
    } else {
        $gagal++;
        echo "[FAIL] {$nama}" . PHP_EOL;
    }
}

function berhasil(array $hasil): bool
{
    return ($hasil['success'] ?? false) === true;
}

function ditolak(array $hasil): bool
{
    return ($hasil['success'] ?? true) === false;
}

echo "========================================" . PHP_EOL;
echo " TEST SERVICE KATEGORI DAN PERALATAN" . PHP_EOL;
echo "========================================" . PHP_EOL;

try {
    $connection->beginTransaction();

    $suffix = bin2hex(random_bytes(4));

    $namaKategori = 'Kategori Service ' . $suffix;
    $namaKategoriBaru = 'Kategori Revisi ' . $suffix;
    $namaPeralatan = 'Peralatan Service ' . $suffix;
    $namaPeralatanBaru = 'Peralatan Revisi ' . $suffix;

    /*
    |--------------------------------------------------------------------------
    | A. PENGUJIAN SERVICE KATEGORI
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "A. SERVICE KATEGORI" . PHP_EOL;

    // 1. Nama kategori kosong.
    check(
        'Menolak nama kategori kosong',
        ditolak($kategoriService->tambahKategori(''))
    );

    // 2. Nama terlalu pendek.
    check(
        'Menolak nama kategori terlalu pendek',
        ditolak($kategoriService->tambahKategori('A'))
    );

    // 3. Nama terlalu panjang.
    check(
        'Menolak nama kategori terlalu panjang',
        ditolak(
            $kategoriService->tambahKategori(
                str_repeat('A', 101)
            )
        )
    );

    // 4. Deskripsi terlalu panjang.
    check(
        'Menolak deskripsi kategori terlalu panjang',
        ditolak(
            $kategoriService->tambahKategori(
                $namaKategori,
                str_repeat('A', 1001)
            )
        )
    );

    // 5. Create kategori.
    $hasil = $kategoriService->tambahKategori(
        $namaKategori,
        'Kategori untuk pengujian Service.'
    );

    check(
        'Menambahkan kategori valid',
        berhasil($hasil)
    );

    if (!berhasil($hasil)) {
        throw new RuntimeException(
            'Kategori pengujian gagal dibuat.'
        );
    }

    $idKategori = (int) $connection->lastInsertId();

    // 6. Read kategori.
    $kategori = $kategoriService->getDetailKategori(
        $idKategori
    );

    check(
        'Membaca detail kategori',
        $kategori !== null
        && $kategori['nama_kategori'] === $namaKategori
    );

    // 7. Menolak nama duplikat.
    check(
        'Menolak nama kategori duplikat',
        ditolak(
            $kategoriService->tambahKategori($namaKategori)
        )
    );

    // 8. Update kategori.
    check(
        'Memperbarui kategori',
        berhasil(
            $kategoriService->editKategori(
                $idKategori,
                $namaKategoriBaru,
                'Deskripsi revisi.'
            )
        )
    );

    // 9. Memeriksa hasil perubahan.
    $kategori = $kategoriService->getDetailKategori(
        $idKategori
    );

    check(
        'Perubahan kategori tersimpan',
        $kategori !== null
        && $kategori['nama_kategori'] === $namaKategoriBaru
    );

    // 10. Simpan tanpa perubahan.
    $hasil = $kategoriService->editKategori(
        $idKategori,
        $namaKategoriBaru,
        'Deskripsi revisi.'
    );

    check(
        'Menangani kategori tanpa perubahan',
        berhasil($hasil)
        && $hasil['message']
            === 'Tidak ada perubahan data kategori.'
    );

    // 11. ID tidak ditemukan.
    check(
        'Menolak edit kategori dengan ID tidak valid',
        ditolak(
            $kategoriService->editKategori(
                0,
                'Kategori Baru'
            )
        )
    );

    // 12. Status tidak valid.
    check(
        'Menolak status kategori tidak valid',
        ditolak(
            $kategoriService->ubahStatusKategori(
                $idKategori,
                2
            )
        )
    );

    /*
    |--------------------------------------------------------------------------
    | B. PENGUJIAN SERVICE PERALATAN
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "B. SERVICE PERALATAN" . PHP_EOL;

    // 13. Kategori tidak valid.
    check(
        'Menolak kategori tidak valid',
        ditolak(
            $peralatanService->tambahPeralatan(
                0,
                $namaPeralatan,
                null,
                null,
                null,
                '50000',
                '25000'
            )
        )
    );

    // 14. Nama kosong.
    check(
        'Menolak nama peralatan kosong',
        ditolak(
            $peralatanService->tambahPeralatan(
                $idKategori,
                '',
                null,
                null,
                null,
                '50000',
                '25000'
            )
        )
    );

    // 15. Harga sewa nol.
    check(
        'Menolak harga sewa nol',
        ditolak(
            $peralatanService->tambahPeralatan(
                $idKategori,
                $namaPeralatan,
                null,
                null,
                null,
                '0',
                '25000'
            )
        )
    );

    // 16. Harga sewa negatif.
    check(
        'Menolak harga sewa negatif',
        ditolak(
            $peralatanService->tambahPeralatan(
                $idKategori,
                $namaPeralatan,
                null,
                null,
                null,
                '-50000',
                '25000'
            )
        )
    );

    // 17. Harga bukan angka.
    check(
        'Menolak harga sewa bukan angka',
        ditolak(
            $peralatanService->tambahPeralatan(
                $idKategori,
                $namaPeralatan,
                null,
                null,
                null,
                'abc',
                '25000'
            )
        )
    );

    // 18. Denda negatif.
    check(
        'Menolak denda negatif',
        ditolak(
            $peralatanService->tambahPeralatan(
                $idKategori,
                $namaPeralatan,
                null,
                null,
                null,
                '50000',
                '-1'
            )
        )
    );

    // 19. Desimal melebihi batas.
    check(
        'Menolak nominal lebih dari dua angka desimal',
        ditolak(
            $peralatanService->tambahPeralatan(
                $idKategori,
                $namaPeralatan,
                null,
                null,
                null,
                '50000.123',
                '25000'
            )
        )
    );

    // 20. Harga melebihi DECIMAL(12,2).
    check(
        'Menolak harga melebihi kapasitas database',
        ditolak(
            $peralatanService->tambahPeralatan(
                $idKategori,
                $namaPeralatan,
                null,
                null,
                null,
                '10000000000',
                '25000'
            )
        )
    );

    // 21. Create peralatan.
    $hasil = $peralatanService->tambahPeralatan(
        $idKategori,
        $namaPeralatan,
        'Merek Testing',
        'Deskripsi pengujian.',
        'Spesifikasi pengujian.',
        '50000',
        '0'
    );

    check(
        'Menambahkan peralatan valid dengan denda nol',
        berhasil($hasil)
    );

    if (!berhasil($hasil)) {
        throw new RuntimeException(
            'Peralatan pengujian gagal dibuat.'
        );
    }

    $idPeralatan = (int) $connection->lastInsertId();

    // 22. Read peralatan.
    $peralatan = $peralatanService->getDetailPeralatan(
        $idPeralatan
    );

    check(
        'Membaca detail peralatan',
        $peralatan !== null
        && $peralatan['nama_peralatan'] === $namaPeralatan
    );

    // 23. Format nominal.
    check(
        'Format nominal tersimpan dengan benar',
        $peralatan !== null
        && (string) $peralatan['harga_sewa_per_hari']
            === '50000.00'
        && (string) $peralatan['denda_per_hari']
            === '0.00'
    );

    // 24. Update peralatan.
    check(
        'Memperbarui informasi peralatan',
        berhasil(
            $peralatanService->editPeralatan(
                $idPeralatan,
                $idKategori,
                $namaPeralatanBaru,
                'Merek Revisi',
                'Deskripsi revisi.',
                'Spesifikasi revisi.',
                '60000.50',
                '30000'
            )
        )
    );

    // 25. Hasil update.
    $peralatan = $peralatanService->getDetailPeralatan(
        $idPeralatan
    );

    check(
        'Perubahan peralatan dan harga tersimpan',
        $peralatan !== null
        && $peralatan['nama_peralatan']
            === $namaPeralatanBaru
        && (string) $peralatan['harga_sewa_per_hari']
            === '60000.50'
    );

        // 26. Simpan tanpa perubahan.
    $hasil = $peralatanService->editPeralatan(
        $idPeralatan,
        $idKategori,
        $namaPeralatanBaru,
        'Merek Revisi',
        'Deskripsi revisi.',
        'Spesifikasi revisi.',
        '60000.50',
        '30000.00'
    );

    check(
        'Menangani peralatan tanpa perubahan',
        berhasil($hasil)
        && $hasil['message']
            === 'Tidak ada perubahan data peralatan.'
    );

    // 27. Status tidak valid.
    check(
        'Menolak status peralatan tidak valid',
        ditolak(
            $peralatanService->ubahStatusPeralatan(
                $idPeralatan,
                2
            )
        )
    );

    // 28. Nonaktivasi peralatan.
    check(
        'Menonaktifkan peralatan',
        berhasil(
            $peralatanService->ubahStatusPeralatan(
                $idPeralatan,
                0
            )
        )
    );

    // 29. Peralatan tidak tampil pada publik.
    check(
        'Peralatan nonaktif tersembunyi dari katalog',
        $peralatanModel->getById($idPeralatan) === null
    );

    // 30. Aktivasi kembali.
    check(
        'Mengaktifkan kembali peralatan',
        berhasil(
            $peralatanService->ubahStatusPeralatan(
                $idPeralatan,
                1
            )
        )
    );

    /*
    |--------------------------------------------------------------------------
    | C. INTEGRASI DAN HARD DELETE
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;
    echo "C. INTEGRASI DAN HARD DELETE" . PHP_EOL;

    // 31. Kategori yang memiliki peralatan tidak boleh dihapus.
    check(
        'Menolak hapus kategori yang memiliki peralatan',
        ditolak(
            $kategoriService->hapusKategori($idKategori)
        )
    );

    // 32. Nonaktivasi kategori.
    check(
        'Menonaktifkan kategori',
        berhasil(
            $kategoriService->ubahStatusKategori(
                $idKategori,
                0
            )
        )
    );

    // 33. Menolak penambahan alat pada kategori nonaktif.
    check(
        'Menolak peralatan baru pada kategori nonaktif',
        ditolak(
            $peralatanService->tambahPeralatan(
                $idKategori,
                'Peralatan Tidak Valid',
                null,
                null,
                null,
                '50000',
                '0'
            )
        )
    );

    // 34. Peralatan tetap tersimpan tetapi tersembunyi.
    check(
        'Peralatan pada kategori nonaktif tersembunyi',
        $peralatanModel->getById($idPeralatan) === null
        && $peralatanService->getDetailPeralatan(
            $idPeralatan
        ) !== null
    );

    // 35. Aktivasi kategori.
    check(
        'Mengaktifkan kembali kategori',
        berhasil(
            $kategoriService->ubahStatusKategori(
                $idKategori,
                1
            )
        )
    );

    // Buat unit inventaris sementara.
    $statement = $connection->prepare("
        INSERT INTO unit_inventaris (
            id_peralatan,
            kode_unit,
            kondisi_unit,
            status_operasional
        ) VALUES (
            :id_peralatan,
            :kode_unit,
            'Baik',
            'Siap'
        )
    ");

    $statement->execute([
        ':id_peralatan' => $idPeralatan,
        ':kode_unit' => 'TEST-' . $suffix
    ]);

    $idUnit = (int) $connection->lastInsertId();

    // 36. Menolak penghapusan peralatan yang memiliki unit.
    check(
        'Menolak hapus peralatan yang memiliki unit',
        ditolak(
            $peralatanService->hapusPeralatan(
                $idPeralatan
            )
        )
    );

    // Hapus unit sementara agar bisa menguji Hard Delete.
    $statement = $connection->prepare("
        DELETE FROM unit_inventaris
        WHERE id_unit = :id_unit
    ");

    $statement->execute([
        ':id_unit' => $idUnit
    ]);

    // 37. Hard Delete peralatan.
    check(
        'Menghapus peralatan tanpa referensi',
        berhasil(
            $peralatanService->hapusPeralatan(
                $idPeralatan
            )
        )
    );

    // 38. Peralatan benar-benar terhapus.
    check(
        'Peralatan sudah tidak ditemukan',
        $peralatanService->getDetailPeralatan(
            $idPeralatan
        ) === null
    );

    // 39. Hard Delete kategori.
    check(
        'Menghapus kategori tanpa peralatan',
        berhasil(
            $kategoriService->hapusKategori(
                $idKategori
            )
        )
    );

    // 40. Kategori benar-benar terhapus.
    check(
        'Kategori sudah tidak ditemukan',
        $kategoriService->getDetailKategori(
            $idKategori
        ) === null
    );

    // 41. Hapus kategori yang tidak ditemukan.
    check(
        'Menolak hapus kategori yang tidak ditemukan',
        ditolak(
            $kategoriService->hapusKategori(
                $idKategori
            )
        )
    );

    // 42. Hapus peralatan yang tidak ditemukan.
    check(
        'Menolak hapus peralatan yang tidak ditemukan',
        ditolak(
            $peralatanService->hapusPeralatan(
                $idPeralatan
            )
        )
    );

} catch (Throwable $exception) {
    $total++;
    $gagal++;

    echo PHP_EOL;
    echo '[ERROR] '
        . $exception->getMessage()
        . PHP_EOL;

} finally {
    if ($connection->inTransaction()) {
        $connection->rollBack();

        echo PHP_EOL;
        echo 'ROLLBACK berhasil dilakukan.' . PHP_EOL;
        echo 'Data pengujian tidak disimpan permanen.'
            . PHP_EOL;
    }
}

echo PHP_EOL;
echo "========================================" . PHP_EOL;
echo " HASIL PENGUJIAN SERVICE" . PHP_EOL;
echo "========================================" . PHP_EOL;

echo "Total pengujian : {$total}" . PHP_EOL;
echo "Berhasil        : {$lulus}" . PHP_EOL;
echo "Gagal           : {$gagal}" . PHP_EOL;

echo "========================================" . PHP_EOL;

if ($gagal === 0 && $total === 42) {
    echo "SELURUH PENGUJIAN BERHASIL." . PHP_EOL;
    exit(0);
}

echo "TERDAPAT PENGUJIAN YANG PERLU DIPERIKSA."
    . PHP_EOL;

exit(1);
