<?php

declare(strict_types=1);

class Database
{
    private string $host = '127.0.0.1';
    private int $port = 3306;
    private string $database = 'db_penyewaan_hiking';
    private string $charset = 'utf8mb4';

    private ?PDO $connection = null;

    public function getConnection(): PDO
    {
        if ($this->connection === null) {
            $config = require __DIR__ . '/database.local.php';

            $dsn = "mysql:host={$this->host};"
                 . "port={$this->port};"
                 . "dbname={$this->database};"
                 . "charset={$this->charset}";

            try {
                $this->connection = new PDO(
                    $dsn,
                    $config['username'],
                    $config['password'],
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false
                    ]
                );

                $this->connection->exec(
                    "SET time_zone = '+07:00'"
                );

            } catch (PDOException $e) {
                $this->connection = null;

                error_log($e->getMessage());

                throw new RuntimeException(
                    'Koneksi database gagal.'
                );
            }
        }

        return $this->connection;
    }
}
