<?php

declare(strict_types=1);

class Peralatan
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Mengambil peralatan aktif untuk katalog publik.
     */
    public function getAllAktif(): array
    {
        $sql = "
            SELECT
                p.id_peralatan,
                p.id_kategori,
                p.nama_peralatan,
                p.merek,
                p.deskripsi,
                p.spesifikasi,
                p.harga_sewa_per_hari,
                p.denda_per_hari,
                p.lokasi_foto,
                k.nama_kategori
            FROM peralatan p
            INNER JOIN kategori k
                ON p.id_kategori = k.id_kategori
            WHERE p.status_aktif = 1
                AND k.status_aktif = 1
            ORDER BY p.nama_peralatan ASC
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute();

        return $statement->fetchAll();
    }

    /**
     * Mengambil detail peralatan aktif untuk publik.
     */
    public function getById(int $id): ?array
    {
        $sql = "
            SELECT
                p.id_peralatan,
                p.id_kategori,
                p.nama_peralatan,
                p.merek,
                p.deskripsi,
                p.spesifikasi,
                p.harga_sewa_per_hari,
                p.denda_per_hari,
                p.lokasi_foto,
                k.nama_kategori
            FROM peralatan p
            INNER JOIN kategori k
                ON p.id_kategori = k.id_kategori
            WHERE p.id_peralatan = :id
                AND p.status_aktif = 1
                AND k.status_aktif = 1
            LIMIT 1
        ";

        $statement = $this->connection->prepare($sql);

        $statement->bindValue(
            ':id',
            $id,
            PDO::PARAM_INT
        );

        $statement->execute();

        $peralatan = $statement->fetch();

        return $peralatan === false ? null : $peralatan;
    }

    /**
     * Mengambil seluruh peralatan untuk Admin.
     * Mendukung pencarian dan filter.
     */
    public function getAll(
        string $keyword = '',
        ?int $idKategori = null,
        ?int $statusAktif = null
    ): array {
        $sql = "
            SELECT
                p.id_peralatan,
                p.id_kategori,
                p.nama_peralatan,
                p.merek,
                p.deskripsi,
                p.spesifikasi,
                p.harga_sewa_per_hari,
                p.denda_per_hari,
                p.lokasi_foto,
                p.status_aktif,
                p.dibuat_pada,
                p.diperbarui_pada,
                k.nama_kategori,
                k.status_aktif AS status_kategori,
                (
                    SELECT COUNT(*)
                    FROM unit_inventaris u
                    WHERE u.id_peralatan = p.id_peralatan
                ) AS jumlah_unit,
                (
                    SELECT COUNT(*)
                    FROM unit_inventaris u
                    WHERE u.id_peralatan = p.id_peralatan
                        AND u.status_operasional = 'Siap'
                ) AS jumlah_unit_siap
            FROM peralatan p
            INNER JOIN kategori k
                ON p.id_kategori = k.id_kategori
            WHERE 1 = 1
        ";

        $keyword = trim($keyword);

        if ($keyword !== '') {
            $sql .= "
                AND (
                    p.nama_peralatan LIKE :keyword_nama
                    OR p.merek LIKE :keyword_merek
                    OR k.nama_kategori LIKE :keyword_kategori
                )
            ";
        }

        if ($idKategori !== null) {
            $sql .= "
                AND p.id_kategori = :id_kategori
            ";
        }

        if ($statusAktif !== null) {
            $sql .= "
                AND p.status_aktif = :status_aktif
            ";
        }

        $sql .= "
            ORDER BY p.nama_peralatan ASC
        ";

        $statement = $this->connection->prepare($sql);

        if ($keyword !== '') {
            $statement->bindValue(
                ':keyword_nama',
                '%' . $keyword . '%',
                PDO::PARAM_STR
            );

            $statement->bindValue(
                ':keyword_merek',
                '%' . $keyword . '%',
                PDO::PARAM_STR
            );

            $statement->bindValue(
                ':keyword_kategori',
                '%' . $keyword . '%',
                PDO::PARAM_STR
            );
        }

        if ($idKategori !== null) {
            $statement->bindValue(
                ':id_kategori',
                $idKategori,
                PDO::PARAM_INT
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
     * Mengambil detail peralatan untuk Admin.
     * Termasuk peralatan dan kategori nonaktif.
     */
    public function getDetailById(int $idPeralatan): ?array
    {
        $sql = "
            SELECT
                p.id_peralatan,
                p.id_kategori,
                p.nama_peralatan,
                p.merek,
                p.deskripsi,
                p.spesifikasi,
                p.harga_sewa_per_hari,
                p.denda_per_hari,
                p.lokasi_foto,
                p.status_aktif,
                p.dibuat_pada,
                p.diperbarui_pada,
                k.nama_kategori,
                k.status_aktif AS status_kategori,
                (
                    SELECT COUNT(*)
                    FROM unit_inventaris u
                    WHERE u.id_peralatan = p.id_peralatan
                ) AS jumlah_unit,
                (
                    SELECT COUNT(*)
                    FROM unit_inventaris u
                    WHERE u.id_peralatan = p.id_peralatan
                        AND u.status_operasional = 'Siap'
                ) AS jumlah_unit_siap,
                (
                    SELECT COUNT(*)
                    FROM unit_inventaris u
                    WHERE u.id_peralatan = p.id_peralatan
                        AND u.status_operasional = 'Perawatan'
                ) AS jumlah_unit_perawatan
            FROM peralatan p
            INNER JOIN kategori k
                ON p.id_kategori = k.id_kategori
            WHERE p.id_peralatan = :id_peralatan
            LIMIT 1
        ";

        $statement = $this->connection->prepare($sql);

        $statement->bindValue(
            ':id_peralatan',
            $idPeralatan,
            PDO::PARAM_INT
        );

        $statement->execute();

        $peralatan = $statement->fetch();

        return $peralatan === false ? null : $peralatan;
    }

    /**
     * Menghitung statistik peralatan.
     */
    public function getStatistik(): array
    {
        $sql = "
            SELECT
                COUNT(*) AS total_peralatan,
                COALESCE(
                    SUM(
                        CASE
                            WHEN p.status_aktif = 1 THEN 1
                            ELSE 0
                        END
                    ), 0
                ) AS peralatan_aktif,
                COALESCE(
                    SUM(
                        CASE
                            WHEN p.status_aktif = 0 THEN 1
                            ELSE 0
                        END
                    ), 0
                ) AS peralatan_nonaktif,
                COALESCE(
                    SUM(
                        CASE
                            WHEN p.status_aktif = 1
                                AND k.status_aktif = 1
                            THEN 1
                            ELSE 0
                        END
                    ), 0
                ) AS tampil_di_katalog
            FROM peralatan p
            INNER JOIN kategori k
                ON p.id_kategori = k.id_kategori
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute();

        $statistik = $statement->fetch();

        return [
            'total_peralatan' =>
                (int) $statistik['total_peralatan'],

            'peralatan_aktif' =>
                (int) $statistik['peralatan_aktif'],

            'peralatan_nonaktif' =>
                (int) $statistik['peralatan_nonaktif'],

            'tampil_di_katalog' =>
                (int) $statistik['tampil_di_katalog']
        ];
    }

    /**
     * Menambahkan data master peralatan baru.
     * Peralatan baru harus memiliki kategori aktif.
     */
    public function create(
        int $idKategori,
        string $namaPeralatan,
        ?string $merek,
        ?string $deskripsi,
        ?string $spesifikasi,
        string $hargaSewaPerHari,
        string $dendaPerHari,
        ?string $lokasiFoto = null
    ): bool {
        $sql = "
            INSERT INTO peralatan (
                id_kategori,
                nama_peralatan,
                merek,
                deskripsi,
                spesifikasi,
                harga_sewa_per_hari,
                denda_per_hari,
                lokasi_foto,
                status_aktif
            )
            SELECT
                k.id_kategori,
                :nama_peralatan,
                :merek,
                :deskripsi,
                :spesifikasi,
                :harga_sewa_per_hari,
                :denda_per_hari,
                :lokasi_foto,
                1
            FROM kategori k
            WHERE k.id_kategori = :id_kategori
                AND k.status_aktif = 1
        ";

        $statement = $this->connection->prepare($sql);

        $statement->execute([
            ':id_kategori' => $idKategori,
            ':nama_peralatan' => $namaPeralatan,
            ':merek' => $merek,
            ':deskripsi' => $deskripsi,
            ':spesifikasi' => $spesifikasi,
            ':harga_sewa_per_hari' => $hargaSewaPerHari,
            ':denda_per_hari' => $dendaPerHari,
            ':lokasi_foto' => $lokasiFoto
        ]);

        return $statement->rowCount() === 1;
    }

    /**
     * Memperbarui informasi peralatan.
     * Jumlah unit dan status tidak diubah di sini.
     */
    public function update(
        int $idPeralatan,
        int $idKategori,
        string $namaPeralatan,
        ?string $merek,
        ?string $deskripsi,
        ?string $spesifikasi,
        string $hargaSewaPerHari,
        string $dendaPerHari,
        ?string $lokasiFoto = null
    ): bool {
        $sql = "
            UPDATE peralatan p
            INNER JOIN kategori k
                ON k.id_kategori = :id_kategori
            SET
                p.id_kategori = k.id_kategori,
                p.nama_peralatan = :nama_peralatan,
                p.merek = :merek,
                p.deskripsi = :deskripsi,
                p.spesifikasi = :spesifikasi,
                p.harga_sewa_per_hari = :harga_sewa_per_hari,
                p.denda_per_hari = :denda_per_hari,
                p.lokasi_foto = :lokasi_foto
            WHERE p.id_peralatan = :id_peralatan
                AND (
                    k.status_aktif = 1
                    OR k.id_kategori = p.id_kategori
                )
        ";

        $statement = $this->connection->prepare($sql);

        $statement->execute([
            ':id_peralatan' => $idPeralatan,
            ':id_kategori' => $idKategori,
            ':nama_peralatan' => $namaPeralatan,
            ':merek' => $merek,
            ':deskripsi' => $deskripsi,
            ':spesifikasi' => $spesifikasi,
            ':harga_sewa_per_hari' => $hargaSewaPerHari,
            ':denda_per_hari' => $dendaPerHari,
            ':lokasi_foto' => $lokasiFoto
        ]);

        return $statement->rowCount() === 1;
    }

    /**
     * Mengaktifkan atau menonaktifkan peralatan.
     */
    public function updateStatus(
        int $idPeralatan,
        int $statusAktif
    ): bool {
        if (!in_array($statusAktif, [0, 1], true)) {
            return false;
        }

        $sql = "
            UPDATE peralatan
            SET status_aktif = :status_aktif
            WHERE id_peralatan = :id_peralatan
        ";

        $statement = $this->connection->prepare($sql);

        $statement->bindValue(
            ':id_peralatan',
            $idPeralatan,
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
     * Menghapus peralatan yang belum memiliki
     * unit inventaris maupun riwayat penyewaan.
     */
    public function delete(int $idPeralatan): bool
    {
        $sql = "
            DELETE FROM peralatan
            WHERE id_peralatan = :id_peralatan
                AND NOT EXISTS (
                    SELECT 1
                    FROM unit_inventaris u
                    WHERE u.id_peralatan =
                        peralatan.id_peralatan
                )
                AND NOT EXISTS (
                    SELECT 1
                    FROM detail_penyewaan d
                    WHERE d.id_peralatan =
                        peralatan.id_peralatan
                )
        ";

        $statement = $this->connection->prepare($sql);

        $statement->bindValue(
            ':id_peralatan',
            $idPeralatan,
            PDO::PARAM_INT
        );

        $statement->execute();

        return $statement->rowCount() === 1;
    }
}