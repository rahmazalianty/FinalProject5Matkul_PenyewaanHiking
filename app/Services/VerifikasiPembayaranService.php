<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Pembayaran.php';
require_once __DIR__ . '/../Models/Penyewaan.php';
require_once __DIR__ . '/../Models/Pengguna.php';
require_once __DIR__ . '/BuktiTransferUploadService.php';

class VerifikasiPembayaranService
{
    private PDO $connection;

    private Pembayaran $pembayaranModel;

    private Penyewaan $penyewaanModel;

    private Pengguna $penggunaModel;

    private BuktiTransferUploadService $uploadService;

    /**
     * Inisialisasi Model dan Service yang diperlukan.
     */
    public function __construct(PDO $connection)
    {
        $this->connection = $connection;

        $this->pembayaranModel = new Pembayaran(
            $connection
        );

        $this->penyewaanModel = new Penyewaan(
            $connection
        );

        $this->penggunaModel = new Pengguna(
            $connection
        );

        $this->uploadService =
            new BuktiTransferUploadService();
    }

    /**
     * Mengambil daftar pembayaran berdasarkan
     * pencarian dan filter status pembayaran.
     */
    public function getDaftarVerifikasi(
        string $keyword = '',
        ?string $status = null
    ): array {
        $keyword = mb_substr(
            trim($keyword),
            0,
            150
        );

        $daftarStatus = [
            'Menunggu Verifikasi',
            'Terverifikasi',
            'Ditolak'
        ];

        if (
            $status !== null
            && !in_array(
                $status,
                $daftarStatus,
                true
            )
        ) {
            $status = null;
        }

        return $this->pembayaranModel
            ->getDaftarVerifikasi(
                $keyword,
                $status
            );
    }

    /**
     * Mengambil statistik verifikasi pembayaran.
     */
    public function getStatistik(): array
    {
        return $this->pembayaranModel
            ->getStatistikVerifikasi();
    }
        /**
     * Mengambil detail pembayaran untuk
     * diperiksa oleh Petugas Administrasi.
     */
    public function getDetailPembayaran(
        int $idPembayaran
    ): ?array {
        // Memvalidasi ID pembayaran.
        if ($idPembayaran <= 0) {
            return null;
        }

        // Mengambil informasi pembayaran.
        $pembayaran = $this->pembayaranModel
            ->getDetailById(
                $idPembayaran
            );

        // Memastikan pembayaran tersedia
        // dan merupakan pembayaran sewa.
        if (
            $pembayaran === null
            || $pembayaran['jenis_pembayaran'] !== 'Sewa'
        ) {
            return null;
        }

        $idPenyewaan = (int) (
            $pembayaran['id_penyewaan']
        );

        // Mengambil informasi penyewaan.
        $penyewaan = $this->penyewaanModel
            ->getDetailById(
                $idPenyewaan
            );

        if ($penyewaan === null) {
            return null;
        }

        // Menghitung total tagihan sewa.
        $totalTagihan = $this->pembayaranModel
            ->getTotalTagihanSewa(
                $idPenyewaan
            );

        // Memeriksa apakah bukti transfer tersedia.
        $buktiTersedia = $this->uploadService
            ->getPath(
                $pembayaran['lokasi_bukti_transfer']
            ) !== null;

        // Menentukan apakah pembayaran masih
        // dapat diproses oleh petugas.
        $bolehVerifikasi =
            $pembayaran['status_pembayaran']
                === 'Menunggu Verifikasi'
            && $penyewaan['status_penyewaan']
                === 'Dikonfirmasi';

        return [
            'pembayaran' => $pembayaran,
            'penyewaan' => $penyewaan,
            'total_tagihan' => $totalTagihan,
            'bukti_tersedia' => $buktiTersedia,
            'boleh_verifikasi' => $bolehVerifikasi
        ];
    }
        /**
     * Memastikan petugas yang melakukan verifikasi
     * merupakan Petugas Administrasi yang aktif.
     */
    private function validasiPetugas(
        int $idPetugas
    ): bool {
        // Memvalidasi ID petugas.
        if ($idPetugas <= 0) {
            return false;
        }

        // Mengambil informasi petugas.
        $petugas = $this->penggunaModel
            ->getDetailById(
                $idPetugas
            );

        // Memastikan petugas terdaftar.
        if ($petugas === null) {
            return false;
        }

        // Memastikan akun aktif dan memiliki
        // peran sebagai Petugas Administrasi.
        return
            $petugas['nama_peran']
                === 'Petugas Administrasi'
            && (int) $petugas['status_aktif'] === 1;
    }
        /**
     * Mengambil bukti transfer untuk diperiksa
     * oleh Petugas Administrasi yang berwenang.
     */
    public function getBuktiTransfer(
        int $idPembayaran,
        int $idPetugas
    ): ?array {
        // Memvalidasi identitas dan peran petugas.
        if (
            $idPembayaran <= 0
            || !$this->validasiPetugas($idPetugas)
        ) {
            return null;
        }

        // Mengambil informasi pembayaran.
        $pembayaran = $this->pembayaranModel
            ->getDetailById(
                $idPembayaran
            );

        // Memastikan pembayaran tersedia
        // dan merupakan pembayaran sewa.
        if (
            $pembayaran === null
            || $pembayaran['jenis_pembayaran'] !== 'Sewa'
        ) {
            return null;
        }

        // Mengambil lokasi file dari penyimpanan privat.
        $path = $this->uploadService
            ->getPath(
                $pembayaran['lokasi_bukti_transfer']
            );

        // Memastikan file tersedia dan dapat dibaca.
        if (
            $path === null
            || !is_file($path)
            || !is_readable($path)
        ) {
            return null;
        }

        // Memeriksa MIME type file.
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $mime = $finfo->file($path);

        $mimeDiizinkan = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (
            !in_array(
                $mime,
                $mimeDiizinkan,
                true
            )
        ) {
            return null;
        }

        // Mengembalikan informasi file yang valid.
        return [
            'path' => $path,
            'mime' => $mime,
            'nama_file' => basename($path)
        ];
    }
        /**
     * Memproses persetujuan pembayaran
     * oleh Petugas Administrasi.
     */
    public function verifikasiPembayaran(
        int $idPembayaran,
        int $idPetugas,
        ?string $catatan = null
    ): array {
        return $this->prosesKeputusan(
            $idPembayaran,
            $idPetugas,
            'Terverifikasi',
            $catatan
        );
    }

    /**
     * Memproses penolakan pembayaran
     * oleh Petugas Administrasi.
     */
    public function tolakPembayaran(
        int $idPembayaran,
        int $idPetugas,
        string $alasan
    ): array {
        return $this->prosesKeputusan(
            $idPembayaran,
            $idPetugas,
            'Ditolak',
            $alasan
        );
    }
        /**
     * Memvalidasi dan menyimpan keputusan
     * verifikasi atau penolakan pembayaran.
     */
    private function prosesKeputusan(
        int $idPembayaran,
        int $idPetugas,
        string $status,
        ?string $catatan = null
    ): array {
        $errors = [];

        $catatan = trim($catatan ?? '');

        // Validasi ID pembayaran.
        if ($idPembayaran <= 0) {
            $errors['id_pembayaran'] =
                'ID pembayaran tidak valid.';
        }

        // Validasi status keputusan.
        if (
            !in_array(
                $status,
                ['Terverifikasi', 'Ditolak'],
                true
            )
        ) {
            $errors['status_pembayaran'] =
                'Status pembayaran tidak valid.';
        }

        // Alasan wajib diisi jika pembayaran ditolak.
        if (
            $status === 'Ditolak'
            && $catatan === ''
        ) {
            $errors['catatan_verifikasi'] =
                'Alasan penolakan wajib diisi.';
        }

        // Membatasi panjang catatan.
        if (mb_strlen($catatan) > 1000) {
            $errors['catatan_verifikasi'] =
                'Catatan verifikasi maksimal 1000 karakter.';
        }

        // Menghentikan proses jika input tidak valid.
        if (!empty($errors)) {
            return [
                'success' => false,
                'message' =>
                    'Periksa kembali data yang dimasukkan.',
                'errors' => $errors
            ];
        }

        // Memastikan Service mengelola transaksinya sendiri.
        if ($this->connection->inTransaction()) {
            return [
                'success' => false,
                'message' =>
                    'Proses verifikasi tidak dapat dijalankan.',
                'errors' => []
            ];
        }

        try {
            // Memvalidasi identitas dan peran petugas.
            if (!$this->validasiPetugas($idPetugas)) {
                throw new DomainException(
                    'Petugas tidak memiliki hak verifikasi.'
                );
            }

            // Memulai transaksi database.
            $this->connection->beginTransaction();

            // Mengambil informasi awal pembayaran.
            $dataAwal = $this->pembayaranModel
                ->getDetailById(
                    $idPembayaran
                );

            if ($dataAwal === null) {
                throw new DomainException(
                    'Pembayaran tidak ditemukan.'
                );
            }

            $idPenyewaan = (int) (
                $dataAwal['id_penyewaan']
            );

            // Mengunci penyewaan terlebih dahulu.
            $penyewaan = $this->penyewaanModel
                ->lockPenyewaan(
                    $idPenyewaan
                );

            if ($penyewaan === null) {
                throw new DomainException(
                    'Data penyewaan tidak ditemukan.'
                );
            }

            // Mengunci data pembayaran.
            $pembayaran = $this->pembayaranModel
                ->lockPembayaran(
                    $idPembayaran
                );

            if (
                $pembayaran === null
                || (int) $pembayaran['id_penyewaan']
                    !== $idPenyewaan
            ) {
                throw new DomainException(
                    'Data pembayaran tidak ditemukan.'
                );
            }

            // Memastikan pembayaran merupakan pembayaran sewa.
            if (
                $pembayaran['jenis_pembayaran'] !== 'Sewa'
            ) {
                throw new DomainException(
                    'Jenis pembayaran tidak valid.'
                );
            }

            // Mencegah verifikasi berulang.
            if (
                $pembayaran['status_pembayaran']
                    !== 'Menunggu Verifikasi'
            ) {
                throw new DomainException(
                    'Pembayaran sudah diproses sebelumnya.'
                );
            }

            // Memastikan penyewaan telah dikonfirmasi.
            if (
                $penyewaan['status_penyewaan']
                    !== 'Dikonfirmasi'
            ) {
                throw new DomainException(
                    'Status penyewaan tidak memungkinkan '
                    . 'proses verifikasi pembayaran.'
                );
            }

            // Pemeriksaan tambahan sebelum menyetujui pembayaran.
            if ($status === 'Terverifikasi') {

                // Memastikan tidak terdapat pembayaran aktif lain
                // yang menghalangi persetujuan pembayaran ini.
                $pembayaranAktif = $this->pembayaranModel
                    ->getPembayaranAktif(
                        $idPenyewaan,
                        'Sewa',
                        true
                    );

                if (
                    $pembayaranAktif === null
                    || (int) $pembayaranAktif['id_pembayaran']
                        !== $idPembayaran
                ) {
                    throw new DomainException(
                        'Terdapat pembayaran aktif lain '
                        . 'pada transaksi ini.'
                    );
                }

                // Memeriksa kembali total tagihan.
                $totalTagihan = $this->pembayaranModel
                    ->getTotalTagihanSewa(
                        $idPenyewaan
                    );

                $jumlahPembayaran = (string) (
                    $pembayaran['jumlah_pembayaran']
                );

                // Membandingkan nominal desimal dari database.
                if (
                    $totalTagihan === '0.00'
                    || $totalTagihan !== $jumlahPembayaran
                ) {
                    throw new DomainException(
                        'Jumlah pembayaran tidak sesuai '
                        . 'dengan total tagihan.'
                    );
                }

                // Memastikan bukti transfer tersedia dan valid.
                $bukti = $this->getBuktiTransfer(
                    $idPembayaran,
                    $idPetugas
                );

                if ($bukti === null) {
                    throw new DomainException(
                        'Bukti transfer tidak ditemukan '
                        . 'atau tidak valid.'
                    );
                }
            }

            // Menyimpan keputusan verifikasi.
            $berhasil = $this->pembayaranModel
                ->updateVerifikasi(
                    $idPembayaran,
                    $idPetugas,
                    $status,
                    $catatan === '' ? null : $catatan
                );

            if (!$berhasil) {
                throw new RuntimeException(
                    'Keputusan pembayaran gagal disimpan.'
                );
            }

            // Menyimpan perubahan secara permanen.
            $this->connection->commit();

            return [
                'success' => true,

                'message' => $status === 'Terverifikasi'
                    ? 'Pembayaran berhasil diverifikasi.'
                    : 'Pembayaran berhasil ditolak.',

                'errors' => []
            ];

        } catch (DomainException $e) {

            // Membatalkan transaksi ketika
            // aturan bisnis tidak terpenuhi.
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => []
            ];

        } catch (Throwable $e) {

            // Membatalkan transaksi jika terjadi kesalahan.
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            error_log(
                'Gagal memproses verifikasi pembayaran: '
                . $e->getMessage()
            );

            return [
                'success' => false,
                'message' =>
                    'Terjadi kesalahan saat memproses pembayaran. '
                    . 'Silakan periksa kembali status pembayaran.',
                'errors' => []
            ];
        }
    }
}