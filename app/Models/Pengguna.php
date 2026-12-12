<?php

declare(strict_types=1);

class Pengguna
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    // Mencari pengguna berdasarkan email
    public function getByEmail(string $email): ?array
    {
        $sql = "SELECT
                    p.id_pengguna,
                    p.id_peran,
                    p.nama_lengkap,
                    p.email,
                    p.kata_sandi_hash,
                    p.nomor_telepon,
                    p.alamat,
                    p.status_aktif,
                    r.nama_peran
                FROM pengguna p
                INNER JOIN peran r
                    ON p.id_peran = r.id_peran
                WHERE p.email = :email
                LIMIT 1";

        $statement = $this->connection->prepare($sql);

        $statement->bindValue(
            ':email',
            $email,
            PDO::PARAM_STR
        );

        $statement->execute();

        $result = $statement->fetch();

        return $result !== false ? $result : null;
    }

    // Memeriksa apakah email sudah terdaftar
    public function emailExists(string $email): bool
    {
        return $this->getByEmail($email) !== null;
    }

    // Registrasi khusus pelanggan
    public function registerPelanggan(
        string $namaLengkap,
        string $email,
        string $password,
        string $nomorTelepon,
        ?string $alamat = null
    ): bool {

        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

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
                        WHERE nama_peran = 'Pelanggan'
                    ),
                    :nama_lengkap,
                    :email,
                    :kata_sandi_hash,
                    :nomor_telepon,
                    :alamat,
                    1
                )";

        $statement = $this->connection->prepare($sql);

        return $statement->execute([
            'nama_lengkap' => $namaLengkap,
            'email' => $email,
            'kata_sandi_hash' => $passwordHash,
            'nomor_telepon' => $nomorTelepon,
            'alamat' => $alamat
        ]);
    }
        // Mengambil informasi pengguna berdasarkan ID
    public function getById(int $id): ?array
    {
        $sql = "SELECT
                    p.id_pengguna,
                    p.id_peran,
                    p.nama_lengkap,
                    p.email,
                    p.status_aktif,
                    r.nama_peran
                FROM pengguna p
                INNER JOIN peran r
                    ON p.id_peran = r.id_peran
                WHERE p.id_pengguna = :id
                LIMIT 1";

        $statement = $this->connection->prepare($sql);

        $statement->bindValue(
            ':id',
            $id,
            PDO::PARAM_INT
        );

        $statement->execute();

        $result = $statement->fetch();

        return $result !== false ? $result : null;
    }
}
