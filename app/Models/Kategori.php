<?php

declare(strict_types=1);

class Kategori
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getAllAktif(): array
    {
        $sql = "SELECT
                    id_kategori,
                    nama_kategori,
                    deskripsi
                FROM kategori
                WHERE status_aktif = :status
                ORDER BY nama_kategori ASC";

        $statement = $this->connection->prepare($sql);

        $statement->bindValue(
            ':status',
            1,
            PDO::PARAM_INT
        );

        $statement->execute();

        return $statement->fetchAll();
    }
}
