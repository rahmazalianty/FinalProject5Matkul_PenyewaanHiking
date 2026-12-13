<?php

declare(strict_types=1);

// Pengujian hanya melalui terminal.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Pengujian hanya melalui terminal.');
}

require_once __DIR__ . '/../config/Database.php';

require_once __DIR__
    . '/../app/Controllers/UserManagementController.php';

$totalLulus = 0;
$totalGagal = 0;

function cek(string $nama, bool $hasil): void
{
    global $totalLulus, $totalGagal;

    if ($hasil) {
        echo '[PASS] ' . $nama . PHP_EOL;
        $totalLulus++;
    } else {
        echo '[FAIL] ' . $nama . PHP_EOL;
        $totalGagal++;
    }
}

echo "====================================" . PHP_EOL;
echo "PENGUJIAN USER MANAGEMENT CONTROLLER" . PHP_EOL;
echo "====================================" . PHP_EOL;

try {
    // Membuat koneksi database.
    $database = new Database();
    $connection = $database->getConnection();

    cek(
        'Koneksi database berhasil',
        $connection instanceof PDO
    );

    // Menginisialisasi Controller.
    $controller = new UserManagementController(
        $connection
    );

    cek(
        'Controller berhasil diinisialisasi',
        $controller instanceof UserManagementController
    );

    // Memeriksa struktur class menggunakan Reflection.
    $reflection = new ReflectionClass($controller);

    $publicMethods = [
        '__construct',
        'index',
        'create',
        'store',
        'detail',
        'edit',
        'update',
        'updateStatus'
    ];

    foreach ($publicMethods as $method) {
        cek(
            'Public method: ' . $method . '()',
            $reflection->hasMethod($method)
            && $reflection->getMethod($method)
                ->isPublic()
        );
    }

    $privateMethods = [
        'getInput',
        'validateRequest',
        'redirect'
    ];

    foreach ($privateMethods as $method) {
        cek(
            'Private method: ' . $method . '()',
            $reflection->hasMethod($method)
            && $reflection->getMethod($method)
                ->isPrivate()
        );
    }

    // Memeriksa property Service.
    cek(
        'Property userService tersedia dan private',
        $reflection->hasProperty('userService')
        && $reflection->getProperty('userService')
            ->isPrivate()
    );

    if ($reflection->hasProperty('userService')) {
        $property = $reflection->getProperty(
            'userService'
        );

        cek(
            'UserManagementService terinisialisasi',
            $property->isInitialized($controller)
            && $property->getValue($controller)
                instanceof UserManagementService
        );
    } else {
        cek(
            'UserManagementService terinisialisasi',
            false
        );
    }

} catch (Throwable $e) {
    $totalGagal++;

    echo '[ERROR] '
        . $e->getMessage()
        . PHP_EOL;
}

echo PHP_EOL;
echo "====================================" . PHP_EOL;
echo "HASIL PENGUJIAN CONTROLLER" . PHP_EOL;
echo "Lulus : " . $totalLulus . PHP_EOL;
echo "Gagal : " . $totalGagal . PHP_EOL;
echo "====================================" . PHP_EOL;

exit(
    $totalGagal === 0 && $totalLulus === 15
        ? 0
        : 1
);