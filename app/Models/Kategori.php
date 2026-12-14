<?php

declare(strict_types=1);

class Kategori
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Mengambil kategori aktif untuk katalog publik.
     */
    public function getAllAktif(): array
    {
        $sql = "
            SELECT
                id_kategori,
                nama_kategori,
                deskripsi
            FROM kategori
            WHERE status_aktif = 1
            ORDER BY nama_kategori ASC
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute();

        return $statement->fetchAll();
    }

    /**
     * Mengambil seluruh kategori beserta jumlah peralatan.
     * Mendukung pencarian dan filter status.
     */
    public function getAll(
        string $keyword = '',
        ?int $statusAktif = null
    ): array {
        $sql = "
            SELECT
                k.id_kategori,
                k.nama_kategori,
                k.deskripsi,
                k.status_aktif,
                (
                    SELECT COUNT(*)
                    FROM peralatan p
                    WHERE p.id_kategori = k.id_kategori
                ) AS jumlah_peralatan
            FROM kategori k
            WHERE 1 = 1
        ";

        $keyword = trim($keyword);

        if ($keyword !== '') {
            $sql .= "
                AND (
                    k.nama_kategori LIKE :keyword_nama
                    OR k.deskripsi LIKE :keyword_deskripsi
                )
            ";
        }

        if ($statusAktif !== null) {
            $sql .= "
                AND k.status_aktif = :status_aktif
            ";
        }

        $sql .= "
            ORDER BY k.nama_kategori ASC
        ";

        $statement = $this->connection->prepare($sql);

        if ($keyword !== '') {
            $statement->bindValue(
                ':keyword_nama',
                '%' . $keyword . '%',
                PDO::PARAM_STR
            );

            $statement->bindValue(
                ':keyword_deskripsi',
                '%' . $keyword . '%',
                PDO::PARAM_STR
            );
        }

        if ($statusAktif !== null) {
            $statement->bindValue(
                ':status_aktif',
                $statusAktif,
                PDO::PARAM_INT
            );
        }

        $statement->execute();

        return $statement->fetchAll();
    }

    /**
     * Mengambil detail kategori berdasarkan ID.
     */
    public function getById(int $idKategori): ?array
    {
        $sql = "
            SELECT
                k.id_kategori,
                k.nama_kategori,
                k.deskripsi,
                k.status_aktif,
                (
                    SELECT COUNT(*)
                    FROM peralatan p
                    WHERE p.id_kategori = k.id_kategori
                ) AS jumlah_peralatan
            FROM kategori k
            WHERE k.id_kategori = :id_kategori
            LIMIT 1
        ";

        $statement = $this->connection->prepare($sql);

        $statement->bindValue(
            ':id_kategori',
            $idKategori,
            PDO::PARAM_INT
        );

        $statement->execute();

        $kategori = $statement->fetch();

        return $kategori === false ? null : $kategori;
    }

    /**
     * Menghitung statistik kategori.
     */
    public function getStatistik(): array
    {
        $sql = "
            SELECT
                COUNT(*) AS total_kategori,
                COALESCE(
                    SUM(
                        CASE
                            WHEN status_aktif = 1 THEN 1
                            ELSE 0
                        END
                    ), 0
                ) AS kategori_aktif,
                COALESCE(
                    SUM(
                        CASE
                            WHEN status_aktif = 0 THEN 1
                            ELSE 0
                        END
                    ), 0
                ) AS kategori_nonaktif
            FROM kategori
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute();

        $statistik = $statement->fetch();

        return [
            'total_kategori' =>
                (int) $statistik['total_kategori'],

            'kategori_aktif' =>
                (int) $statistik['kategori_aktif'],

            'kategori_nonaktif' =>
                (int) $statistik['kategori_nonaktif']
        ];
    }

    /**
     * Memeriksa apakah nama kategori sudah digunakan.
     *
     * ID pengecualian digunakan ketika mengedit kategori.
     */
    public function namaExists(
        string $namaKategori,
        ?int $exceptId = null
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM kategori
            WHERE nama_kategori = :nama_kategori
        ";

        if ($exceptId !== null) {
            $sql .= "
                AND id_kategori != :except_id
            ";
        }

        $statement = $this->connection->prepare($sql);

        $statement->bindValue(
            ':nama_kategori',
            $namaKategori,
            PDO::PARAM_STR
        );

        if ($exceptId !== null) {
            $statement->bindValue(
                ':except_id',
                $exceptId,
                PDO::PARAM_INT
            );
        }

        $statement->execute();

        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * Menambahkan kategori baru.
     */
    public function create(
        string $namaKategori,
        ?string $deskripsi = null
    ): bool {
        $sql = "
            INSERT INTO kategori (
                nama_kategori,
                deskripsi,
                status_aktif
            ) VALUES (
                :nama_kategori,
                :deskripsi,
                1
            )
        ";

        $statement = $this->connection->prepare($sql);

        $statement->execute([
            ':nama_kategori' => $namaKategori,
            ':deskripsi' => $deskripsi
        ]);

        return $statement->rowCount() === 1;
    }

    /**
     * Memperbarui informasi kategori.
     */
    public function update(
        int $idKategori,
        string $namaKategori,
        ?string $deskripsi = null
    ): bool {
        $sql = "
            UPDATE kategori
            SET
                nama_kategori = :nama_kategori,
                deskripsi = :deskripsi
            WHERE id_kategori = :id_kategori
        ";

        $statement = $this->connection->prepare($sql);

        $statement->execute([
            ':id_kategori' => $idKategori,
            ':nama_kategori' => $namaKategori,
            ':deskripsi' => $deskripsi
        ]);

        return $statement->rowCount() === 1;
    }

    /**
     * Mengaktifkan atau menonaktifkan kategori.
     */
    public function updateStatus(
        int $idKategori,
        int $statusAktif
    ): bool {
        if (!in_array($statusAktif, [0, 1], true)) {
            return false;
        }

        $sql = "
            UPDATE kategori
            SET status_aktif = :status_aktif
            WHERE id_kategori = :id_kategori
        ";

        $statement = $this->connection->prepare($sql);

        $statement->bindValue(
            ':id_kategori',
            $idKategori,
            PDO::PARAM_INT
        );

        $statement->bindValue(
            ':status_aktif',
            $statusAktif,
            PDO::PARAM_INT
        );

        $statement->execute();

        return $statement->rowCount() === 1;
    }
    /**
     * Menghapus kategori yang belum memiliki peralatan.
     */
    public function delete(int $idKategori): bool
    {
        $sql = "
            DELETE FROM kategori
            WHERE id_kategori = :id_kategori
                AND NOT EXISTS (
                    SELECT 1
                    FROM peralatan p
                    WHERE p.id_kategori = kategori.id_kategori
                )
        ";

        $statement = $this->connection->prepare($sql);

        $statement->bindValue(
            ':id_kategori',
            $idKategori,
            PDO::PARAM_INT
        );

        $statement->execute();

        return $statement->rowCount() === 1;
    }
}