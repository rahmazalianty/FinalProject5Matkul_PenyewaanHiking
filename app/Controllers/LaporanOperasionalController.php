<?php

declare(strict_types=1);

require_once __DIR__ . '/../Services/LaporanOperasionalService.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';

class LaporanOperasionalController
{
    private LaporanOperasionalService $laporanService;

    public function __construct(PDO $connection)
    {
        $this->laporanService = new LaporanOperasionalService($connection);
    }

    public function index(): void
    {
        // Hak akses awal dibatasi ke Admin sesuai sidebar existing.
        AuthMiddleware::requireRole(['Admin']);

        $pageTitle = 'Laporan Usaha & Operasional - Hiking Rental';
        $dashboardTitle = 'Laporan Usaha & Operasional';
        $user = Session::user();

        $tanggalMulai = isset($_GET['tanggal_mulai']) && is_string($_GET['tanggal_mulai'])
            ? $_GET['tanggal_mulai']
            : null;
        $tanggalSelesai = isset($_GET['tanggal_selesai']) && is_string($_GET['tanggal_selesai'])
            ? $_GET['tanggal_selesai']
            : null;
        $status = isset($_GET['status']) && is_string($_GET['status']) && $_GET['status'] !== ''
            ? $_GET['status']
            : null;

        $laporan = $this->laporanService->getLaporan(
            $tanggalMulai,
            $tanggalSelesai,
            $status
        );

        require __DIR__ . '/../Views/laporan_operasional/index.php';
    }
}