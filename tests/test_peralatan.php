<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Pengujian hanya melalui terminal.');
}

require_once __DIR__ . '/../config/Database.php';

try {
    $database = new Database();
    $connection = $database->getConnection();

    $sql = "SELECT
                p.id_peralatan,
                p.nama_peralatan,
                k.nama_kategori,
                p.harga_sewa_per_hari
            FROM peralatan p
            INNER JOIN kategori k
                ON p.id_kategori = k.id_kategori
            WHERE p.status_aktif = :status
            ORDER BY p.id_peralatan ASC";

    $statement = $connection->prepare($sql);

    $statement->execute([
        'status' => 1
    ]);

    $peralatan = $statement->fetchAll();

    echo "Pengambilan data berhasil!" . PHP_EOL;
    echo "Jumlah peralatan: "
        . count($peralatan) . PHP_EOL;

    echo PHP_EOL . "DAFTAR PERALATAN" . PHP_EOL;
    echo str_repeat("=", 50) . PHP_EOL;

    foreach ($peralatan as $item) {
        echo "ID: " . $item['id_peralatan'] . PHP_EOL;
        echo "Nama: " . $item['nama_peralatan'] . PHP_EOL;
        echo "Kategori: " . $item['nama_kategori'] . PHP_EOL;
        echo "Harga sewa: Rp "
            . number_format(
                (float) $item['harga_sewa_per_hari'],
                0,
                ',',
                '.'
            ) . " / hari" . PHP_EOL;

        echo str_repeat("-", 50) . PHP_EOL;
    }

} catch (Throwable $e) {
    echo "Pengujian gagal: "
        . $e->getMessage() . PHP_EOL;

    exit(1);
}
