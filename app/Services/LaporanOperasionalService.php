<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/LaporanOperasional.php';
require_once __DIR__ . '/../Models/Dashboard.php';

class LaporanOperasionalService
{
    private LaporanOperasional $laporanModel;
    private Dashboard $dashboardModel;

    public function __construct(PDO $connection)
    {
        $this->laporanModel = new LaporanOperasional($connection);
        $this->dashboardModel = new Dashboard($connection);
    }

    /**
     * Memvalidasi format tanggal Y-m-d.
     */
    private function validasiTanggal(?string $tanggal): ?string
    {
        if ($tanggal === null || trim($tanggal) === '') {
            return null;
        }

        $tanggal = trim($tanggal);
        $dt = DateTime::createFromFormat('Y-m-d', $tanggal);

        if ($dt === false || $dt->format('Y-m-d') !== $tanggal) {
            return null;
        }

        return $tanggal;
    }

    /**
     * Mengambil data lengkap laporan operasional.
     */
    public function getLaporan(
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null,
        ?string $status = null
    ): array {
        $mulai = $this->validasiTanggal($tanggalMulai);
        $selesai = $this->validasiTanggal($tanggalSelesai);
        $peringatanFilter = null;

        if ($mulai !== null && $selesai !== null && $mulai > $selesai) {
            $peringatanFilter = 'Tanggal mulai melebihi tanggal selesai, filter tanggal diabaikan.';
            $mulai = null;
            $selesai = null;
        }

        $statusValid = [
            'Menunggu',
            'Dikonfirmasi',
            'Aktif',
            'Dikembalikan',
            'Selesai',
            'Ditolak',
            'Dibatalkan'
        ];

        if ($status !== null && !in_array($status, $statusValid, true)) {
            $status = null;
        }

        $inventaris = $this->laporanModel->getRingkasanInventaris();
        $statistikGudang = $this->dashboardModel->getGudangStats();
        $inventaris['unit_disewakan'] = $statistikGudang['unit_disewakan'];

        return [
            'filter' => [
                'tanggal_mulai' => $mulai ?? '',
                'tanggal_selesai' => $selesai ?? '',
                'status' => $status ?? ''
            ],
            'peringatan_filter' => $peringatanFilter,
            'ringkasan_penyewaan' => $this->laporanModel->getRingkasanPenyewaan($mulai, $selesai),
            'ringkasan_pendapatan' => $this->laporanModel->getRingkasanPendapatan($mulai, $selesai),
            'ringkasan_inventaris' => $inventaris,
            'daftar_penyewaan' => $this->laporanModel->getDaftarPenyewaan($mulai, $selesai, $status)
        ];
    }
}