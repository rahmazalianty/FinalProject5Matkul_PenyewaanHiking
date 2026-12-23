<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Pembayaran.php';
require_once __DIR__ . '/../Models/Penyewaan.php';
require_once __DIR__ . '/../Models/Pengguna.php';
require_once __DIR__ . '/../Models/Denda.php';
require_once __DIR__ . '/BuktiTransferUploadService.php';

class VerifikasiPembayaranService
{
    private PDO $connection;

    private Pembayaran $pembayaranModel;

    private Denda $dendaModel;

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

        $this->dendaModel = new Denda(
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
    /**
     * Mengambil detail pembayaran sewa dan denda
     * untuk diperiksa Petugas Administrasi.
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

        // Memastikan jenis pembayaran valid.
        if (
            $pembayaran === null

            || !in_array(
                $pembayaran['jenis_pembayaran'],
                ['Sewa', 'Denda'],
                true
            )
        ) {
            return null;
        }

        $idPenyewaan = (int)
            $pembayaran['id_penyewaan'];

        // Mengambil informasi penyewaan.
        $penyewaan = $this->penyewaanModel
            ->getDetailById(
                $idPenyewaan
            );

        if ($penyewaan === null) {
            return null;
        }

        $jenisPembayaran =
            $pembayaran['jenis_pembayaran'];

        $totalDibayar = '0.00';
        $nominalSesuai = false;

        // Mengambil tagihan sesuai jenis pembayaran.
        if ($jenisPembayaran === 'Sewa') {

            $totalTagihan = $this->pembayaranModel
                ->getTotalTagihanSewa(
                    $idPenyewaan
                );

            $nominalSesuai =
                $totalTagihan !== '0.00'

                && $totalTagihan === (string)
                    $pembayaran['jumlah_pembayaran'];

            $statusPenyewaanValid =
                $penyewaan['status_penyewaan']
                    === 'Dikonfirmasi';

        } else {

            // Mengambil total denda yang disetujui.
            $totalTagihan = $this->dendaModel
                ->getTotalTagihanDenda(
                    $idPenyewaan
                );

            // Mengambil pembayaran denda terverifikasi.
            $totalDibayar = $this->pembayaranModel
                ->getTotalPembayaranTerverifikasi(
                    $idPenyewaan,
                    'Denda'
                );

            // Membandingkan nominal pembayaran.
            $tagihanSen = $this->nominalKeSen(
                $totalTagihan
            );

            $dibayarSen = $this->nominalKeSen(
                $totalDibayar
            );

            $nominalSen = $this->nominalKeSen(
                (string) $pembayaran['jumlah_pembayaran']
            );

            if (
                $tagihanSen !== null
                && $dibayarSen !== null
                && $nominalSen !== null
                && $nominalSen > 0
            ) {
                if (
                    $pembayaran['status_pembayaran']
                    === 'Terverifikasi'
                ) {
                    $nominalSesuai =
                        $dibayarSen >= $nominalSen

                        && $dibayarSen <= $tagihanSen;

                } else {
                    $nominalSesuai =
                        $nominalSen <= max(
                            0,
                            $tagihanSen - $dibayarSen
                        );
                }
            }

            $statusPenyewaanValid = in_array(
                $penyewaan['status_penyewaan'],
                ['Aktif', 'Dikembalikan'],
                true
            );
        }

        // Memeriksa keberadaan bukti transfer.
        $buktiTersedia = $this->uploadService
            ->getPath(
                $pembayaran['lokasi_bukti_transfer']
            ) !== null;

        // Menentukan kelayakan proses verifikasi.
        $bolehVerifikasi =
            $pembayaran['status_pembayaran']
                === 'Menunggu Verifikasi'

            && $statusPenyewaanValid;

        return [
            'pembayaran' => $pembayaran,

            'penyewaan' => $penyewaan,

            'total_tagihan' => $totalTagihan,

            'total_dibayar' => $totalDibayar,

            'nominal_sesuai' => $nominalSesuai,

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

        // Memastikan jenis pembayaran valid.
        if (
            $pembayaran === null
            || !in_array(
                $pembayaran['jenis_pembayaran'],
                ['Sewa', 'Denda'],
                true
            )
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
     * verifikasi pembayaran sewa atau denda.
     */
    private function prosesKeputusan(
        int $idPembayaran,
        int $idPetugas,
        string $status,
        ?string $catatan = null
    ): array {
        $errors = [];

        $catatan = trim($catatan ?? '');

        // Memvalidasi ID pembayaran.
        if ($idPembayaran <= 0) {
            $errors['id_pembayaran'] =
                'ID pembayaran tidak valid.';
        }

        // Memvalidasi keputusan petugas.
        if (!in_array(
            $status,
            ['Terverifikasi', 'Ditolak'],
            true
        )) {
            $errors['status_pembayaran'] =
                'Status pembayaran tidak valid.';
        }

        // Alasan penolakan wajib diisi.
        if (
            $status === 'Ditolak'
            && $catatan === ''
        ) {
            $errors['catatan_verifikasi'] =
                'Alasan penolakan wajib diisi.';
        }

        // Memvalidasi panjang catatan.
        if (mb_strlen($catatan) > 1000) {
            $errors['catatan_verifikasi'] =
                'Catatan verifikasi maksimal 1000 karakter.';
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'message' =>
                    'Periksa kembali data yang dimasukkan.',
                'errors' => $errors
            ];
        }

        // Memastikan transaksi database tersendiri.
        if ($this->connection->inTransaction()) {
            return [
                'success' => false,
                'message' =>
                    'Proses verifikasi tidak dapat dijalankan.',
                'errors' => []
            ];
        }

        try {
            // Memvalidasi peran dan status akun petugas.
            if (!$this->validasiPetugas($idPetugas)) {
                throw new DomainException(
                    'Petugas tidak memiliki hak verifikasi.'
                );
            }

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

            $idPenyewaan = (int)
                $dataAwal['id_penyewaan'];

            // Memulai transaksi database.
            $this->connection->beginTransaction();

            // Mengunci transaksi penyewaan.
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

            // Memeriksa kembali hak akses petugas.
            if (!$this->validasiPetugas($idPetugas)) {
                throw new DomainException(
                    'Hak akses petugas tidak valid.'
                );
            }

            $jenisPembayaran =
                $pembayaran['jenis_pembayaran'];

            // Memvalidasi jenis pembayaran.
            if (!in_array(
                $jenisPembayaran,
                ['Sewa', 'Denda'],
                true
            )) {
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

            // Memeriksa status penyewaan sesuai
            // dengan jenis pembayaran.
            if ($jenisPembayaran === 'Sewa') {

                $statusPenyewaanValid =
                    $penyewaan['status_penyewaan']
                        === 'Dikonfirmasi';

            } else {

                $statusPenyewaanValid = in_array(
                    $penyewaan['status_penyewaan'],
                    ['Aktif', 'Dikembalikan'],
                    true
                );
            }

            if (!$statusPenyewaanValid) {
                throw new DomainException(
                    'Status penyewaan tidak memungkinkan '
                    . 'proses verifikasi pembayaran.'
                );
            }

            // Pemeriksaan tambahan apabila
            // pembayaran akan disetujui.
            if ($status === 'Terverifikasi') {

                // Verifikasi pembayaran sewa.
                if ($jenisPembayaran === 'Sewa') {

                    $pembayaranAktif =
                        $this->pembayaranModel
                            ->getPembayaranAktif(
                                $idPenyewaan,
                                'Sewa',
                                true
                            );

                    if (
                        $pembayaranAktif === null

                        || (int) $pembayaranAktif[
                            'id_pembayaran'
                        ] !== $idPembayaran
                    ) {
                        throw new DomainException(
                            'Terdapat pembayaran aktif lain '
                            . 'pada transaksi ini.'
                        );
                    }

                    $totalTagihan =
                        $this->pembayaranModel
                            ->getTotalTagihanSewa(
                                $idPenyewaan
                            );

                    $jumlahPembayaran =
                        (string) $pembayaran[
                            'jumlah_pembayaran'
                        ];

                    if (
                        $totalTagihan === '0.00'

                        || $totalTagihan
                            !== $jumlahPembayaran
                    ) {
                        throw new DomainException(
                            'Jumlah pembayaran tidak sesuai '
                            . 'dengan total tagihan sewa.'
                        );
                    }

                } else {

                    // Verifikasi pembayaran denda.
                    $pembayaranMenunggu =
                        $this->pembayaranModel
                            ->getPembayaranMenunggu(
                                $idPenyewaan,
                                'Denda',
                                true
                            );

                    if (
                        $pembayaranMenunggu === null

                        || (int) $pembayaranMenunggu[
                            'id_pembayaran'
                        ] !== $idPembayaran
                    ) {
                        throw new DomainException(
                            'Pembayaran denda tidak valid '
                            . 'atau terdapat pembayaran lain.'
                        );
                    }

                    // Mengambil total denda disetujui.
                    $totalTagihan = $this->dendaModel
                        ->getTotalTagihanDenda(
                            $idPenyewaan
                        );

                    // Mengambil total pembayaran
                    // yang sudah terverifikasi.
                    $totalDibayar =
                        $this->pembayaranModel
                            ->getTotalPembayaranTerverifikasi(
                                $idPenyewaan,
                                'Denda'
                            );

                    // Mengubah nominal untuk perhitungan.
                    $tagihanSen = $this->nominalKeSen(
                        $totalTagihan
                    );

                    $dibayarSen = $this->nominalKeSen(
                        $totalDibayar
                    );

                    $nominalSen = $this->nominalKeSen(
                        (string) $pembayaran[
                            'jumlah_pembayaran'
                        ]
                    );

                    if (
                        $tagihanSen === null
                        || $dibayarSen === null
                        || $nominalSen === null
                        || $nominalSen <= 0
                    ) {
                        throw new DomainException(
                            'Nominal pembayaran denda tidak valid.'
                        );
                    }

                    // Menghitung sisa tagihan.
                    $sisaTagihanSen = max(
                        0,
                        $tagihanSen - $dibayarSen
                    );

                    // Mencegah pembayaran melebihi tagihan.
                    if (
                        $sisaTagihanSen <= 0

                        || $nominalSen > $sisaTagihanSen
                    ) {
                        throw new DomainException(
                            'Jumlah pembayaran melebihi '
                            . 'sisa tagihan denda.'
                        );
                    }
                }

                // Memastikan bukti transfer valid.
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
                    $catatan === ''
                        ? null
                        : $catatan
                );

            if (!$berhasil) {
                throw new RuntimeException(
                    'Keputusan pembayaran gagal disimpan.'
                );
            }

            // Menyelesaikan transaksi database.
            $this->connection->commit();

            return [
                'success' => true,

                'message' =>
                    $status === 'Terverifikasi'
                        ? 'Pembayaran berhasil diverifikasi.'
                        : 'Pembayaran berhasil ditolak.',

                'errors' => []
            ];

        } catch (DomainException $e) {

            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => []
            ];

        } catch (Throwable $e) {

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
    /**
     * Mengubah nominal pembayaran menjadi
     * satuan terkecil tanpa floating point.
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
}
