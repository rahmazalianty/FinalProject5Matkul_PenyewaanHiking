<?php

declare(strict_types=1);

// Script hanya boleh dijalankan melalui terminal
if (PHP_SAPI !== 'cli') {

    http_response_code(403);

    exit('Akses ditolak.');
}

require_once __DIR__ . '/../config/Database.php';

try {

    $database = new Database();
    $connection = $database->getConnection();

    // Memeriksa apakah akun Admin sudah tersedia
    $sql = "SELECT COUNT(*)
            FROM pengguna p
            INNER JOIN peran r
                ON p.id_peran = r.id_peran
            WHERE r.nama_peran = 'Admin'";

    $jumlahAdmin = (int) $connection
        ->query($sql)
        ->fetchColumn();

    if ($jumlahAdmin > 0) {

        exit(
            "Akun Admin sudah tersedia.\n"
        );
    }

    echo "================================\n";
    echo " PEMBUATAN AKUN ADMIN AWAL\n";
    echo "================================\n\n";

    echo "Nama lengkap: ";
    $namaLengkap = trim(fgets(STDIN));

    echo "Email: ";
    $email = strtolower(trim(fgets(STDIN)));

    echo "Nomor telepon: ";
    $nomorTelepon = trim(fgets(STDIN));

    $password = getenv('HIKING_ADMIN_PASSWORD');

    // Validasi input
    if (
        mb_strlen($namaLengkap) < 3 ||
        mb_strlen($namaLengkap) > 100
    ) {
        exit("Nama harus 3-100 karakter.\n");
    }

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 150
    ) {
        exit("Email tidak valid.\n");
    }

    if (
        !preg_match(
            '/^\+?[0-9]{8,15}$/',
            $nomorTelepon
        )
    ) {
        exit("Nomor telepon tidak valid.\n");
    }

    if (
        $password === false ||
        strlen($password) < 12 ||
        strlen($password) > 72 ||
        strpos($password, "\0") !== false
    ) {
        exit("Password Admin harus 12-72 byte.\n");
    }

    // Memeriksa email duplikat
    $statement = $connection->prepare(
        "SELECT COUNT(*)
         FROM pengguna
         WHERE email = :email"
    );

    $statement->execute([
        'email' => $email
    ]);

    if ((int) $statement->fetchColumn() > 0) {

        exit("Email sudah terdaftar.\n");
    }

    // Hash password
    $passwordHash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Menyimpan akun Admin
    $sql = "INSERT INTO pengguna (
                id_peran,
                nama_lengkap,
                email,
                kata_sandi_hash,
                nomor_telepon,
                alamat,
                status_aktif
            ) VALUES (
                (
                    SELECT id_peran
                    FROM peran
                    WHERE nama_peran = 'Admin'
                ),
                :nama_lengkap,
                :email,
                :kata_sandi_hash,
                :nomor_telepon,
                NULL,
                1
            )";

    $statement = $connection->prepare($sql);

    $statement->execute([
        'nama_lengkap' => $namaLengkap,
        'email' => $email,
        'kata_sandi_hash' => $passwordHash,
        'nomor_telepon' => $nomorTelepon
    ]);

    echo "\n================================\n";
    echo " AKUN ADMIN BERHASIL DIBUAT\n";
    echo "================================\n";
    echo "Nama  : {$namaLengkap}\n";
    echo "Email : {$email}\n";
    echo "Peran : Admin\n";

} catch (Throwable $e) {

    error_log($e->getMessage());

    exit("Gagal membuat akun Admin.\n");
}
