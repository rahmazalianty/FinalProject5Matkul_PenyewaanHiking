<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Penyewaan.php';
require_once __DIR__ . '/../Models/Pengguna.php';
require_once __DIR__ . '/../Models/Ketersediaan.php';
require_once __DIR__ . '/KetersediaanService.php';

class KonfirmasiPenyewaanService
{
    private PDO $connection;

    private Penyewaan $penyewaanModel;

    private Pengguna $penggunaModel;

    private Ketersediaan $ketersediaanModel;

    private KetersediaanService $ketersediaanService;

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

        return [
            'penyewaan' => $penyewaan,
            'detail_peralatan' => $detailPeralatan,
            'riwayat_status' => $riwayatStatus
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
}