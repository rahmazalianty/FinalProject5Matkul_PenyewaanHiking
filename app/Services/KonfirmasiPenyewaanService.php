<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Penyewaan.php';
require_once __DIR__ . '/../Models/Pengguna.php';
require_once __DIR__ . '/../Models/Ketersediaan.php';
require_once __DIR__ . '/KetersediaanService.php';
require_once __DIR__ . '/../Models/Pembayaran.php';
require_once __DIR__ . '/../Models/Denda.php';
require_once __DIR__ . '/../Models/LaporanKerusakanKehilangan.php';

class KonfirmasiPenyewaanService
{
    private PDO $connection;

    private Penyewaan $penyewaanModel;

    private Pengguna $penggunaModel;

    private Ketersediaan $ketersediaanModel;

    private KetersediaanService $ketersediaanService;

    private Pembayaran $pembayaranModel;

    private Denda $dendaModel;

    private LaporanKerusakanKehilangan $laporanModel;

    /**
     * Inisialisasi Model dan Service
     * untuk proses konfirmasi penyewaan.
     */
    public function __construct(PDO $connection)
    {
        $this->connection = $connection;

        $this->penyewaanModel = new Penyewaan(
            $connection
        );

        $this->penggunaModel = new Pengguna(
            $connection
        );

        $this->ketersediaanModel = new Ketersediaan(
            $connection
        );

        $this->ketersediaanService = new KetersediaanService(
            $connection
        );

        $this->pembayaranModel = new Pembayaran(
            $connection
        );

        $this->dendaModel = new Denda(
            $connection
        );

        $this->laporanModel = new LaporanKerusakanKehilangan(
            $connection
        );
    }
        /**
     * Mengambil daftar pengajuan penyewaan
     * berdasarkan pencarian dan filter status.
     */
    public function getDaftarPengajuan(
        string $keyword = '',
        ?string $status = null
    ): array {
        $keyword = mb_substr(
            trim($keyword),
            0,
            150
        );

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
            && !in_array($status, $statusValid, true)
        ) {
            $status = null;
        }

        return $this->penyewaanModel
            ->getDaftarPengajuan(
                $keyword,
                $status
            );
    }
        /**
     * Mengambil statistik pengajuan penyewaan.
     */
    public function getStatistik(): array
    {
        return $this->penyewaanModel
            ->getStatistikPengajuan();
    }

    /**
     * Mengambil detail pengajuan untuk
     * diperiksa oleh Petugas Administrasi.
     */
    public function getDetailPengajuan(
        int $idPenyewaan
    ): ?array {
        if ($idPenyewaan <= 0) {
            return null;
        }

        // Mengambil informasi utama penyewaan.
        $penyewaan = $this->penyewaanModel
            ->getDetailById($idPenyewaan);

        if ($penyewaan === null) {
            return null;
        }

        // Mengambil daftar peralatan.
        $detailPeralatan = $this->penyewaanModel
            ->getDetailPeralatan($idPenyewaan);

        // Mengambil riwayat perubahan status.
        $riwayatStatus = $this->penyewaanModel
            ->getRiwayatStatus($idPenyewaan);

        $kelayakanPenyelesaian =
            $penyewaan['status_penyewaan'] === 'Dikembalikan'
                ? $this->evaluasiSyaratPenyelesaian(
                    $idPenyewaan,
                    $penyewaan['status_penyewaan'],
                    false
                )
                : [
                    'boleh_selesai' => false,
                    'kendala' => []
                ];

        return [
            'penyewaan' => $penyewaan,
            'detail_peralatan' => $detailPeralatan,
            'riwayat_status' => $riwayatStatus,
            'kelayakan_penyelesaian' => $kelayakanPenyelesaian
        ];
    }
        /**
     * Memastikan petugas memiliki hak akses
     * untuk memproses pengajuan penyewaan.
     */
    private function validasiPetugas(
        int $idPetugas
    ): bool {
        if ($idPetugas <= 0) {
            return false;
        }

        $petugas = $this->penggunaModel
            ->getDetailById($idPetugas);

        if ($petugas === null) {
            return false;
        }

        return $petugas['nama_peran']
                === 'Petugas Administrasi'
            && (int) $petugas['status_aktif'] === 1;
    }
        /**
     * Mengonfirmasi pengajuan penyewaan
     * setelah memeriksa ulang ketersediaan.
     */
    public function konfirmasiPengajuan(
        int $idPenyewaan,
        int $idPetugas
    ): array {
        return $this->prosesKeputusan(
            $idPetugas,
            function () use (
                $idPenyewaan,
                $idPetugas
            ): array {

                // Mengunci data penyewaan.
                $penyewaan = $this->penyewaanModel
                    ->lockPenyewaan($idPenyewaan);

                if ($penyewaan === null) {
                    throw new DomainException(
                        'Pengajuan penyewaan tidak ditemukan.'
                    );
                }

                // Memeriksa status pengajuan.
                if (
                    $penyewaan['status_penyewaan']
                    !== 'Menunggu'
                ) {
                    throw new DomainException(
                        'Pengajuan sudah diproses sebelumnya.'
                    );
                }

                // Mengunci detail penyewaan.
                $detailPeralatan = $this->penyewaanModel
                    ->lockDetailPenyewaan(
                        $idPenyewaan
                    );

                if (empty($detailPeralatan)) {
                    throw new DomainException(
                        'Detail peralatan tidak ditemukan.'
                    );
                }

                // Mengunci seluruh peralatan sesuai urutan ID.
                foreach ($detailPeralatan as $item) {
                    $this->ketersediaanModel
                        ->lockPeralatan(
                            (int) $item['id_peralatan']
                        );
                }

                // Memeriksa ulang ketersediaan dengan DAA.
                foreach ($detailPeralatan as $item) {
                    $hasil = $this->ketersediaanService
                        ->cekKetersediaan(
                            (int) $item['id_peralatan'],
                            $penyewaan['tanggal_mulai'],
                            $penyewaan['tanggal_selesai'],
                            (int) $item['jumlah'],
                            $idPenyewaan
                        );

                    if (
                        empty($hasil['success'])
                        || empty($hasil['tersedia'])
                    ) {
                        throw new DomainException(
                            $hasil['message']
                                ?? 'Peralatan tidak tersedia.'
                        );
                    }
                }

                // Memperbarui status penyewaan.
                $berhasil = $this->penyewaanModel
                    ->konfirmasiPengajuan(
                        $idPenyewaan,
                        $idPetugas
                    );

                if (!$berhasil) {
                    throw new RuntimeException(
                        'Gagal memperbarui status penyewaan.'
                    );
                }

                // Mencatat riwayat konfirmasi.
                $berhasil = $this->penyewaanModel
                    ->createRiwayatStatus(
                        $idPenyewaan,
                        $idPetugas,
                        'Menunggu',
                        'Dikonfirmasi',
                        'Pengajuan dikonfirmasi oleh Petugas Administrasi.'
                    );

                if (!$berhasil) {
                    throw new RuntimeException(
                        'Gagal menyimpan riwayat konfirmasi.'
                    );
                }

                return [
                    'success' => true,
                    'message' => 'Pengajuan penyewaan berhasil dikonfirmasi.',
                    'errors' => []
                ];
            }
        );
    }
        /**
     * Menolak pengajuan penyewaan
     * dengan alasan penolakan.
     */
    public function tolakPengajuan(
        int $idPenyewaan,
        int $idPetugas,
        string $alasan
    ): array {
        $alasan = trim($alasan);

        // Memvalidasi alasan penolakan.
        if ($alasan === '') {
            return [
                'success' => false,
                'message' => 'Alasan penolakan wajib diisi.',
                'errors' => [
                    'alasan' =>
                        'Masukkan alasan penolakan pengajuan.'
                ]
            ];
        }

        if (strlen($alasan) > 65535) {
            return [
                'success' => false,
                'message' => 'Alasan penolakan terlalu panjang.',
                'errors' => [
                    'alasan' =>
                        'Alasan melebihi kapasitas penyimpanan.'
                ]
            ];
        }

        return $this->prosesKeputusan(
            $idPetugas,
            function () use (
                $idPenyewaan,
                $idPetugas,
                $alasan
            ): array {

                // Mengunci data penyewaan.
                $penyewaan = $this->penyewaanModel
                    ->lockPenyewaan($idPenyewaan);

                if ($penyewaan === null) {
                    throw new DomainException(
                        'Pengajuan penyewaan tidak ditemukan.'
                    );
                }

                // Memeriksa status pengajuan.
                if (
                    $penyewaan['status_penyewaan']
                    !== 'Menunggu'
                ) {
                    throw new DomainException(
                        'Pengajuan sudah diproses sebelumnya.'
                    );
                }

                // Memperbarui status menjadi Ditolak.
                $berhasil = $this->penyewaanModel
                    ->tolakPengajuan($idPenyewaan);

                if (!$berhasil) {
                    throw new RuntimeException(
                        'Gagal menolak pengajuan penyewaan.'
                    );
                }

                // Mencatat alasan dan riwayat penolakan.
                $berhasil = $this->penyewaanModel
                    ->createRiwayatStatus(
                        $idPenyewaan,
                        $idPetugas,
                        'Menunggu',
                        'Ditolak',
                        $alasan
                    );

                if (!$berhasil) {
                    throw new RuntimeException(
                        'Gagal menyimpan riwayat penolakan.'
                    );
                }

                return [
                    'success' => true,
                    'message' => 'Pengajuan penyewaan berhasil ditolak.',
                    'errors' => []
                ];
            }
        );
    }
        /**
     * Mengelola transaksi database untuk
     * proses konfirmasi dan penolakan.
     */
    private function prosesKeputusan(
        int $idPetugas,
        callable $proses
    ): array {
        $transaksiSendiri = false;
        $savepointAktif = false;

        try {
            // Memvalidasi hak akses petugas.
            if (!$this->validasiPetugas($idPetugas)) {
                return [
                    'success' => false,
                    'message' => 'Petugas tidak memiliki hak akses.',
                    'errors' => []
                ];
            }

            // Memulai transaksi database.
            if ($this->connection->inTransaction()) {
                $this->connection->exec(
                    'SAVEPOINT keputusan_penyewaan'
                );

                $savepointAktif = true;
            } else {
                $this->connection->beginTransaction();

                $transaksiSendiri = true;
            }

            // Menjalankan proses keputusan.
            $hasil = $proses();

            // Menyelesaikan transaksi.
            if ($savepointAktif) {
                $this->connection->exec(
                    'RELEASE SAVEPOINT keputusan_penyewaan'
                );
            } elseif ($transaksiSendiri) {
                $this->connection->commit();
            }

            return $hasil;

        } catch (Throwable $e) {
            // Membatalkan perubahan jika terjadi kesalahan.
            if ($this->connection->inTransaction()) {
                if ($savepointAktif) {
                    $this->connection->exec(
                        'ROLLBACK TO SAVEPOINT keputusan_penyewaan'
                    );

                    $this->connection->exec(
                        'RELEASE SAVEPOINT keputusan_penyewaan'
                    );
                } elseif ($transaksiSendiri) {
                    $this->connection->rollBack();
                }
            }

            if ($e instanceof DomainException) {
                return [
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => []
                ];
            }

            error_log(
                'Gagal memproses keputusan penyewaan: '
                . $e->getMessage()
            );

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses pengajuan.',
                'errors' => []
            ];
        }
    }
    /**
     * Mengubah nominal desimal ke satuan sen integer.
     */
    private function nominalKeSen(
        string $nominal
    ): ?int {
        $nominal = trim($nominal);

        if (!preg_match(
            '/\A[0-9]{1,16}(?:\.[0-9]{1,2})?\z/',
            $nominal
        )) {
            return null;
        }

        $bagian = explode('.', $nominal, 2);
        $rupiah = (int) $bagian[0];
        $desimal = (int) str_pad(
            $bagian[1] ?? '',
            2,
            '0',
            STR_PAD_RIGHT
        );

        return ($rupiah * 100) + $desimal;
    }

    /**
     * Memeriksa seluruh syarat penyelesaian transaksi.
     */
    private function evaluasiSyaratPenyelesaian(
        int $idPenyewaan,
        string $statusPenyewaan,
        bool $kunciPembayaran
    ): array {
        $kendala = [];

        if ($statusPenyewaan !== 'Dikembalikan') {
            $kendala[] =
                'Status penyewaan harus Dikembalikan.';
        }

        if ($this->penyewaanModel
            ->hasAlokasiBelumSelesai($idPenyewaan)
        ) {
            $kendala[] =
                'Masih ada unit yang belum Dikembalikan, Hilang, atau Dibatalkan.';
        }

        if ($this->penyewaanModel
            ->hasUnitDikembalikanBelumDiperiksa($idPenyewaan)
        ) {
            $kendala[] =
                'Masih ada unit dikembalikan yang belum memiliki pemeriksaan Setelah Pengembalian.';
        }

        if ($this->laporanModel
            ->hasLaporanBelumSelesaiByPenyewaan($idPenyewaan)
        ) {
            $kendala[] =
                'Masih ada laporan kerusakan atau kehilangan yang membutuhkan keputusan.';
        }

        if ($this->dendaModel
            ->hasDendaDiusulkanByPenyewaan($idPenyewaan)
        ) {
            $kendala[] =
                'Masih ada denda berstatus Diusulkan.';
        }

        $pembayaranSewaMenunggu = $this->pembayaranModel
            ->getPembayaranMenunggu(
                $idPenyewaan,
                'Sewa',
                $kunciPembayaran
            );

        $pembayaranDendaMenunggu = $this->pembayaranModel
            ->getPembayaranMenunggu(
                $idPenyewaan,
                'Denda',
                $kunciPembayaran
            );

        if (
            $pembayaranSewaMenunggu !== null
            || $pembayaranDendaMenunggu !== null
        ) {
            $kendala[] =
                'Masih ada pembayaran yang berstatus Menunggu Verifikasi.';
        }

        $tagihanSewaSen = $this->nominalKeSen(
            $this->pembayaranModel
                ->getTotalTagihanSewa($idPenyewaan)
        );
        $dibayarSewaSen = $this->nominalKeSen(
            $this->pembayaranModel
                ->getTotalPembayaranTerverifikasi(
                    $idPenyewaan,
                    'Sewa'
                )
        );

        if (
            $tagihanSewaSen === null
            || $dibayarSewaSen === null
            || $tagihanSewaSen <= 0
            || $dibayarSewaSen < $tagihanSewaSen
        ) {
            $kendala[] =
                'Pembayaran sewa belum terverifikasi dan lunas.';
        }

        $tagihanDendaSen = $this->nominalKeSen(
            $this->dendaModel
                ->getTotalTagihanDenda($idPenyewaan)
        );
        $dibayarDendaSen = $this->nominalKeSen(
            $this->pembayaranModel
                ->getTotalPembayaranTerverifikasi(
                    $idPenyewaan,
                    'Denda'
                )
        );

        if (
            $tagihanDendaSen === null
            || $dibayarDendaSen === null
            || ($tagihanDendaSen > 0
                && $dibayarDendaSen < $tagihanDendaSen)
        ) {
            $kendala[] =
                'Seluruh denda yang Disetujui belum lunas.';
        }

        return [
            'boleh_selesai' => empty($kendala),
            'kendala' => $kendala
        ];
    }

    /**
     * Menyelesaikan transaksi penyewaan secara atomik
     * oleh Petugas Administrasi.
     */
    public function selesaikanPenyewaan(
        int $idPenyewaan,
        int $idPetugas
    ): array {
        return $this->prosesKeputusan(
            $idPetugas,
            function () use (
                $idPenyewaan,
                $idPetugas
            ): array {
                // Mengunci data penyewaan.
                $penyewaan = $this->penyewaanModel
                    ->lockPenyewaan($idPenyewaan);

                if ($penyewaan === null) {
                    throw new DomainException(
                        'Transaksi penyewaan tidak ditemukan.'
                    );
                }

                // Memvalidasi ulang seluruh syarat di server.
                $evaluasi = $this->evaluasiSyaratPenyelesaian(
                    $idPenyewaan,
                    $penyewaan['status_penyewaan'],
                    true
                );

                if (!$evaluasi['boleh_selesai']) {
                    throw new DomainException(
                        'Transaksi belum dapat diselesaikan: '
                        . implode(' ', $evaluasi['kendala'])
                    );
                }

                // Memperbarui status menjadi Selesai.
                $berhasil = $this->penyewaanModel
                    ->selesaikanPenyewaan($idPenyewaan);

                if (!$berhasil) {
                    throw new RuntimeException(
                        'Gagal memperbarui status penyewaan menjadi Selesai.'
                    );
                }

                // Mencatat riwayat perubahan status.
                $berhasil = $this->penyewaanModel
                    ->createRiwayatStatus(
                        $idPenyewaan,
                        $idPetugas,
                        'Dikembalikan',
                        'Selesai',
                        'Transaksi penyewaan diselesaikan oleh Petugas Administrasi.'
                    );

                if (!$berhasil) {
                    throw new RuntimeException(
                        'Gagal menyimpan riwayat penyelesaian penyewaan.'
                    );
                }

                return [
                    'success' => true,
                    'message' => 'Transaksi penyewaan berhasil diselesaikan.',
                    'errors' => []
                ];
            }
        );
    }
}