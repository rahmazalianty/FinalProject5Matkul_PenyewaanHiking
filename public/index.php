<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../app/Controllers/HomeController.php';

try {
    $database = new Database();

    $connection = $database->getConnection();

    $controller = new HomeController(
        $connection
    );

    $controller->index();

} catch (Throwable $e) {
    error_log($e->getMessage());

    http_response_code(500);

    echo 'Terjadi kesalahan pada sistem. '
        . 'Silakan coba kembali nanti.';
}
