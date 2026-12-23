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
require_once __DIR__ . '/../app/Controllers/DashboardController.php';
require_once __DIR__ . '/../app/Controllers/UserManagementController.php';
require_once __DIR__ . '/../app/Controllers/KategoriController.php';
require_once __DIR__ . '/../app/Controllers/PeralatanController.php';
require_once __DIR__ . '/../app/Controllers/UnitInventarisController.php';
require_once __DIR__ . '/../app/Controllers/KatalogController.php';
require_once __DIR__ . '/../app/Controllers/PenyewaanController.php';
require_once __DIR__ . '/../app/Controllers/KonfirmasiPenyewaanController.php';
require_once __DIR__ . '/../app/Controllers/PembayaranController.php';
require_once __DIR__ . '/../app/Controllers/VerifikasiPembayaranController.php';
require_once __DIR__ . '/../app/Controllers/AlokasiUnitController.php';
require_once __DIR__ . '/../app/Controllers/PenyerahanController.php';
require_once __DIR__ . '/../app/Controllers/PengembalianController.php';
require_once __DIR__ . '/../app/Controllers/LaporanKerusakanKehilanganController.php';
require_once __DIR__ . '/../app/Controllers/DendaController.php';
require_once __DIR__ . '/../app/Controllers/LaporanOperasionalController.php';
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
    $dashboardController = new DashboardController(
        $connection
    );

    $userManagementController = new UserManagementController(
        $connection
    );

    $kategoriController = new KategoriController(
        $connection
    );

    $peralatanController = new PeralatanController(
        $connection
    );

    $unitInventarisController = new UnitInventarisController(
        $connection
    );

    $katalogController = new KatalogController(
        $connection
    );

    $penyewaanController = new PenyewaanController(
        $connection
    );

    $konfirmasiPenyewaanController =
        new KonfirmasiPenyewaanController(
            $connection
    );

    $pembayaranController = new PembayaranController(
        $connection
    );

    $verifikasiPembayaranController =
        new VerifikasiPembayaranController(
            $connection
    );

    $alokasiUnitController = new AlokasiUnitController(
        $connection
    );

    $penyerahanController = new PenyerahanController(
        $connection
    );

    $pengembalianController = new PengembalianController(
        $connection
    );

    $laporanKerusakanKehilanganController =
        new LaporanKerusakanKehilanganController(
            $connection
    );

    $dendaController = new DendaController(
        $connection
    );

    $laporanOperasionalController =
        new LaporanOperasionalController(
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

        // Halaman katalog publik
        case 'katalog':

            $katalogController->index();

            break;

        // Halaman detail dan pengecekan ketersediaan
        case 'katalog-detail':

            $katalogController->detail();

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
                        // Melanjutkan pengajuan setelah pelanggan login.
            if (isset($_SESSION['pengajuan_setelah_login'])) {

                $pilihan = $_SESSION['pengajuan_setelah_login'];

                unset(
                    $_SESSION['pengajuan_setelah_login']
                );

                if (
                    $role === 'Pelanggan'
                    && is_array($pilihan)
                ) {
                    $url = 'index.php?' . http_build_query(
                        ['page' => 'penyewaan-create']
                        + $pilihan
                    );

                    header('Location: ' . $url);

                    exit;
                }
            }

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

            AuthMiddleware::requireRole(['Admin']);

            $dashboardController->admin();

            break;

        // Dashboard Petugas Administrasi
        case 'administrasi-dashboard':

            AuthMiddleware::requireRole([
                'Petugas Administrasi'
            ]);

            $dashboardController->administrasi();

            break;

        // Dashboard Petugas Gudang
        case 'gudang-dashboard':

            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $dashboardController->gudang();

            break;

        // Dashboard Pelanggan
        case 'pelanggan-dashboard':

            AuthMiddleware::requireRole(['Pelanggan']);

            $dashboardController->pelanggan();

            break;

        // Routing pengelolaan pengguna.
        case 'pengguna':
            AuthMiddleware::requireRole(['Admin']);
            $userManagementController->index();
            break;

        case 'pengguna-create':
            AuthMiddleware::requireRole(['Admin']);
            $userManagementController->create();
            break;

        case 'pengguna-store':
            AuthMiddleware::requireRole(['Admin']);
            $userManagementController->store();
            break;

        case 'pengguna-detail':
            AuthMiddleware::requireRole(['Admin']);
            $userManagementController->detail();
            break;

        case 'pengguna-edit':
            AuthMiddleware::requireRole(['Admin']);
            $userManagementController->edit();
            break;

        case 'pengguna-update':
            AuthMiddleware::requireRole(['Admin']);
            $userManagementController->update();
            break;

        case 'pengguna-update-status':
            AuthMiddleware::requireRole(['Admin']);
            $userManagementController->updateStatus();
            break;

        /*
        |--------------------------------------------------------------------------
        | PENGELOLAAN KATEGORI
        |--------------------------------------------------------------------------
        */

        case 'kategori':
            AuthMiddleware::requireRole(['Admin']);
            $kategoriController->index();
            break;

        case 'kategori-create':
            AuthMiddleware::requireRole(['Admin']);
            $kategoriController->create();
            break;

        case 'kategori-store':
            AuthMiddleware::requireRole(['Admin']);
            $kategoriController->store();
            break;

        case 'kategori-detail':
            AuthMiddleware::requireRole(['Admin']);
            $kategoriController->detail();
            break;

        case 'kategori-edit':
            AuthMiddleware::requireRole(['Admin']);
            $kategoriController->edit();
            break;

        case 'kategori-update':
            AuthMiddleware::requireRole(['Admin']);
            $kategoriController->update();
            break;

        case 'kategori-update-status':
            AuthMiddleware::requireRole(['Admin']);
            $kategoriController->updateStatus();
            break;

        case 'kategori-delete':
            AuthMiddleware::requireRole(['Admin']);
            $kategoriController->delete();
            break;

        /*
        |--------------------------------------------------------------------------
        | PENGELOLAAN PERALATAN
        |--------------------------------------------------------------------------
        */
        case 'peralatan':
            AuthMiddleware::requireRole(['Admin']);
            $peralatanController->index();
            break;

        case 'peralatan-create':
            AuthMiddleware::requireRole(['Admin']);
            $peralatanController->create();
            break;

        case 'peralatan-store':
            AuthMiddleware::requireRole(['Admin']);
            $peralatanController->store();
            break;

        case 'peralatan-detail':
            AuthMiddleware::requireRole(['Admin']);
            $peralatanController->detail();
            break;

        case 'peralatan-edit':
            AuthMiddleware::requireRole(['Admin']);
            $peralatanController->edit();
            break;

        case 'peralatan-update':
            AuthMiddleware::requireRole(['Admin']);
            $peralatanController->update();
            break;

        case 'peralatan-update-status':
            AuthMiddleware::requireRole(['Admin']);
            $peralatanController->updateStatus();
            break;

        case 'peralatan-delete':
            AuthMiddleware::requireRole(['Admin']);
            $peralatanController->delete();
            break;

        /*
        |--------------------------------------------------------------------------
        | PENGELOLAAN UNIT INVENTARIS
        |--------------------------------------------------------------------------
        */
        case 'unit-inventaris':
            AuthMiddleware::requireRole(['Petugas Gudang']);
            $unitInventarisController->index();
            break;

        case 'unit-inventaris-create':
            AuthMiddleware::requireRole(['Petugas Gudang']);
            $unitInventarisController->create();
            break;

        case 'unit-inventaris-store':
            AuthMiddleware::requireRole(['Petugas Gudang']);
            $unitInventarisController->store();
            break;

        case 'unit-inventaris-detail':
            AuthMiddleware::requireRole(['Petugas Gudang']);
            $unitInventarisController->detail();
            break;

        case 'unit-inventaris-edit':
            AuthMiddleware::requireRole(['Petugas Gudang']);
            $unitInventarisController->edit();
            break;

        case 'unit-inventaris-update':
            AuthMiddleware::requireRole(['Petugas Gudang']);
            $unitInventarisController->update();
            break;

        case 'unit-inventaris-update-kondisi-status':
            AuthMiddleware::requireRole(['Petugas Gudang']);
            $unitInventarisController->updateKondisiStatus();
            break;

        case 'unit-inventaris-delete':
            AuthMiddleware::requireRole(['Petugas Gudang']);
            $unitInventarisController->delete();
            break;

                /*
        |--------------------------------------------------------------------------
        | PENYEWAAN PELANGGAN
        |--------------------------------------------------------------------------
        */

        case 'penyewaan':
            AuthMiddleware::requireRole(['Pelanggan']);
            $penyewaanController->index();
            break;

                case 'penyewaan-create':

            // Menyimpan pilihan pengunjung sebelum login.
            if (!Session::isLoggedIn()) {

                $pilihan = [];

                $parameter = [
                    'id',
                    'tanggal_mulai',
                    'tanggal_selesai',
                    'jumlah'
                ];

                foreach ($parameter as $key) {
                    $value = $_GET[$key] ?? '';

                    if (
                        is_string($value)
                        && strlen($value) <= 32
                    ) {
                        $pilihan[$key] = $value;
                    }
                }

                $_SESSION['pengajuan_setelah_login'] =
                    $pilihan;

                header(
                    'Location: index.php?page=login'
                );

                exit;
            }

            AuthMiddleware::requireRole(['Pelanggan']);

            $penyewaanController->create();

            break;

        case 'penyewaan-store':
            AuthMiddleware::requireRole(['Pelanggan']);
            $penyewaanController->store();
            break;

        case 'penyewaan-detail':
            AuthMiddleware::requireRole(['Pelanggan']);
            $penyewaanController->detail();
            break;
        /*
        |--------------------------------------------------------------------------
        | KONFIRMASI PENYEWAAN
        |--------------------------------------------------------------------------
        */
        case 'konfirmasi-penyewaan':
            AuthMiddleware::requireRole([
                'Petugas Administrasi'
            ]);
            $konfirmasiPenyewaanController->index();
            break;

        case 'konfirmasi-penyewaan-detail':
            AuthMiddleware::requireRole([
                'Petugas Administrasi'
            ]);
            $konfirmasiPenyewaanController->detail();
            break;

        case 'konfirmasi-penyewaan-konfirmasi':
            AuthMiddleware::requireRole([
                'Petugas Administrasi'
            ]);
            $konfirmasiPenyewaanController->konfirmasi();
            break;

        case 'konfirmasi-penyewaan-tolak':
            AuthMiddleware::requireRole([
                'Petugas Administrasi'
            ]);
            $konfirmasiPenyewaanController->tolak();
            break;

        case 'konfirmasi-penyewaan-selesaikan':
            AuthMiddleware::requireRole([
                'Petugas Administrasi'
            ]);
            $konfirmasiPenyewaanController->selesaikan();
            break;

        /*
        |--------------------------------------------------------------------------
        | PEMBAYARAN PENYEWAAN
        |--------------------------------------------------------------------------
        */

        case 'pembayaran':
            AuthMiddleware::requireRole(['Pelanggan']);
            $pembayaranController->index();
            break;

        case 'pembayaran-store':
            AuthMiddleware::requireRole(['Pelanggan']);
            $pembayaranController->store();
            break;

        case 'pembayaran-bukti':
            AuthMiddleware::requireRole(['Pelanggan']);
            $pembayaranController->bukti();
            break;

        /*
        |--------------------------------------------------------------------------
        | INFORMASI DAN PEMBAYARAN DENDA PELANGGAN
        |--------------------------------------------------------------------------
        */

        case 'denda-pelanggan':
            AuthMiddleware::requireRole([
                'Pelanggan'
            ]);
            $pembayaranController->daftarDenda();
            break;

        case 'denda-pelanggan-detail':
            AuthMiddleware::requireRole([
                'Pelanggan'
            ]);
            $pembayaranController->detailDenda();
            break;

        case 'denda-pelanggan-store':
            AuthMiddleware::requireRole([
                'Pelanggan'
            ]);
            $pembayaranController->storeDenda();
            break;

        /*
        |--------------------------------------------------------------------------
        | VERIFIKASI PEMBAYARAN
        |--------------------------------------------------------------------------
        */

        case 'verifikasi-pembayaran':
            AuthMiddleware::requireRole([
                'Petugas Administrasi'
            ]);

            $verifikasiPembayaranController->index();
            break;

        case 'verifikasi-pembayaran-detail':
            AuthMiddleware::requireRole([
                'Petugas Administrasi'
            ]);

            $verifikasiPembayaranController->detail();
            break;

        case 'verifikasi-pembayaran-proses':
            AuthMiddleware::requireRole([
                'Petugas Administrasi'
            ]);

            $verifikasiPembayaranController->verifikasi();
            break;

        case 'verifikasi-pembayaran-tolak':
            AuthMiddleware::requireRole([
                'Petugas Administrasi'
            ]);

            $verifikasiPembayaranController->tolak();
            break;

        case 'verifikasi-pembayaran-bukti':
            AuthMiddleware::requireRole([
                'Petugas Administrasi'
            ]);

            $verifikasiPembayaranController->bukti();
            break;

        /*
        |--------------------------------------------------------------------------
        | ALOKASI UNIT INVENTARIS
        |--------------------------------------------------------------------------
        */

        case 'alokasi-unit':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $alokasiUnitController->index();
            break;

        case 'alokasi-unit-detail':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $alokasiUnitController->detail();
            break;

        case 'alokasi-unit-store':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $alokasiUnitController->store();
            break;

        /*
        |--------------------------------------------------------------------------
        | PEMERIKSAAN DAN PENYERAHAN PERALATAN
        |--------------------------------------------------------------------------
        */

        case 'penyerahan':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $penyerahanController->index();
            break;

        case 'penyerahan-detail':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $penyerahanController->detail();
            break;

        case 'penyerahan-store':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $penyerahanController->store();
            break;

        case 'penyerahan-foto':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $penyerahanController->foto();
            break;

        /*
        |--------------------------------------------------------------------------
        | PENGEMBALIAN PERALATAN
        |--------------------------------------------------------------------------
        */
        case 'pengembalian':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $pengembalianController->index();
            break;

        case 'pengembalian-detail':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $pengembalianController->detail();
            break;

        case 'pengembalian-store':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $pengembalianController->store();
            break;

        case 'pengembalian-foto':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $pengembalianController->foto();
            break;

        /*
        |--------------------------------------------------------------------------
        | LAPORAN KERUSAKAN DAN KEHILANGAN
        |--------------------------------------------------------------------------
        */

        case 'laporan-kerusakan':
            AuthMiddleware::requireRole([
                'Admin',
                'Petugas Gudang'
            ]);

            $laporanKerusakanKehilanganController->index();
            break;

        case 'laporan-kerusakan-create':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $laporanKerusakanKehilanganController->create();
            break;

        case 'laporan-kerusakan-store':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $laporanKerusakanKehilanganController->store();
            break;

        case 'laporan-kerusakan-detail':
            AuthMiddleware::requireRole([
                'Admin',
                'Petugas Gudang'
            ]);

            $laporanKerusakanKehilanganController->detail();
            break;

        case 'laporan-kerusakan-edit':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $laporanKerusakanKehilanganController->edit();
            break;

        case 'laporan-kerusakan-update':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);

            $laporanKerusakanKehilanganController->update();
            break;

        case 'laporan-kerusakan-verifikasi':
            AuthMiddleware::requireRole([
                'Admin'
            ]);

            $laporanKerusakanKehilanganController->verifikasi();
            break;

        case 'laporan-kerusakan-foto':
            AuthMiddleware::requireRole([
                'Admin',
                'Petugas Gudang'
            ]);

            $laporanKerusakanKehilanganController->foto();
            break;

        case 'denda':
            AuthMiddleware::requireRole([
                'Admin',
                'Petugas Gudang'
            ]);
            $dendaController->index();
            break;

        case 'denda-create':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);
            $dendaController->create();
            break;

        case 'denda-store':
            AuthMiddleware::requireRole([
                'Petugas Gudang'
            ]);
            $dendaController->store();
            break;

        case 'denda-detail':
            AuthMiddleware::requireRole([
                'Admin',
                'Petugas Gudang'
            ]);
            $dendaController->detail();
            break;

        case 'denda-persetujuan':
            AuthMiddleware::requireRole([
                'Admin'
            ]);
            $dendaController->persetujuan();
            break;
        
        /*
        |--------------------------------------------------------------------------
        | LAPORAN USAHA DAN OPERASIONAL
        |--------------------------------------------------------------------------
        */

        case 'laporan-operasional':
            AuthMiddleware::requireRole(['Admin']);
            $laporanOperasionalController->index();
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
    echo 'Terjadi kesalahan pada sistem. Silakan coba kembali nanti.';
}