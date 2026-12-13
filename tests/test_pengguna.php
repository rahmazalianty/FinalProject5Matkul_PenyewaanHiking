<?php

declare(strict_types=1);

// Membatasi pengujian melalui terminal.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Pengujian hanya melalui terminal.');
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../app/Models/Pengguna.php';

$connection = null;
$totalLulus = 0;
$totalGagal = 0;

function cek(
    string $namaPengujian,
    bool $hasil
): void {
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
echo "PENGUJIAN MODEL PENGGUNA" . PHP_EOL;
echo "========================================" . PHP_EOL;

try {
    $database = new Database();
    $connection = $database->getConnection();

    $model = new Pengguna($connection);

    echo "Koneksi database berhasil." . PHP_EOL;
    echo PHP_EOL;

    // Semua perubahan testing akan dibatalkan.
    $connection->beginTransaction();

    // TEST 1: Daftar pengguna
    $pengguna = $model->getAll();

    cek(
        'getAll - mengambil daftar pengguna',
        count($pengguna) > 0
    );

    // TEST 2: Statistik pengguna
    $statistik = $model->getStatistik();

    cek(
        'getStatistik - menghitung total pengguna',
        $statistik['total_pengguna'] === count($pengguna)
    );

    // TEST 3: Daftar peran
    $peran = $model->getPeran();

    cek(
        'getPeran - mengambil empat peran',
        count($peran) === 4
    );

    // TEST 4: Filter peran petugas
    $peranPetugas = $model->getPeran(true);

    $namaPeranPetugas = array_column(
        $peranPetugas,
        'nama_peran'
    );

    sort($namaPeranPetugas);

    cek(
        'getPeran - hanya dua peran petugas',
        $namaPeranPetugas === [
            'Petugas Administrasi',
            'Petugas Gudang'
        ]
    );

    // Membuat data sementara yang unik.
    $kodeUnik = bin2hex(random_bytes(5));

    $email = 'testing-' . $kodeUnik . '@example.com';
    $emailBaru = 'edit-' . $kodeUnik . '@example.com';

    $password = bin2hex(random_bytes(16));

    // TEST 5: Membuat akun petugas
    $berhasil = $model->createPetugas(
        (int) $peranPetugas[0]['id_peran'],
        'Petugas Model Testing',
        $email,
        $password,
        '081234567899',
        'Alamat testing'
    );

    cek(
        'createPetugas - membuat akun petugas',
        $berhasil
    );

    $akun = $model->getByEmail($email);

    if ($akun === null) {
        throw new RuntimeException(
            'Akun testing tidak ditemukan.'
        );
    }

    $idPengguna = (int) $akun['id_pengguna'];

    // TEST 6: Password hashing
    cek(
        'Password disimpan dalam bentuk hash',
        $akun['kata_sandi_hash'] !== $password
        && password_verify(
            $password,
            $akun['kata_sandi_hash']
        )
    );

    // TEST 7: Detail pengguna
    $detail = $model->getDetailById($idPengguna);

    cek(
        'getDetailById - mengambil detail pengguna',
        $detail !== null
        && $detail['email'] === $email
        && !array_key_exists(
            'kata_sandi_hash',
            $detail
        )
    );

    // TEST 8: Pencarian pengguna
    $hasilCari = $model->getAll($email);

    cek(
        'getAll - pencarian berdasarkan email',
        count($hasilCari) === 1
        && (int) $hasilCari[0]['id_pengguna']
            === $idPengguna
    );

    // TEST 9: Filter peran
    $hasilFilter = $model->getAll(
        $email,
        (int) $akun['id_peran']
    );

    cek(
        'getAll - filter berdasarkan peran',
        count($hasilFilter) === 1
        && (int) $hasilFilter[0]['id_pengguna']
            === $idPengguna
    );

    // TEST 10: Edit informasi pengguna
    $berhasil = $model->updatePengguna(
        $idPengguna,
        'Petugas Testing Updated',
        $emailBaru,
        '081234567898',
        'Alamat testing baru'
    );

    $detail = $model->getDetailById($idPengguna);

    cek(
        'updatePengguna - memperbarui informasi',
        $berhasil
        && $detail !== null
        && $detail['email'] === $emailBaru
        && $detail['nama_lengkap']
            === 'Petugas Testing Updated'
    );

    // TEST 11: Email milik sendiri
    cek(
        'emailExistsExceptId - email sendiri',
        !$model->emailExistsExceptId(
            $emailBaru,
            $idPengguna
        )
    );

    // TEST 12: Email milik pengguna lain
    cek(
        'emailExistsExceptId - email duplikat',
        $model->emailExistsExceptId(
            $pengguna[0]['email'],
            $idPengguna
        )
    );

    // TEST 13: Nonaktifkan akun
    $berhasil = $model->updateStatus(
        $idPengguna,
        0
    );

    $detail = $model->getDetailById($idPengguna);

    cek(
        'updateStatus - menonaktifkan akun',
        $berhasil
        && (int) $detail['status_aktif'] === 0
    );

    // TEST 14: Filter akun nonaktif
    $hasilNonaktif = $model->getAll(
        $emailBaru,
        null,
        0
    );

    cek(
        'getAll - filter akun nonaktif',
        count($hasilNonaktif) === 1
        && (int) $hasilNonaktif[0]['id_pengguna']
            === $idPengguna
    );

    // TEST 15: Aktifkan kembali akun
    $berhasil = $model->updateStatus(
        $idPengguna,
        1
    );

    $detail = $model->getDetailById($idPengguna);

    cek(
        'updateStatus - mengaktifkan kembali akun',
        $berhasil
        && (int) $detail['status_aktif'] === 1
    );

    // TEST 16: Status tidak valid
    cek(
        'updateStatus - menolak status tidak valid',
        !$model->updateStatus($idPengguna, 2)
    );

    // Mengambil data Admin.
    $admin = $model->getByEmail(
        'admin@example.com'
    );

    if ($admin === null) {
        throw new RuntimeException(
            'Akun Admin testing tidak ditemukan.'
        );
    }

    // TEST 17: Perlindungan status Admin
    cek(
        'Perlindungan akun Admin dari nonaktivasi',
        !$model->updateStatus(
            (int) $admin['id_pengguna'],
            0
        )
    );

    // TEST 18: Perlindungan informasi Admin
    cek(
        'Perlindungan akun Admin dari perubahan',
        !$model->updatePengguna(
            (int) $admin['id_pengguna'],
            'Admin Testing Updated',
            $admin['email'],
            '081234567899',
            null
        )
    );

    // TEST 19: Menolak pembuatan akun Admin
    cek(
        'createPetugas - menolak peran Admin',
        !$model->createPetugas(
            (int) $admin['id_peran'],
            'Admin Tidak Valid',
            'invalid-' . $kodeUnik . '@example.com',
            $password,
            '081234567899'
        )
    );

} catch (Throwable $e) {
    $totalGagal++;

    echo "[ERROR] "
        . $e->getMessage()
        . PHP_EOL;

} finally {
    // Membatalkan seluruh perubahan data testing.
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
echo "HASIL PENGUJIAN" . PHP_EOL;
echo "Lulus : " . $totalLulus . PHP_EOL;
echo "Gagal : " . $totalGagal . PHP_EOL;
echo "========================================" . PHP_EOL;

exit($totalGagal === 0 ? 0 : 1);