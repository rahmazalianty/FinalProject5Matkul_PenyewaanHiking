<?php

declare(strict_types=1);

// Pengujian hanya dapat dijalankan melalui terminal.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Pengujian hanya melalui terminal.');
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__
    . '/../app/Services/UserManagementService.php';
require_once __DIR__ . '/../app/Models/Pengguna.php';

$connection = null;
$totalLulus = 0;
$totalGagal = 0;

function cek(string $namaPengujian, bool $hasil): void
{
    global $totalLulus, $totalGagal;

    if ($hasil) {
        echo "[PASS] " . $namaPengujian . PHP_EOL;
        $totalLulus++;
    } else {
        echo "[FAIL] " . $namaPengujian . PHP_EOL;
        $totalGagal++;
    }
}

echo "========================================" . PHP_EOL;
echo "PENGUJIAN USER MANAGEMENT SERVICE" . PHP_EOL;
echo "========================================" . PHP_EOL;

try {
    $database = new Database();
    $connection = $database->getConnection();

    $service = new UserManagementService($connection);
    $model = new Pengguna($connection);

    echo "Koneksi database berhasil." . PHP_EOL;
    echo PHP_EOL;

    // Semua perubahan data testing akan dibatalkan.
    $connection->beginTransaction();

    // TEST 1: Daftar pengguna.
    $daftar = $service->getDaftarPengguna();

    cek(
        'Mengambil daftar pengguna',
        count($daftar) > 0
    );

    // TEST 2: Statistik pengguna.
    $statistik = $service->getStatistik();

    cek(
        'Mengambil statistik pengguna',
        $statistik['total_pengguna'] === count($daftar)
    );

    // TEST 3: Daftar seluruh peran.
    cek(
        'Mengambil seluruh peran',
        count($service->getPeran()) === 4
    );

    // TEST 4: Daftar peran petugas.
    $peranPetugas = $service->getPeran(true);

    $namaPeran = array_column(
        $peranPetugas,
        'nama_peran'
    );

    sort($namaPeran);

    cek(
        'Mengambil pilihan peran petugas',
        $namaPeran === [
            'Petugas Administrasi',
            'Petugas Gudang'
        ]
    );

    if (empty($peranPetugas)) {
        throw new RuntimeException(
            'Peran petugas tidak ditemukan.'
        );
    }

    $idPeran = (int) $peranPetugas[0]['id_peran'];

    // Mengambil akun Admin yang sudah tersedia.
    $admin = $model->getByEmail('admin@example.com');

    if ($admin === null) {
        throw new RuntimeException(
            'Akun Admin testing tidak ditemukan.'
        );
    }

    // Membuat data testing yang unik.
    $kode = bin2hex(random_bytes(5));

    $email = 'service-' . $kode . '@example.com';
    $emailBaru = 'updated-' . $kode . '@example.com';

    $password = bin2hex(random_bytes(16));

    // TEST 5: Menolak nama tidak valid.
    $hasil = $service->tambahPetugas(
        $idPeran,
        'A',
        $email,
        $password,
        $password,
        '081234567899'
    );

    cek(
        'Menolak nama lengkap tidak valid',
        !$hasil['success']
        && isset($hasil['errors']['nama_lengkap'])
    );

    // TEST 6: Menolak email tidak valid.
    $hasil = $service->tambahPetugas(
        $idPeran,
        'Petugas Service Testing',
        'email-salah',
        $password,
        $password,
        '081234567899'
    );

    cek(
        'Menolak format email tidak valid',
        !$hasil['success']
        && isset($hasil['errors']['email'])
    );

    // TEST 7: Menolak email duplikat.
    $hasil = $service->tambahPetugas(
        $idPeran,
        'Petugas Service Testing',
        $admin['email'],
        $password,
        $password,
        '081234567899'
    );

    cek(
        'Menolak email yang sudah terdaftar',
        !$hasil['success']
        && isset($hasil['errors']['email'])
    );

    // TEST 8: Menolak nomor telepon tidak valid.
    $hasil = $service->tambahPetugas(
        $idPeran,
        'Petugas Service Testing',
        $email,
        $password,
        $password,
        'ABC123'
    );

    cek(
        'Menolak nomor telepon tidak valid',
        !$hasil['success']
        && isset($hasil['errors']['nomor_telepon'])
    );

    // TEST 9: Menolak password terlalu pendek.
    $hasil = $service->tambahPetugas(
        $idPeran,
        'Petugas Service Testing',
        $email,
        '123',
        '123',
        '081234567899'
    );

    cek(
        'Menolak password terlalu pendek',
        !$hasil['success']
        && isset($hasil['errors']['password'])
    );

    // TEST 10: Menolak konfirmasi password berbeda.
    $hasil = $service->tambahPetugas(
        $idPeran,
        'Petugas Service Testing',
        $email,
        $password,
        'PasswordBerbeda123',
        '081234567899'
    );

    cek(
        'Menolak konfirmasi password berbeda',
        !$hasil['success']
        && isset(
            $hasil['errors']['konfirmasi_password']
        )
    );

    // TEST 11: Menolak pembuatan akun Admin.
    $hasil = $service->tambahPetugas(
        (int) $admin['id_peran'],
        'Admin Service Testing',
        $email,
        $password,
        $password,
        '081234567899'
    );

    cek(
        'Menolak pembuatan akun dengan peran Admin',
        !$hasil['success']
        && isset($hasil['errors']['id_peran'])
    );

    // TEST 12: Membuat akun petugas valid.
    $hasil = $service->tambahPetugas(
        $idPeran,
        'Petugas Service Testing',
        $email,
        $password,
        $password,
        '081234567899',
        'Alamat testing'
    );

    cek(
        'Berhasil menambahkan akun petugas',
        $hasil['success']
    );

    $akun = $model->getByEmail($email);

    if ($akun === null) {
        throw new RuntimeException(
            'Akun petugas testing tidak ditemukan.'
        );
    }

    $idPengguna = (int) $akun['id_pengguna'];

    // TEST 13: Mengambil detail pengguna.
    $detail = $service->getDetailPengguna(
        $idPengguna
    );

    cek(
        'Mengambil detail pengguna',
        $detail !== null
        && $detail['email'] === $email
    );

    // TEST 14: Pencarian pengguna.
    $hasilCari = $service->getDaftarPengguna(
        $email
    );

    cek(
        'Pencarian pengguna berdasarkan email',
        count($hasilCari) === 1
        && (int) $hasilCari[0]['id_pengguna']
            === $idPengguna
    );

    // TEST 15: Menolak edit dengan email duplikat.
    $hasil = $service->editPengguna(
        $idPengguna,
        'Petugas Service Testing',
        $admin['email'],
        '081234567899',
        'Alamat testing'
    );

    cek(
        'Menolak edit menggunakan email pengguna lain',
        !$hasil['success']
        && isset($hasil['errors']['email'])
    );

    // TEST 16: Edit data pengguna.
    $hasil = $service->editPengguna(
        $idPengguna,
        'Petugas Service Updated',
        $emailBaru,
        '081234567898',
        'Alamat baru'
    );

    $detail = $service->getDetailPengguna(
        $idPengguna
    );

    cek(
        'Berhasil memperbarui informasi pengguna',
        $hasil['success']
        && $detail !== null
        && $detail['email'] === $emailBaru
        && $detail['nama_lengkap']
            === 'Petugas Service Updated'
    );

    // TEST 17: Menyimpan tanpa perubahan.
    $hasil = $service->editPengguna(
        $idPengguna,
        'Petugas Service Updated',
        $emailBaru,
        '081234567898',
        'Alamat baru'
    );

    cek(
        'Menangani penyimpanan tanpa perubahan',
        $hasil['success']
        && $hasil['message']
            === 'Tidak ada perubahan data pengguna.'
    );

    // TEST 18: Menonaktifkan akun.
    $hasil = $service->ubahStatusPengguna(
        $idPengguna,
        0
    );

    $detail = $service->getDetailPengguna(
        $idPengguna
    );

    cek(
        'Berhasil menonaktifkan akun',
        $hasil['success']
        && $detail !== null
        && (int) $detail['status_aktif'] === 0
    );

    // TEST 19: Filter akun nonaktif.
    $hasilFilter = $service->getDaftarPengguna(
        $emailBaru,
        $idPeran,
        0
    );

    cek(
        'Filter pengguna nonaktif',
        count($hasilFilter) === 1
        && (int) $hasilFilter[0]['id_pengguna']
            === $idPengguna
    );

    // TEST 20: Mengaktifkan kembali akun.
    $hasil = $service->ubahStatusPengguna(
        $idPengguna,
        1
    );

    $detail = $service->getDetailPengguna(
        $idPengguna
    );

    cek(
        'Berhasil mengaktifkan kembali akun',
        $hasil['success']
        && $detail !== null
        && (int) $detail['status_aktif'] === 1
    );

    // TEST 21: Menolak status tidak valid.
    $hasil = $service->ubahStatusPengguna(
        $idPengguna,
        2
    );

    cek(
        'Menolak nilai status tidak valid',
        !$hasil['success']
    );

    // TEST 22: Melindungi status akun Admin.
    $hasil = $service->ubahStatusPengguna(
        (int) $admin['id_pengguna'],
        0
    );

    cek(
        'Melindungi akun Admin dari nonaktivasi',
        !$hasil['success']
    );

    // TEST 23: Melindungi informasi akun Admin.
    $hasil = $service->editPengguna(
        (int) $admin['id_pengguna'],
        'Admin Updated',
        $admin['email'],
        '081234567899'
    );

    cek(
        'Melindungi akun Admin dari perubahan',
        !$hasil['success']
    );

    // TEST 24: ID pengguna tidak valid.
    cek(
        'Menolak ID pengguna tidak valid',
        $service->getDetailPengguna(0) === null
    );

    // TEST 25: Status sama dengan sebelumnya.
    $hasil = $service->ubahStatusPengguna(
        $idPengguna,
        1
    );

    cek(
        'Menangani status tanpa perubahan',
        $hasil['success']
        && $hasil['message']
            === 'Tidak ada perubahan status pengguna.'
    );

    // TEST 26: Menolak alamat terlalu panjang.
    $hasil = $service->editPengguna(
        $idPengguna,
        'Petugas Service Updated',
        $emailBaru,
        '081234567898',
        str_repeat('A', 1001)
    );

    cek(
        'Menolak alamat terlalu panjang',
        !$hasil['success']
        && isset($hasil['errors']['alamat'])
    );

} catch (Throwable $e) {
    $totalGagal++;

    echo "[ERROR] "
        . $e->getMessage()
        . PHP_EOL;

} finally {
    // Membatalkan semua perubahan data testing.
    if (
        $connection instanceof PDO
        && $connection->inTransaction()
    ) {
        $connection->rollBack();

        echo PHP_EOL;
        echo "ROLLBACK BERHASIL." . PHP_EOL;
        echo "Perubahan data testing dibatalkan."
            . PHP_EOL;
    }
}

echo PHP_EOL;
echo "========================================" . PHP_EOL;
echo "HASIL PENGUJIAN SERVICE" . PHP_EOL;
echo "Lulus : " . $totalLulus . PHP_EOL;
echo "Gagal : " . $totalGagal . PHP_EOL;
echo "========================================" . PHP_EOL;

exit(
    $totalGagal === 0 && $totalLulus === 26
        ? 0
        : 1
);