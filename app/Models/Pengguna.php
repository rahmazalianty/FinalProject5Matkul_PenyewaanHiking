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
        /**
     * Mengambil daftar pengguna dengan pencarian
     * dan filter berdasarkan peran serta status.
     */
    public function getAll(
        string $keyword = '',
        ?int $idPeran = null,
        ?int $statusAktif = null
    ): array {
        $sql = "
            SELECT
                p.id_pengguna,
                p.id_peran,
                p.nama_lengkap,
                p.email,
                p.nomor_telepon,
                p.status_aktif,
                p.dibuat_pada,
                r.nama_peran
            FROM pengguna p
            INNER JOIN peran r
                ON p.id_peran = r.id_peran
            WHERE 1 = 1
        ";

        $params = [];

        $keyword = trim($keyword);

        if ($keyword !== '') {
            $sql .= "
                AND (
                    p.nama_lengkap LIKE :keyword_nama
                    OR p.email LIKE :keyword_email
                )
            ";

            $params['keyword_nama'] = '%' . $keyword . '%';
            $params['keyword_email'] = '%' . $keyword . '%';
        }

        if ($idPeran !== null) {
            $sql .= " AND p.id_peran = :id_peran";

            $params['id_peran'] = $idPeran;
        }

        if ($statusAktif !== null) {
            $sql .= " AND p.status_aktif = :status_aktif";

            $params['status_aktif'] = $statusAktif;
        }

        $sql .= "
            ORDER BY
                p.id_peran ASC,
                p.nama_lengkap ASC
        ";

        $stmt = $this->connection->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(
                ':' . $key,
                $value,
                is_int($value)
                    ? PDO::PARAM_INT
                    : PDO::PARAM_STR
            );
        }

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
        /**
     * Mengambil detail lengkap pengguna
     * berdasarkan ID pengguna.
     */
    public function getDetailById(int $idPengguna): ?array
    {
        $sql = "
            SELECT
                p.id_pengguna,
                p.id_peran,
                p.nama_lengkap,
                p.email,
                p.nomor_telepon,
                p.alamat,
                p.status_aktif,
                p.dibuat_pada,
                p.diperbarui_pada,
                r.nama_peran
            FROM pengguna p
            INNER JOIN peran r
                ON p.id_peran = r.id_peran
            WHERE p.id_pengguna = :id_pengguna
            LIMIT 1
        ";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_pengguna',
            $idPengguna,
            PDO::PARAM_INT
        );

        $stmt->execute();

        $pengguna = $stmt->fetch(PDO::FETCH_ASSOC);

        return $pengguna ?: null;
    }
        /**
     * Mengambil statistik pengguna untuk
     * halaman pengelolaan pengguna.
     */
    public function getStatistik(): array
    {
        $sql = "
            SELECT
                COUNT(*) AS total_pengguna,

                COALESCE(SUM(
                    CASE
                        WHEN p.status_aktif = 1
                        THEN 1 ELSE 0
                    END
                ), 0) AS pengguna_aktif,

                COALESCE(SUM(
                    CASE
                        WHEN p.status_aktif = 0
                        THEN 1 ELSE 0
                    END
                ), 0) AS pengguna_nonaktif,

                COALESCE(SUM(
                    CASE
                        WHEN r.nama_peran IN (
                            'Petugas Administrasi',
                            'Petugas Gudang'
                        )
                        THEN 1 ELSE 0
                    END
                ), 0) AS total_petugas,

                COALESCE(SUM(
                    CASE
                        WHEN r.nama_peran = 'Pelanggan'
                        THEN 1 ELSE 0
                    END
                ), 0) AS total_pelanggan

            FROM pengguna p
            INNER JOIN peran r
                ON p.id_peran = r.id_peran
        ";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute();

        $statistik = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_pengguna' =>
                (int) ($statistik['total_pengguna'] ?? 0),

            'pengguna_aktif' =>
                (int) ($statistik['pengguna_aktif'] ?? 0),

            'pengguna_nonaktif' =>
                (int) ($statistik['pengguna_nonaktif'] ?? 0),

            'total_petugas' =>
                (int) ($statistik['total_petugas'] ?? 0),

            'total_pelanggan' =>
                (int) ($statistik['total_pelanggan'] ?? 0)
        ];
    }
        /**
     * Mengambil daftar peran pengguna.
     * Parameter petugasSaja digunakan untuk
     * membatasi pilihan peran saat membuat akun petugas.
     */
    public function getPeran(
        bool $petugasSaja = false
    ): array {
        $sql = "
            SELECT
                id_peran,
                nama_peran,
                deskripsi
            FROM peran
        ";

        if ($petugasSaja) {
            $sql .= "
                WHERE nama_peran IN (
                    'Petugas Administrasi',
                    'Petugas Gudang'
                )
            ";
        }

        $sql .= " ORDER BY id_peran ASC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
        /**
     * Menambahkan akun petugas baru.
     * Hanya menerima peran Petugas Administrasi
     * dan Petugas Gudang.
     */
    public function createPetugas(
        int $idPeran,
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

        $sql = "
            INSERT INTO pengguna (
                id_peran,
                nama_lengkap,
                email,
                kata_sandi_hash,
                nomor_telepon,
                alamat,
                status_aktif
            )
            SELECT
                r.id_peran,
                :nama_lengkap,
                :email,
                :kata_sandi_hash,
                :nomor_telepon,
                :alamat,
                1
            FROM peran r
            WHERE r.id_peran = :id_peran
            AND r.nama_peran IN (
                'Petugas Administrasi',
                'Petugas Gudang'
            )
        ";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_peran',
            $idPeran,
            PDO::PARAM_INT
        );

        $stmt->bindValue(
            ':nama_lengkap',
            $namaLengkap,
            PDO::PARAM_STR
        );

        $stmt->bindValue(
            ':email',
            strtolower(trim($email)),
            PDO::PARAM_STR
        );

        $stmt->bindValue(
            ':kata_sandi_hash',
            $passwordHash,
            PDO::PARAM_STR
        );

        $stmt->bindValue(
            ':nomor_telepon',
            $nomorTelepon,
            PDO::PARAM_STR
        );

        $stmt->bindValue(
            ':alamat',
            $alamat,
            $alamat === null
                ? PDO::PARAM_NULL
                : PDO::PARAM_STR
        );

        $stmt->execute();

        return $stmt->rowCount() === 1;
    }
        /**
     * Memperbarui informasi pengguna.
     * Akun Admin tidak dapat diubah melalui method ini.
     */
    public function updatePengguna(
        int $idPengguna,
        string $namaLengkap,
        string $email,
        string $nomorTelepon,
        ?string $alamat = null
    ): bool {
        $sql = "
            UPDATE pengguna p
            INNER JOIN peran r
                ON p.id_peran = r.id_peran
            SET
                p.nama_lengkap = :nama_lengkap,
                p.email = :email,
                p.nomor_telepon = :nomor_telepon,
                p.alamat = :alamat
            WHERE p.id_pengguna = :id_pengguna
            AND r.nama_peran IN (
                'Petugas Administrasi',
                'Petugas Gudang',
                'Pelanggan'
            )
        ";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_pengguna',
            $idPengguna,
            PDO::PARAM_INT
        );

        $stmt->bindValue(
            ':nama_lengkap',
            trim($namaLengkap),
            PDO::PARAM_STR
        );

        $stmt->bindValue(
            ':email',
            strtolower(trim($email)),
            PDO::PARAM_STR
        );

        $stmt->bindValue(
            ':nomor_telepon',
            trim($nomorTelepon),
            PDO::PARAM_STR
        );

        $stmt->bindValue(
            ':alamat',
            $alamat,
            $alamat === null
                ? PDO::PARAM_NULL
                : PDO::PARAM_STR
        );

        $stmt->execute();

        return $stmt->rowCount() === 1;
    }
        /**
     * Mengaktifkan atau menonaktifkan akun pengguna.
     * Akun Admin tidak dapat dinonaktifkan.
     */
    public function updateStatus(
        int $idPengguna,
        int $statusAktif
    ): bool {
        if (!in_array($statusAktif, [0, 1], true)) {
            return false;
        }

        $sql = "
            UPDATE pengguna p
            INNER JOIN peran r
                ON p.id_peran = r.id_peran
            SET
                p.status_aktif = :status_aktif
            WHERE p.id_pengguna = :id_pengguna
            AND r.nama_peran IN (
                'Petugas Administrasi',
                'Petugas Gudang',
                'Pelanggan'
            )
        ";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_pengguna',
            $idPengguna,
            PDO::PARAM_INT
        );

        $stmt->bindValue(
            ':status_aktif',
            $statusAktif,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->rowCount() === 1;
    }
        /**
     * Memeriksa apakah email sudah digunakan
     * oleh pengguna lain, selain pengguna
     * yang sedang diedit.
     */
    public function emailExistsExceptId(
        string $email,
        int $idPengguna
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM pengguna
            WHERE email = :email
            AND id_pengguna != :id_pengguna
        ";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':email',
            strtolower(trim($email)),
            PDO::PARAM_STR
        );

        $stmt->bindValue(
            ':id_pengguna',
            $idPengguna,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }
}