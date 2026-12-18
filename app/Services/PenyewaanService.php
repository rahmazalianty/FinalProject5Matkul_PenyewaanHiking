<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Penyewaan.php';
require_once __DIR__ . '/../Models/Pengguna.php';
require_once __DIR__ . '/../Models/Ketersediaan.php';
require_once __DIR__ . '/KetersediaanService.php';
require_once __DIR__ . '/../Models/Peralatan.php';

class PenyewaanService
{
    private PDO $connection;

    private Penyewaan $penyewaanModel;

    private Pengguna $penggunaModel;

    private Ketersediaan $ketersediaanModel;

    private KetersediaanService $ketersediaanService;

    /**
     * Inisialisasi Model dan Service
     * yang diperlukan dalam proses penyewaan.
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
     * Memvalidasi data pengajuan penyewaan
     * sebelum diproses dan disimpan.
     */
    private function validasiDataPengajuan(
        string $tanggalMulai,
        string $tanggalSelesai,
        array $daftarPeralatan,
        ?string $catatan = null
    ): array {
        $errors = [];

        $tanggalMulai = trim($tanggalMulai);
        $tanggalSelesai = trim($tanggalSelesai);
        $catatan = trim($catatan ?? '');

        // Validasi tanggal mulai.
        if ($tanggalMulai === '') {
            $errors['tanggal_mulai'] =
                'Tanggal mulai wajib diisi.';
        } elseif (!$this->tanggalValid($tanggalMulai)) {
            $errors['tanggal_mulai'] =
                'Tanggal mulai tidak valid.';
        } elseif ($tanggalMulai < date('Y-m-d')) {
            $errors['tanggal_mulai'] =
                'Tanggal mulai tidak boleh sudah berlalu.';
        }

        // Validasi tanggal selesai.
        if ($tanggalSelesai === '') {
            $errors['tanggal_selesai'] =
                'Tanggal selesai wajib diisi.';
        } elseif (!$this->tanggalValid($tanggalSelesai)) {
            $errors['tanggal_selesai'] =
                'Tanggal selesai tidak valid.';
        } elseif (
            !isset($errors['tanggal_mulai'])
            && $tanggalSelesai < $tanggalMulai
        ) {
            $errors['tanggal_selesai'] =
                'Tanggal selesai tidak boleh sebelum tanggal mulai.';
        }

        // Validasi daftar peralatan.
        if (empty($daftarPeralatan)) {
            $errors['peralatan'] =
                'Pilih minimal satu jenis peralatan.';
        } else {
            $idTerdaftar = [];

            foreach ($daftarPeralatan as $item) {
                if (!is_array($item)) {
                    $errors['peralatan'] =
                        'Data peralatan tidak valid.';

                    break;
                }

                $idPeralatan = filter_var(
                    $item['id_peralatan'] ?? null,
                    FILTER_VALIDATE_INT,
                    [
                        'options' => [
                            'min_range' => 1,
                            'max_range' => 2147483647
                        ]
                    ]
                );

                $jumlah = filter_var(
                    $item['jumlah'] ?? null,
                    FILTER_VALIDATE_INT,
                    [
                        'options' => [
                            'min_range' => 1,
                            'max_range' => 2147483647
                        ]
                    ]
                );

                if (
                    $idPeralatan === false
                    || is_bool($item['id_peralatan'] ?? null)
                ) {
                    $errors['peralatan'] =
                        'ID peralatan tidak valid.';

                    break;
                }

                if (
                    $jumlah === false
                    || is_bool($item['jumlah'] ?? null)
                ) {
                    $errors['peralatan'] =
                        'Jumlah peralatan harus berupa bilangan bulat positif.';

                    break;
                }

                // Mencegah peralatan duplikat.
                if (isset($idTerdaftar[$idPeralatan])) {
                    $errors['peralatan'] =
                        'Peralatan yang sama tidak boleh dimasukkan dua kali.';

                    break;
                }

                $idTerdaftar[$idPeralatan] = true;
            }
        }

        // Validasi kapasitas penyimpanan catatan.
        if (strlen($catatan) > 65535) {
            $errors['catatan'] =
                'Catatan penyewaan terlalu panjang.';
        }

        return $errors;
    }
        /**
     * Memeriksa format dan keabsahan
     * tanggal kalender.
     */
    private function tanggalValid(
        string $tanggal
    ): bool {
        if (!preg_match(
            '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',
            $tanggal
        )) {
            return false;
        }

        $hasil = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $tanggal
        );

        return $hasil !== false
            && $hasil->format('Y-m-d') === $tanggal
            && (int) $hasil->format('Y') >= 1000;
    }
        /**
     * Menghasilkan kode penyewaan
     * dengan kombinasi tanggal dan karakter acak.
     */
    private function generateKodePenyewaan(): string
    {
        return 'SW-'
            . date('Ymd')
            . '-'
            . strtoupper(bin2hex(random_bytes(8)));
    }
        /**
     * Memproses pengajuan penyewaan pelanggan.
     */
    public function ajukanPenyewaan(
        int $idPelanggan,
        string $tanggalMulai,
        string $tanggalSelesai,
        array $daftarPeralatan,
        ?string $catatan = null
    ): array {
        $tanggalMulai = trim($tanggalMulai);
        $tanggalSelesai = trim($tanggalSelesai);
        $catatan = trim($catatan ?? '');

        // Validasi data pengajuan.
        $errors = $this->validasiDataPengajuan(
            $tanggalMulai,
            $tanggalSelesai,
            $daftarPeralatan,
            $catatan
        );

        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => 'Periksa kembali data pengajuan.',
                'errors' => $errors
            ];
        }

        $transaksiSendiri = false;
        $savepointAktif = false;

        try {
            // Memeriksa akun pelanggan.
            $pelanggan = $idPelanggan > 0
                ? $this->penggunaModel->getDetailById(
                    $idPelanggan
                )
                : null;

            if (
                $pelanggan === null
                || $pelanggan['nama_peran'] !== 'Pelanggan'
                || (int) $pelanggan['status_aktif'] !== 1
            ) {
                return [
                    'success' => false,
                    'message' => 'Akun pelanggan tidak valid atau tidak aktif.',
                    'errors' => []
                ];
            }

            // Normalisasi daftar peralatan.
            $dataPeralatan = [];

            foreach ($daftarPeralatan as $item) {
                $dataPeralatan[] = [
                    'id_peralatan' =>
                        (int) $item['id_peralatan'],
                    'jumlah' =>
                        (int) $item['jumlah']
                ];
            }

            // Mengurutkan ID agar penguncian konsisten.
            usort(
                $dataPeralatan,
                static fn(array $a, array $b): int =>
                    $a['id_peralatan'] <=> $b['id_peralatan']
            );

            // Memulai transaksi database.
            if ($this->connection->inTransaction()) {
                $this->connection->exec(
                    'SAVEPOINT pengajuan_penyewaan'
                );

                $savepointAktif = true;
            } else {
                $this->connection->beginTransaction();

                $transaksiSendiri = true;
            }

            // Mengunci data peralatan selama pemeriksaan.
            foreach ($dataPeralatan as $item) {
                $this->ketersediaanModel->lockPeralatan(
                    $item['id_peralatan']
                );
            }

            $peralatanModel = new Peralatan(
                $this->connection
            );

            $detailPenyewaan = [];

            // Memeriksa ketersediaan setiap peralatan.
            foreach ($dataPeralatan as $item) {
                $idPeralatan = $item['id_peralatan'];
                $jumlah = $item['jumlah'];

                // Menggunakan algoritma DAA.
                $hasil = $this->ketersediaanService
                    ->cekKetersediaan(
                        $idPeralatan,
                        $tanggalMulai,
                        $tanggalSelesai,
                        $jumlah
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

                // Mengambil harga dari database.
                $peralatan = $peralatanModel->getById(
                    $idPeralatan
                );

                if (!$peralatan) {
                    throw new DomainException(
                        'Peralatan tidak ditemukan.'
                    );
                }

                $detailPenyewaan[] = [
                    'id_peralatan' => $idPeralatan,
                    'jumlah' => $jumlah,
                    'harga_sewa_per_hari' =>
                        (string) $peralatan['harga_sewa_per_hari'],
                    'denda_per_hari' =>
                        (string) $peralatan['denda_per_hari']
                ];
            }

            // Membuat kode penyewaan.
            $kodePenyewaan = $this->generateKodePenyewaan();

            // Menyimpan data utama penyewaan.
            $idPenyewaan = $this->penyewaanModel
                ->createPengajuan(
                    $kodePenyewaan,
                    $idPelanggan,
                    $tanggalMulai,
                    $tanggalSelesai,
                    $catatan === '' ? null : $catatan
                );

            if ($idPenyewaan <= 0) {
                throw new RuntimeException(
                    'ID penyewaan tidak valid.'
                );
            }

            // Menyimpan seluruh detail peralatan.
            foreach ($detailPenyewaan as $item) {
                $berhasil = $this->penyewaanModel
                    ->createDetail(
                        $idPenyewaan,
                        $item['id_peralatan'],
                        $item['jumlah'],
                        $item['harga_sewa_per_hari'],
                        $item['denda_per_hari']
                    );

                if (!$berhasil) {
                    throw new RuntimeException(
                        'Gagal menyimpan detail penyewaan.'
                    );
                }
            }

            // Mencatat status awal penyewaan.
            $berhasil = $this->penyewaanModel
                ->createRiwayatStatus(
                    $idPenyewaan,
                    $idPelanggan,
                    null,
                    'Menunggu',
                    'Pengajuan penyewaan dibuat oleh pelanggan.'
                );

            if (!$berhasil) {
                throw new RuntimeException(
                    'Gagal menyimpan riwayat status.'
                );
            }

            // Menyelesaikan transaksi database.
            if ($savepointAktif) {
                $this->connection->exec(
                    'RELEASE SAVEPOINT pengajuan_penyewaan'
                );
            } elseif ($transaksiSendiri) {
                $this->connection->commit();
            }

            return [
                'success' => true,
                'message' => 'Pengajuan penyewaan berhasil dikirim.',
                'errors' => [],
                'id_penyewaan' => $idPenyewaan,
                'kode_penyewaan' => $kodePenyewaan
            ];

        } catch (Throwable $e) {
            // Membatalkan penyimpanan jika terjadi kesalahan.
            if ($this->connection->inTransaction()) {
                if ($savepointAktif) {
                    $this->connection->exec(
                        'ROLLBACK TO SAVEPOINT pengajuan_penyewaan'
                    );

                    $this->connection->exec(
                        'RELEASE SAVEPOINT pengajuan_penyewaan'
                    );
                } elseif ($transaksiSendiri) {
                    $this->connection->rollBack();
                }
            }

            // Menangani kegagalan pemeriksaan ketersediaan.
            if ($e instanceof DomainException) {
                return [
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => [
                        'peralatan' => $e->getMessage()
                    ]
                ];
            }

            error_log(
                'Gagal memproses pengajuan penyewaan: '
                . $e->getMessage()
            );

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan pengajuan.',
                'errors' => []
            ];
        }
    }
        /**
     * Mengambil riwayat penyewaan
     * milik pelanggan.
     */
    public function getRiwayatPenyewaan(
        int $idPelanggan
    ): array {
        if ($idPelanggan <= 0) {
            return [];
        }

        return $this->penyewaanModel->getByPelanggan(
            $idPelanggan
        );
    }
        /**
     * Mengambil detail lengkap penyewaan
     * milik pelanggan.
     */
    public function getDetailPenyewaan(
        int $idPenyewaan,
        int $idPelanggan
    ): ?array {
        // Validasi ID penyewaan dan pelanggan.
        if (
            $idPenyewaan <= 0
            || $idPelanggan <= 0
        ) {
            return null;
        }

        // Memeriksa kepemilikan transaksi.
        $penyewaan = $this->penyewaanModel
            ->getDetailById(
                $idPenyewaan,
                $idPelanggan
            );

        if ($penyewaan === null) {
            return null;
        }

        // Mengambil detail peralatan.
        $detailPeralatan = $this->penyewaanModel
            ->getDetailPeralatan(
                $idPenyewaan
            );

        // Mengambil riwayat perubahan status.
        $riwayatStatus = $this->penyewaanModel
            ->getRiwayatStatus(
                $idPenyewaan
            );

        return [
            'penyewaan' => $penyewaan,
            'detail_peralatan' => $detailPeralatan,
            'riwayat_status' => $riwayatStatus
        ];
    }
}