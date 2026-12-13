<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Dashboard.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';

class DashboardController
{
    private Dashboard $dashboardModel;

    public function __construct(PDO $connection)
    {
        $this->dashboardModel = new Dashboard(
            $connection
        );
    }

    // ==========================================
    // DASHBOARD ADMIN
    // ==========================================

    public function admin(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $pageTitle = 'Dashboard Admin - Hiking Rental';

        $dashboardTitle = 'Dashboard Admin';

        $user = Session::user();

        // Mengambil statistik Admin
        $stats = $this->dashboardModel
            ->getAdminStats();

        // Mengambil transaksi terbaru
        $penyewaanTerbaru = $this->dashboardModel
            ->getPenyewaanTerbaru();

        require __DIR__ . '/../Views/dashboard/admin.php';
    }

    // ==========================================
    // DASHBOARD PETUGAS ADMINISTRASI
    // ==========================================

    public function administrasi(): void
    {
        AuthMiddleware::requireRole([
            'Petugas Administrasi'
        ]);

        $pageTitle =
            'Dashboard Petugas Administrasi - Hiking Rental';

        $dashboardTitle =
            'Dashboard Petugas Administrasi';

        $user = Session::user();

        // Mengambil statistik administrasi
        $stats = $this->dashboardModel
            ->getAdministrasiStats();

        // Mengambil transaksi terbaru
        $penyewaanTerbaru = $this->dashboardModel
            ->getPenyewaanTerbaru();

        require __DIR__
            . '/../Views/dashboard/administrasi.php';
    }

    // ==========================================
    // DASHBOARD PETUGAS GUDANG
    // ==========================================

    public function gudang(): void
    {
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        $pageTitle =
            'Dashboard Petugas Gudang - Hiking Rental';

        $dashboardTitle =
            'Dashboard Petugas Gudang';

        $user = Session::user();

        // Mengambil statistik inventaris
        $stats = $this->dashboardModel
            ->getGudangStats();

        require __DIR__ . '/../Views/dashboard/gudang.php';
    }

    // ==========================================
    // DASHBOARD PELANGGAN
    // ==========================================

    public function pelanggan(): void
    {
        AuthMiddleware::requireRole([
            'Pelanggan'
        ]);

        $pageTitle =
            'Dashboard Pelanggan - Hiking Rental';

        $dashboardTitle =
            'Dashboard Pelanggan';

        $user = Session::user();

        // Mengambil ID pelanggan dari session
        $idPelanggan = (int) $user['id_pengguna'];

        // Mengambil statistik milik pelanggan
        $stats = $this->dashboardModel
            ->getPelangganStats($idPelanggan);

        // Mengambil riwayat penyewaan pelanggan
        $penyewaanTerbaru = $this->dashboardModel
            ->getPenyewaanPelanggan($idPelanggan);

        require __DIR__
            . '/../Views/dashboard/pelanggan.php';
    }
}
