<?php

declare(strict_types=1);

require_once __DIR__
    . '/../Models/LaporanOperasional.php';

require_once __DIR__
    . '/../Models/Dashboard.php';

class LaporanOperasionalService
{
    private LaporanOperasional $laporanModel;

    private Dashboard $dashboardModel;

    /**
     * Inisialisasi Model laporan dan dashboard.
     */
    public function __construct(PDO $connection)
    {
        $this->laporanModel =
            new LaporanOperasional($connection);

        $this->dashboardModel =
            new Dashboard($connection);
    }

    /**
     * Memvalidasi format tanggal Y-m-d.
     */
    private function validasiTanggal(
        ?string $tanggal
    ): ?string {
        if (
            $tanggal === null
            || trim($tanggal) === ''
        ) {
            return null;
        }

        $tanggal = trim($tanggal);

        $dt = DateTime::createFromFormat(
            'Y-m-d',
            $tanggal
        );

        if (
            $dt === false

            || $dt->format('Y-m-d') !== $tanggal
        ) {
            return null;
        }

        return $tanggal;
    }

    /**
     * Mengambil data lengkap laporan operasional
     * berdasarkan filter yang telah divalidasi.
     */
    public function getLaporan(
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null,
        ?string $status = null,
        ?int $idKategori = null,
        ?string $jenisPembayaran = null,
        ?string $statusPembayaran = null
    ): array {
        $mulai = $this->validasiTanggal(
            $tanggalMulai
        );

        $selesai = $this->validasiTanggal(
            $tanggalSelesai
        );

        $peringatan = [];

        // Memeriksa format tanggal mulai.
        if (
            $tanggalMulai !== null

            && trim($tanggalMulai) !== ''

            && $mulai === null
        ) {
            $peringatan[] =
                'Format tanggal mulai tidak valid.';
        }

        // Memeriksa format tanggal selesai.
        if (
            $tanggalSelesai !== null

            && trim($tanggalSelesai) !== ''

            && $selesai === null
        ) {
            $peringatan[] =
                'Format tanggal selesai tidak valid.';
        }

        // Memvalidasi rentang tanggal.
        if (
            $mulai !== null

            && $selesai !== null

            && $mulai > $selesai
        ) {
            $peringatan[] =
                'Tanggal mulai melebihi tanggal selesai. '
                . 'Filter tanggal diabaikan.';

            $mulai = null;

            $selesai = null;
        }

        // Memvalidasi status penyewaan.
        $statusValid = [
            'Menunggu',
            'Dikonfirmasi',
            'Aktif',
            'Dikembalikan',
            'Selesai',
            'Ditolak',
            'Dibatalkan'
        ];

        if (
            $status !== null

            && $status !== ''

            && !in_array(
                $status,
                $statusValid,
                true
            )
        ) {
            $peringatan[] =
                'Status penyewaan tidak valid.';

            $status = null;
        }

        if ($status === '') {
            $status = null;
        }

        // Mengambil daftar kategori peralatan.
        $daftarKategori =
            $this->laporanModel
                ->getDaftarKategori();

        // Memvalidasi kategori yang dipilih.
        if ($idKategori !== null) {

            $kategoriValid = false;

            foreach ($daftarKategori as $kategori) {

                if (
                    (int) $kategori['id_kategori']
                    === $idKategori
                ) {
                    $kategoriValid = true;

                    break;
                }
            }

            if (!$kategoriValid) {
                $peringatan[] =
                    'Kategori peralatan tidak valid.';

                $idKategori = null;
            }
        }

        // Memvalidasi jenis pembayaran.
        $jenisPembayaranValid = [
            'Sewa',
            'Denda'
        ];

        if (
            $jenisPembayaran !== null

            && $jenisPembayaran !== ''

            && !in_array(
                $jenisPembayaran,
                $jenisPembayaranValid,
                true
            )
        ) {
            $peringatan[] =
                'Jenis pembayaran tidak valid.';

            $jenisPembayaran = null;
        }

        if ($jenisPembayaran === '') {
            $jenisPembayaran = null;
        }

        // Memvalidasi status pembayaran.
        $statusPembayaranValid = [
            'Menunggu Verifikasi',
            'Terverifikasi',
            'Ditolak'
        ];

        if (
            $statusPembayaran !== null

            && $statusPembayaran !== ''

            && !in_array(
                $statusPembayaran,
                $statusPembayaranValid,
                true
            )
        ) {
            $peringatan[] =
                'Status pembayaran tidak valid.';

            $statusPembayaran = null;
        }

        if ($statusPembayaran === '') {
            $statusPembayaran = null;
        }

        // Mengambil ringkasan inventaris saat ini.
        $inventaris =
            $this->laporanModel
                ->getRingkasanInventaris();

        // Mengambil jumlah unit sedang disewakan
        // menggunakan mekanisme Dashboard yang sudah ada.
        $statistikGudang =
            $this->dashboardModel
                ->getGudangStats();

        $inventaris['unit_disewakan'] =
            (int) (
                $statistikGudang['unit_disewakan']
                ?? 0
            );

        // Mengambil ringkasan penyewaan.
        $ringkasanPenyewaan =
            $this->laporanModel
                ->getRingkasanPenyewaan(
                    $mulai,
                    $selesai
                );

        // Mengambil ringkasan pendapatan terverifikasi.
        $ringkasanPendapatan =
            $this->laporanModel
                ->getRingkasanPendapatan(
                    $mulai,
                    $selesai
                );

        // Mengambil detail transaksi penyewaan.
        $daftarPenyewaan =
            $this->laporanModel
                ->getDaftarPenyewaan(
                    $mulai,
                    $selesai,
                    $status
                );

        // Mengambil detail inventaris per peralatan.
        $daftarInventaris =
            $this->laporanModel
                ->getDaftarInventaris(
                    $idKategori
                );

        // Mengambil detail pembayaran.
        $daftarPembayaran =
            $this->laporanModel
                ->getDaftarPembayaran(
                    $mulai,
                    $selesai,
                    $jenisPembayaran,
                    $statusPembayaran
                );

        // Mengirim seluruh data laporan ke Controller.
        return [
            'filter' => [
                'tanggal_mulai' =>
                    $mulai ?? '',

                'tanggal_selesai' =>
                    $selesai ?? '',

                'status' =>
                    $status ?? '',

                'id_kategori' =>
                    $idKategori ?? '',

                'jenis_pembayaran' =>
                    $jenisPembayaran ?? '',

                'status_pembayaran' =>
                    $statusPembayaran ?? ''
            ],

            'peringatan_filter' =>
                empty($peringatan)
                    ? null
                    : implode(' ', $peringatan),

            'ringkasan_penyewaan' =>
                $ringkasanPenyewaan,

            'ringkasan_pendapatan' =>
                $ringkasanPendapatan,

            'ringkasan_inventaris' =>
                $inventaris,

            'daftar_penyewaan' =>
                $daftarPenyewaan,

            'daftar_kategori' =>
                $daftarKategori,

            'daftar_inventaris' =>
                $daftarInventaris,

            'daftar_pembayaran' =>
                $daftarPembayaran
        ];
    }
}