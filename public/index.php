<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Session.php';
require_once __DIR__ . '/../app/Models/Pengguna.php';

require_once __DIR__ . '/../app/Controllers/HomeController.php';
require_once __DIR__ . '/../app/Controllers/AuthController.php';

require_once __DIR__ . '/../app/Middleware/AuthMiddleware.php';

try {

    // Memulai session
    Session::start();

    // Membuat koneksi database
    $database = new Database();
    $connection = $database->getConnection();

    // Memeriksa kembali status akun pengguna
    Session::validateUser($connection);

    // Membuat objek Controller
    $homeController = new HomeController(
        $connection
    );

    $authController = new AuthController(
        $connection
    );

    // Mengambil halaman dari URL
    $page = $_GET['page'] ?? 'home';

    if (!is_string($page)) {

        http_response_code(400);

        exit('Permintaan tidak valid.');
    }

    switch ($page) {

        // Halaman publik
        case 'home':

            $homeController->index();

            break;

        // Halaman login
        case 'login':

            AuthMiddleware::requireGuest();

            $authController->showLogin();

            break;

        // Proses login
        case 'login-process':

            AuthMiddleware::requireGuest();

            $authController->login();

            break;

        // Halaman registrasi
        case 'register':

            AuthMiddleware::requireGuest();

            $authController->showRegister();

            break;

        // Proses registrasi
        case 'register-process':

            AuthMiddleware::requireGuest();

            $authController->register();

            break;

        // Pengalihan dashboard berdasarkan peran
        case 'dashboard':

            AuthMiddleware::requireLogin();

            $user = Session::user();

            $dashboardRoutes = [
                'Admin' => 'admin-dashboard',

                'Petugas Administrasi' =>
                    'administrasi-dashboard',

                'Petugas Gudang' =>
                    'gudang-dashboard',

                'Pelanggan' =>
                    'pelanggan-dashboard'
            ];

            $role = $user['nama_peran'] ?? '';

            if (!isset($dashboardRoutes[$role])) {

                http_response_code(403);

                exit('Hak akses tidak valid.');
            }

            header(
                'Location: index.php?page='
                . $dashboardRoutes[$role]
            );

            exit;

        // Dashboard Admin
        case 'admin-dashboard':

            AuthMiddleware::requireRole([
                'Admin'
            ]);

            tampilkanDashboardSementara();

            break;

        // Dashboard Petugas Administrasi
        case 'administrasi-dashboard':

            AuthMiddleware::requireRole([
                'Petugas Administrasi'
            ]);

            tampilkanDashboardSementara();

            break;

        // Dashboard Petugas Gudang
        case 'gudang-dashboard':

            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            tampilkanDashboardSementara();

            break;

        // Dashboard Pelanggan
        case 'pelanggan-dashboard':

            AuthMiddleware::requireRole([
                'Pelanggan'
            ]);

            tampilkanDashboardSementara();

            break;

        // Proses logout
        case 'logout':

            $authController->logout();

            break;

        // Halaman tidak ditemukan
        default:

            http_response_code(404);

            echo '<h1>404 - Halaman Tidak Ditemukan</h1>';

            echo '<a href="index.php">
                    Kembali ke Beranda
                  </a>';

            break;
    }

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo 'Terjadi kesalahan pada sistem. '
        . 'Silakan coba kembali nanti.';
}

// Fungsi dashboard sementara
function tampilkanDashboardSementara(): void
{
    $user = Session::user();

    $nama = htmlspecialchars(
        $user['nama_lengkap'],
        ENT_QUOTES,
        'UTF-8'
    );

    $peran = htmlspecialchars(
        $user['nama_peran'],
        ENT_QUOTES,
        'UTF-8'
    );

    $token = htmlspecialchars(
        Session::csrfToken(),
        ENT_QUOTES,
        'UTF-8'
    );

    echo "<h1>Selamat datang, {$nama}!</h1>";

    echo "<p>Hak akses: {$peran}</p>";

    echo '<a href="index.php">
            Kembali ke Beranda
          </a>';

    echo '<br><br>';

    echo '<form method="POST"
                action="index.php?page=logout">';

    echo '<input type="hidden"
                 name="csrf_token"
                 value="' . $token . '">';

    echo '<button type="submit">
            Keluar
          </button>';

    echo '</form>';
}
