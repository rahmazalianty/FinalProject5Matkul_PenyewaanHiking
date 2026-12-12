<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Pengujian hanya dapat dijalankan melalui terminal.');
}

require_once __DIR__ . '/../config/Database.php';

try {
    $database = new Database();
    $connection = $database->getConnection();

    echo "Koneksi database berhasil!" . PHP_EOL;

    $statement = $connection->query(
        "SELECT DATABASE()"
    );

    echo "Nama database: "
        . $statement->fetchColumn() . PHP_EOL;

    $statement = $connection->query(
        "SHOW TABLES"
    );

    $tables = $statement->fetchAll(PDO::FETCH_COLUMN);

    echo "Jumlah tabel: "
        . count($tables) . PHP_EOL;

    echo PHP_EOL . "Daftar tabel:" . PHP_EOL;

    foreach ($tables as $index => $table) {
        echo ($index + 1) . ". "
            . $table . PHP_EOL;
    }

} catch (Throwable $e) {
    echo "Pengujian gagal: "
        . $e->getMessage() . PHP_EOL;

    exit(1);
}
