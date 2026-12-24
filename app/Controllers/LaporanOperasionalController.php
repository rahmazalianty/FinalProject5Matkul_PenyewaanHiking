<?php

declare(strict_types=1);

require_once __DIR__
    . '/../Services/LaporanOperasionalService.php';

require_once __DIR__
    . '/../Middleware/AuthMiddleware.php';

class LaporanOperasionalController
{
    private LaporanOperasionalService $laporanService;

    /**
     * Inisialisasi Service laporan operasional.
     */
    public function __construct(PDO $connection)
    {
        $this->laporanService =
            new LaporanOperasionalService(
                $connection
            );
    }

    /**
     * Mengambil parameter filter berbentuk string.
     */
    private function getFilterString(
        string $nama
    ): ?string {
        $nilai = $_GET[$nama] ?? null;

        if (!is_string($nilai)) {
            return null;
        }

        $nilai = trim($nilai);

        return $nilai === ''
            ? null
            : $nilai;
    }

    /**
     * Menampilkan laporan usaha dan operasional.
     */
    public function index(): void
    {
        // Membatasi akses laporan hanya untuk Admin.
        AuthMiddleware::requireRole(['Admin']);

        $pageTitle =
            'Laporan Usaha & Operasional - Hiking Rental';

        $dashboardTitle =
            'Laporan Usaha & Operasional';

        $user = Session::user();

        // Mengambil filter periode laporan.
        $tanggalMulai =
            $this->getFilterString(
                'tanggal_mulai'
            );

        $tanggalSelesai =
            $this->getFilterString(
                'tanggal_selesai'
            );

        // Mengambil filter status penyewaan.
        $status =
            $this->getFilterString(
                'status'
            );

        // Mengambil filter kategori peralatan.
        $kategori =
            $this->getFilterString(
                'id_kategori'
            );

        $idKategori = null;

        if ($kategori !== null) {

            $kategoriValid = filter_var(
                $kategori,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            );

            $idKategori =
                $kategoriValid !== false
                    ? $kategoriValid
                    : 0;
        }

        // Mengambil filter jenis pembayaran.
        $jenisPembayaran =
            $this->getFilterString(
                'jenis_pembayaran'
            );

        // Mengambil filter status pembayaran.
        $statusPembayaran =
            $this->getFilterString(
                'status_pembayaran'
            );

        // Mengambil data laporan melalui Service.
        $laporan =
            $this->laporanService
                ->getLaporan(
                    $tanggalMulai,
                    $tanggalSelesai,
                    $status,
                    $idKategori,
                    $jenisPembayaran,
                    $statusPembayaran
                );

        // Menampilkan halaman laporan operasional.
        require __DIR__
            . '/../Views/laporan_operasional/index.php';
    }
}