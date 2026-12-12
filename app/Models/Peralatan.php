<?php

declare(strict_types=1);

class Peralatan
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getAllAktif(): array
    {
        $sql = "SELECT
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
                ORDER BY p.nama_peralatan ASC";

        $statement = $this->connection->prepare($sql);

        $statement->execute();

        return $statement->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $sql = "SELECT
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
                    AND k.status_aktif = 1";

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
