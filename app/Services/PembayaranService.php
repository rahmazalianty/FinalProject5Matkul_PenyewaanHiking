<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Pembayaran.php';
require_once __DIR__ . '/../Models/Penyewaan.php';
require_once __DIR__ . '/../Models/Pengguna.php';
require_once __DIR__ . '/../Models/Denda.php';
require_once __DIR__ . '/BuktiTransferUploadService.php';

class PembayaranService
{
    private PDO $connection;

    private Pembayaran $pembayaranModel;

    private Denda $dendaModel;

    private Penyewaan $penyewaanModel;

    private Pengguna $penggunaModel;

    private BuktiTransferUploadService $uploadService;

    /**
     * Inisialisasi Model dan Service
     * yang diperlukan dalam proses pembayaran.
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
     * Memastikan pelanggan memiliki akun
     * yang valid dan masih aktif.
     */
    private function validasiPelanggan(
        int $idPelanggan
    ): bool {
        if ($idPelanggan <= 0) {
            return false;
        }

        $pelanggan = $this->penggunaModel
            ->getDetailById($idPelanggan);

        if ($pelanggan === null) {
            return false;
        }

        return $pelanggan['nama_peran'] === 'Pelanggan'
            && (int) $pelanggan['status_aktif'] === 1;
    }
        /**
     * Mengambil informasi tagihan dan menentukan
     * apakah pelanggan dapat mengunggah pembayaran.
     */
    public function getInformasiPembayaran(
        int $idPenyewaan,
        int $idPelanggan
    ): ?array {
        if (
            $idPenyewaan <= 0
            || !$this->validasiPelanggan($idPelanggan)
        ) {
            return null;
        }

        // Memeriksa kepemilikan penyewaan.
        $penyewaan = $this->penyewaanModel
            ->getDetailById(
                $idPenyewaan,
                $idPelanggan
            );

        if ($penyewaan === null) {
            return null;
        }

        // Mengambil total tagihan.
        $totalTagihan = $this->pembayaranModel
            ->getTotalTagihanSewa($idPenyewaan);

        // Memeriksa pembayaran yang sudah ada.
        $pembayaranAktif = $this->pembayaranModel
            ->getPembayaranAktif(
                $idPenyewaan,
                'Sewa'
            );

        // Mengambil riwayat pembayaran sewa.
        $riwayatPembayaran = $this->pembayaranModel
            ->getByPenyewaan(
                $idPenyewaan,
                'Sewa'
            );

        $bolehUnggah = false;
        $pesan = '';

        // Memeriksa kelayakan pembayaran.
        if ($pembayaranAktif !== null) {

            if (
                $pembayaranAktif['status_pembayaran']
                === 'Terverifikasi'
            ) {
                $pesan = 'Pembayaran sewa sudah terverifikasi.';
            } else {
                $pesan = 'Pembayaran sedang menunggu verifikasi petugas.';
            }

        } elseif (
            $penyewaan['status_penyewaan']
            !== 'Dikonfirmasi'
        ) {
            $pesan = 'Pembayaran hanya dapat dilakukan pada penyewaan yang sudah dikonfirmasi.';

        } elseif (
            !preg_match(
                '/\A[0-9]{1,10}\.[0-9]{2}\z/',
                $totalTagihan
            )
            || $totalTagihan === '0.00'
        ) {
            $pesan = 'Nominal tagihan penyewaan tidak valid.';

        } else {
            $bolehUnggah = true;

            $pesan = 'Silakan unggah bukti pembayaran sewa.';
        }

        return [
            'penyewaan' => $penyewaan,
            'total_tagihan' => $totalTagihan,
            'pembayaran_aktif' => $pembayaranAktif,
            'riwayat_pembayaran' => $riwayatPembayaran,
            'boleh_unggah' => $bolehUnggah,
            'pesan' => $pesan
        ];
    }
        /**
     * Memvalidasi informasi pembayaran
     * sebelum bukti transfer disimpan.
     */
    private function validasiDataPembayaran(
        string $namaPengirim,
        ?string $bankPengirim,
        string $jumlahPembayaran,
        string $tanggalTransfer
    ): array {
        $errors = [];

        $namaPengirim = trim($namaPengirim);
        $bankPengirim = trim($bankPengirim ?? '');
        $jumlahPembayaran = trim($jumlahPembayaran);
        $tanggalTransfer = trim($tanggalTransfer);

        // Validasi nama pengirim.
        if ($namaPengirim === '') {
            $errors['nama_pengirim'] =
                'Nama pengirim wajib diisi.';
        } elseif (mb_strlen($namaPengirim) > 100) {
            $errors['nama_pengirim'] =
                'Nama pengirim maksimal 100 karakter.';
        }

        // Validasi bank pengirim.
        if (mb_strlen($bankPengirim) > 50) {
            $errors['bank_pengirim'] =
                'Nama bank maksimal 50 karakter.';
        }

        // Validasi nominal pembayaran.
        $nominal = $this->normalisasiNominal(
            $jumlahPembayaran
        );

        if ($nominal === null || $nominal === '0.00') {
            $errors['jumlah_pembayaran'] =
                'Nominal pembayaran harus lebih dari nol dan valid.';
        }

        // Validasi tanggal transfer.
        if ($tanggalTransfer === '') {
            $errors['tanggal_transfer'] =
                'Tanggal transfer wajib diisi.';
        } elseif (
            $this->normalisasiTanggalTransfer(
                $tanggalTransfer
            ) === null
        ) {
            $errors['tanggal_transfer'] =
                'Tanggal transfer tidak valid atau melebihi waktu saat ini.';
        }

        return $errors;
    }
        /**
     * Mengubah nominal ke format desimal
     * tanpa menggunakan floating point.
     */
    private function normalisasiNominal(
        string $nominal
    ): ?string {
        $nominal = str_replace(
            ',',
            '.',
            trim($nominal)
        );

        if (!preg_match(
            '/\A[0-9]{1,10}(?:\.[0-9]{1,2})?\z/',
            $nominal
        )) {
            return null;
        }

        $bagian = explode('.', $nominal, 2);

        $bilanganBulat = ltrim($bagian[0], '0');

        if ($bilanganBulat === '') {
            $bilanganBulat = '0';
        }

        $desimal = str_pad(
            $bagian[1] ?? '',
            2,
            '0',
            STR_PAD_RIGHT
        );

        return $bilanganBulat . '.' . $desimal;
    }
        /**
     * Memvalidasi dan mengubah tanggal transfer
     * ke format DATETIME pada database.
     */
    private function normalisasiTanggalTransfer(
        string $tanggal
    ): ?string {
        if (!preg_match(
            '/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}\z/',
            $tanggal
        )) {
            return null;
        }

        $hasil = DateTimeImmutable::createFromFormat(
            '!Y-m-d\TH:i',
            $tanggal
        );

        if (
            $hasil === false
            || $hasil->format('Y-m-d\TH:i') !== $tanggal
            || (int) $hasil->format('Y') < 1000
            || $hasil > new DateTimeImmutable()
        ) {
            return null;
        }

        return $hasil->format('Y-m-d H:i:s');
    }
        /**
     * Memvalidasi dan menyimpan pembayaran sewa
     * beserta bukti transfer pelanggan.
     */
    public function unggahBuktiPembayaran(
        int $idPenyewaan,
        int $idPelanggan,
        string $namaPengirim,
        ?string $bankPengirim,
        string $jumlahPembayaran,
        string $tanggalTransfer,
        array $file
    ): array {
        // Normalisasi informasi pembayaran.
        $namaPengirim = trim($namaPengirim);
        $bankPengirim = trim($bankPengirim ?? '');
        $jumlahPembayaran = trim($jumlahPembayaran);
        $tanggalTransfer = trim($tanggalTransfer);

        // Validasi data pembayaran.
        $errors = $this->validasiDataPembayaran(
            $namaPengirim,
            $bankPengirim,
            $jumlahPembayaran,
            $tanggalTransfer
        );

        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => 'Periksa kembali data pembayaran.',
                'errors' => $errors
            ];
        }

        $nominal = $this->normalisasiNominal(
            $jumlahPembayaran
        );

        $tanggal = $this->normalisasiTanggalTransfer(
            $tanggalTransfer
        );

        $namaFile = null;
        $transaksiDimulai = false;
        $commitDicoba = false;

        try {
            // Memvalidasi akun pelanggan.
            if (!$this->validasiPelanggan($idPelanggan)) {
                throw new DomainException(
                    'Akun pelanggan tidak valid atau tidak aktif.'
                );
            }

            // Memastikan Service mengelola transaksi sendiri.
            if ($this->connection->inTransaction()) {
                throw new LogicException(
                    'Pembayaran memerlukan transaksi database tersendiri.'
                );
            }

            // Memulai transaksi database.
            if (!$this->connection->beginTransaction()) {
                throw new RuntimeException(
                    'Transaksi pembayaran gagal dimulai.'
                );
            }

            $transaksiDimulai = true;

            // Mengunci data penyewaan.
            $penyewaan = $this->penyewaanModel
                ->lockPenyewaan($idPenyewaan);

            // Memeriksa kepemilikan transaksi.
            if (
                $penyewaan === null
                || (int) $penyewaan['id_pelanggan']
                    !== $idPelanggan
            ) {
                throw new DomainException(
                    'Penyewaan tidak ditemukan.'
                );
            }

            // Memeriksa status penyewaan.
            if (
                $penyewaan['status_penyewaan']
                !== 'Dikonfirmasi'
            ) {
                throw new DomainException(
                    'Penyewaan belum dapat dibayarkan.'
                );
            }

            // Mencegah pembayaran ganda.
            $pembayaranAktif = $this->pembayaranModel
                ->getPembayaranAktif(
                    $idPenyewaan,
                    'Sewa',
                    true
                );

            if ($pembayaranAktif !== null) {
                throw new DomainException(
                    'Sudah terdapat pembayaran yang menunggu verifikasi atau terverifikasi.'
                );
            }

            // Menghitung ulang tagihan dari database.
            $totalTagihan = $this->pembayaranModel
                ->getTotalTagihanSewa($idPenyewaan);

            $tagihanValid = $this->normalisasiNominal(
                $totalTagihan
            );

            if (
                $tagihanValid === null
                || $tagihanValid === '0.00'
            ) {
                throw new DomainException(
                    'Nominal tagihan penyewaan tidak valid.'
                );
            }

            // Memastikan nominal sesuai tagihan.
            if ($nominal !== $tagihanValid) {
                throw new DomainException(
                    'Nominal pembayaran harus sesuai dengan total tagihan sewa.'
                );
            }

            if ($nominal === null || $tanggal === null) {
                throw new DomainException(
                    'Informasi pembayaran tidak valid.'
                );
            }

            // Memvalidasi dan menyimpan bukti transfer.
            $namaFile = $this->uploadService
                ->simpan($file);

            // Menyimpan data pembayaran.
            $idPembayaran = $this->pembayaranModel
                ->createPembayaran(
                    $idPenyewaan,
                    $idPelanggan,
                    'Sewa',
                    $nominal,
                    $namaPengirim,
                    $bankPengirim === ''
                        ? null
                        : $bankPengirim,
                    $namaFile,
                    $tanggal
                );

            if ($idPembayaran <= 0) {
                throw new RuntimeException(
                    'Data pembayaran gagal disimpan.'
                );
            }

            // Menyelesaikan transaksi database.
            $commitDicoba = true;

            if (!$this->connection->commit()) {
                throw new RuntimeException(
                    'Commit pembayaran gagal dilakukan.'
                );
            }

            return [
                'success' => true,
                'message' => 'Bukti pembayaran berhasil diunggah dan menunggu verifikasi.',
                'errors' => [],
                'id_pembayaran' => $idPembayaran
            ];

        } catch (Throwable $e) {
            $rollbackBerhasil = false;

            // Membatalkan transaksi jika terjadi kesalahan.
            if (
                $transaksiDimulai
                && $this->connection->inTransaction()
            ) {
                try {
                    $rollbackBerhasil =
                        $this->connection->rollBack();

                } catch (Throwable $rollbackError) {
                    error_log(
                        'Rollback pembayaran gagal: '
                        . $rollbackError->getMessage()
                    );
                }
            }

            // Membersihkan file apabila pembayaran
            // dipastikan belum tersimpan.
            if (
                $namaFile !== null
                && (!$commitDicoba || $rollbackBerhasil)
            ) {
                if (!$this->uploadService->hapus($namaFile)) {
                    error_log(
                        'File bukti transfer gagal dibersihkan.'
                    );
                }
            }

            // Menangani kesalahan unggah file.
            if ($e instanceof InvalidArgumentException) {
                return [
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => [
                        'bukti_transfer' => $e->getMessage()
                    ]
                ];
            }

            // Menangani kesalahan proses bisnis.
            if ($e instanceof DomainException) {
                return [
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => []
                ];
            }

            error_log(
                'Gagal menyimpan pembayaran: '
                . $e->getMessage()
            );

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan pembayaran.',
                'errors' => []
            ];
        }
    }
        /**
     * Mengambil riwayat pembayaran
     * milik pelanggan.
     */
    public function getRiwayatPembayaran(
        int $idPenyewaan,
        int $idPelanggan
    ): array {
        if (
            $idPenyewaan <= 0
            || !$this->validasiPelanggan($idPelanggan)
        ) {
            return [];
        }

        // Memeriksa kepemilikan transaksi.
        $penyewaan = $this->penyewaanModel
            ->getDetailById(
                $idPenyewaan,
                $idPelanggan
            );

        if ($penyewaan === null) {
            return [];
        }

        return $this->pembayaranModel
            ->getByPenyewaan($idPenyewaan);
    }
    /**
     * Mengambil file bukti transfer
     * milik pelanggan yang sedang login.
     */
    public function getBuktiTransfer(
        int $idPembayaran,
        int $idPelanggan
    ): ?array {
        if (
            $idPembayaran <= 0
            || !$this->validasiPelanggan($idPelanggan)
        ) {
            return null;
        }

        // Memeriksa kepemilikan pembayaran.
        $pembayaran = $this->pembayaranModel
            ->getDetailById(
                $idPembayaran,
                $idPelanggan
            );

        if ($pembayaran === null) {
            return null;
        }

        // Mengambil lokasi file privat.
        $path = $this->uploadService
            ->getPath(
                $pembayaran['lokasi_bukti_transfer']
            );

        if ($path === null) {
            return null;
        }

        // Menentukan tipe MIME file.
        $extension = strtolower(
            pathinfo($path, PATHINFO_EXTENSION)
        );

        $mime = match ($extension) {
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => null
        };

        if ($mime === null) {
            return null;
        }

        return [
            'path' => $path,
            'mime' => $mime,
            'nama_file' =>
                'bukti-transfer-'
                . $idPembayaran
                . '.'
                . $extension
        ];
    }
    /**
     * Mengubah total nominal denda menjadi
     * satuan terkecil tanpa floating point.
     */
    private function nominalDendaKeSen(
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
     * Mengubah satuan terkecil menjadi
     * nominal pembayaran berbentuk desimal.
     */
    private function formatNominalDenda(
        int $nominalSen
    ): string {
        return intdiv($nominalSen, 100)
            . '.'
            . str_pad(
                (string) ($nominalSen % 100),
                2,
                '0',
                STR_PAD_LEFT
            );
    }
    /**
     * Menghitung total tagihan, pembayaran
     * terverifikasi, dan sisa tagihan denda.
     */
    private function getRingkasanTagihanDenda(
        int $idPenyewaan
    ): array {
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

        // Mengubah nominal untuk perhitungan.
        $tagihanSen = $this->nominalDendaKeSen(
            $totalTagihan
        );

        $dibayarSen = $this->nominalDendaKeSen(
            $totalDibayar
        );

        if (
            $tagihanSen === null
            || $dibayarSen === null
        ) {
            throw new RuntimeException(
                'Nominal tagihan denda tidak valid.'
            );
        }

        // Menghitung sisa tagihan.
        $sisaSen = max(
            0,
            $tagihanSen - $dibayarSen
        );

        return [
            'total_tagihan' =>
                $this->formatNominalDenda(
                    $tagihanSen
                ),

            'total_dibayar' =>
                $this->formatNominalDenda(
                    $dibayarSen
                ),

            'sisa_tagihan' =>
                $this->formatNominalDenda(
                    $sisaSen
                )
        ];
    }
    /**
     * Mengambil daftar tagihan denda
     * berdasarkan kepemilikan pelanggan.
     */
    public function getDaftarDendaPelanggan(
        int $idPelanggan
    ): array {
        // Memvalidasi akun pelanggan.
        if (!$this->validasiPelanggan(
            $idPelanggan
        )) {
            return [];
        }

        // Mengambil daftar transaksi dengan denda.
        $daftarDenda = $this->dendaModel
            ->getDaftarDendaPelanggan(
                $idPelanggan
            );

        // Melengkapi informasi pembayaran.
        foreach ($daftarDenda as &$item) {

            $idPenyewaan = (int)
                $item['id_penyewaan'];

            $ringkasan = $this
                ->getRingkasanTagihanDenda(
                    $idPenyewaan
                );

            $pembayaranMenunggu =
                $this->pembayaranModel
                    ->getPembayaranMenunggu(
                        $idPenyewaan,
                        'Denda'
                    );

            $item['total_tagihan_denda'] =
                $ringkasan['total_tagihan'];

            $item['total_dibayar'] =
                $ringkasan['total_dibayar'];

            $item['sisa_tagihan'] =
                $ringkasan['sisa_tagihan'];

            // Menentukan status informasi tagihan.
            if ($pembayaranMenunggu !== null) {

                $item['status_tagihan'] =
                    'Menunggu Verifikasi';

            } elseif (
                $ringkasan['total_tagihan']
                === '0.00'
            ) {

                $item['status_tagihan'] =
                    'Tidak Ada Tagihan';

            } elseif (
                $ringkasan['sisa_tagihan']
                === '0.00'
            ) {

                $item['status_tagihan'] =
                    'Lunas';

            } else {

                $item['status_tagihan'] =
                    'Belum Lunas';
            }
        }

        unset($item);

        return $daftarDenda;
    }
    /**
     * Mengambil rincian denda, riwayat pembayaran,
     * dan kelayakan unggah bukti pembayaran denda.
     */
    public function getInformasiPembayaranDenda(
        int $idPenyewaan,
        int $idPelanggan
    ): ?array {
        // Memvalidasi identitas pelanggan.
        if (
            $idPenyewaan <= 0

            || !$this->validasiPelanggan(
                $idPelanggan
            )
        ) {
            return null;
        }

        // Memastikan kepemilikan transaksi.
        $penyewaan = $this->penyewaanModel
            ->getDetailById(
                $idPenyewaan,
                $idPelanggan
            );

        if ($penyewaan === null) {
            return null;
        }

        // Mengambil rincian denda pelanggan.
        $daftarDenda = $this->dendaModel
            ->getDendaByPenyewaan(
                $idPenyewaan,
                $idPelanggan
            );

        // Mengambil ringkasan tagihan.
        $ringkasan = $this
            ->getRingkasanTagihanDenda(
                $idPenyewaan
            );

        // Mengambil pembayaran yang menunggu verifikasi.
        $pembayaranMenunggu =
            $this->pembayaranModel
                ->getPembayaranMenunggu(
                    $idPenyewaan,
                    'Denda'
                );

        // Mengambil riwayat pembayaran denda.
        $riwayatPembayaran = $this->pembayaranModel
            ->getByPenyewaan(
                $idPenyewaan,
                'Denda'
            );

        $bolehUnggah = false;
        $pesan = '';

        // Memeriksa kelayakan pembayaran denda.
        if ($pembayaranMenunggu !== null) {

            $pesan =
                'Pembayaran denda sedang menunggu verifikasi.';

        } elseif (
            $ringkasan['total_tagihan']
            === '0.00'
        ) {

            $pesan =
                'Tidak ada tagihan denda yang harus dibayar.';

        } elseif (
            $ringkasan['sisa_tagihan']
            === '0.00'
        ) {

            $pesan =
                'Seluruh tagihan denda yang telah '
                . 'disetujui sudah dibayar.';

        } elseif (!in_array(
            $penyewaan['status_penyewaan'],
            ['Aktif', 'Dikembalikan'],
            true
        )) {

            $pesan =
                'Status penyewaan tidak memungkinkan '
                . 'pembayaran denda.';

        } elseif (
            $this->normalisasiNominal(
                $ringkasan['sisa_tagihan']
            ) === null
        ) {

            $pesan =
                'Nominal tagihan melebihi kapasitas pembayaran. '
                . 'Silakan hubungi petugas.';

        } else {

            $bolehUnggah = true;

            $pesan =
                'Silakan unggah bukti pembayaran denda.';
        }

        // Mengembalikan informasi pembayaran denda.
        return [
            'penyewaan' => $penyewaan,

            'daftar_denda' => $daftarDenda,

            'total_tagihan' =>
                $ringkasan['total_tagihan'],

            'total_dibayar' =>
                $ringkasan['total_dibayar'],

            'sisa_tagihan' =>
                $ringkasan['sisa_tagihan'],

            'pembayaran_menunggu' =>
                $pembayaranMenunggu,

            'riwayat_pembayaran' =>
                $riwayatPembayaran,

            'boleh_unggah' => $bolehUnggah,

            'pesan' => $pesan
        ];
    }
    /**
     * Memvalidasi dan menyimpan bukti
     * pembayaran denda pelanggan.
     */
    public function unggahBuktiPembayaranDenda(
        int $idPenyewaan,
        int $idPelanggan,
        string $namaPengirim,
        ?string $bankPengirim,
        string $jumlahPembayaran,
        string $tanggalTransfer,
        array $file
    ): array {
        // Normalisasi informasi pembayaran.
        $namaPengirim = trim($namaPengirim);

        $bankPengirim = trim($bankPengirim ?? '');

        $jumlahPembayaran = trim(
            $jumlahPembayaran
        );

        $tanggalTransfer = trim(
            $tanggalTransfer
        );

        // Memvalidasi data pembayaran.
        $errors = $this->validasiDataPembayaran(
            $namaPengirim,
            $bankPengirim,
            $jumlahPembayaran,
            $tanggalTransfer
        );

        if (!empty($errors)) {
            return [
                'success' => false,
                'message' =>
                    'Periksa kembali data pembayaran denda.',
                'errors' => $errors
            ];
        }

        // Normalisasi nominal dan tanggal transfer.
        $nominal = $this->normalisasiNominal(
            $jumlahPembayaran
        );

        $tanggal = $this->normalisasiTanggalTransfer(
            $tanggalTransfer
        );

        $namaFile = null;
        $transaksiDimulai = false;
        $commitDicoba = false;

        try {
            // Memvalidasi identitas pelanggan.
            if (!$this->validasiPelanggan(
                $idPelanggan
            )) {
                throw new DomainException(
                    'Akun pelanggan tidak valid atau tidak aktif.'
                );
            }

            // Memvalidasi ID penyewaan.
            if ($idPenyewaan <= 0) {
                throw new DomainException(
                    'ID penyewaan tidak valid.'
                );
            }

            // Memastikan transaksi database tersendiri.
            if ($this->connection->inTransaction()) {
                throw new LogicException(
                    'Pembayaran denda memerlukan '
                    . 'transaksi database tersendiri.'
                );
            }

            // Memulai transaksi database.
            if (!$this->connection->beginTransaction()) {
                throw new RuntimeException(
                    'Transaksi pembayaran gagal dimulai.'
                );
            }

            $transaksiDimulai = true;

            // Mengunci transaksi penyewaan.
            $penyewaan = $this->penyewaanModel
                ->lockPenyewaan(
                    $idPenyewaan
                );

            // Memastikan kepemilikan transaksi.
            if (
                $penyewaan === null

                || (int) $penyewaan['id_pelanggan']
                    !== $idPelanggan
            ) {
                throw new DomainException(
                    'Penyewaan tidak ditemukan.'
                );
            }

            // Memeriksa status penyewaan.
            if (!in_array(
                $penyewaan['status_penyewaan'],
                ['Aktif', 'Dikembalikan'],
                true
            )) {
                throw new DomainException(
                    'Status penyewaan tidak memungkinkan '
                    . 'pembayaran denda.'
                );
            }

            // Mencegah pembayaran ganda.
            $pembayaranMenunggu =
                $this->pembayaranModel
                    ->getPembayaranMenunggu(
                        $idPenyewaan,
                        'Denda',
                        true
                    );

            if ($pembayaranMenunggu !== null) {
                throw new DomainException(
                    'Sudah terdapat pembayaran denda '
                    . 'yang menunggu verifikasi.'
                );
            }

            // Memeriksa kembali status akun pelanggan.
            if (!$this->validasiPelanggan(
                $idPelanggan
            )) {
                throw new DomainException(
                    'Akun pelanggan tidak lagi aktif.'
                );
            }

            // Menghitung ulang tagihan denda
            // setelah transaksi dikunci.
            $ringkasan = $this
                ->getRingkasanTagihanDenda(
                    $idPenyewaan
                );

            $sisaTagihan = $this->normalisasiNominal(
                $ringkasan['sisa_tagihan']
            );

            // Memastikan terdapat tagihan yang valid.
            if (
                $sisaTagihan === null
                || $sisaTagihan === '0.00'
            ) {
                throw new DomainException(
                    'Tidak terdapat sisa tagihan '
                    . 'denda yang dapat dibayarkan.'
                );
            }

            // Memastikan nominal sesuai sisa tagihan.
            if ($nominal !== $sisaTagihan) {
                throw new DomainException(
                    'Nominal pembayaran harus sesuai '
                    . 'dengan sisa tagihan denda.'
                );
            }

            if (
                $nominal === null
                || $tanggal === null
            ) {
                throw new DomainException(
                    'Informasi pembayaran tidak valid.'
                );
            }

            // Memvalidasi dan menyimpan bukti transfer.
            $namaFile = $this->uploadService
                ->simpan(
                    $file
                );

            // Menyimpan pembayaran denda.
            $idPembayaran = $this->pembayaranModel
                ->createPembayaran(
                    $idPenyewaan,
                    $idPelanggan,
                    'Denda',
                    $nominal,
                    $namaPengirim,
                    $bankPengirim === ''
                        ? null
                        : $bankPengirim,
                    $namaFile,
                    $tanggal
                );

            if ($idPembayaran <= 0) {
                throw new RuntimeException(
                    'Pembayaran denda gagal disimpan.'
                );
            }

            // Menyelesaikan transaksi database.
            $commitDicoba = true;

            if (!$this->connection->commit()) {
                throw new RuntimeException(
                    'Commit pembayaran denda gagal.'
                );
            }

            return [
                'success' => true,

                'message' =>
                    'Bukti pembayaran denda berhasil '
                    . 'diunggah dan menunggu verifikasi.',

                'errors' => [],

                'id_pembayaran' => $idPembayaran
            ];

        } catch (Throwable $e) {

            $rollbackBerhasil = false;

            // Membatalkan transaksi jika gagal.
            if (
                $transaksiDimulai
                && $this->connection->inTransaction()
            ) {
                try {

                    $rollbackBerhasil =
                        $this->connection->rollBack();

                } catch (Throwable $rollbackError) {

                    error_log(
                        'Rollback pembayaran denda gagal: '
                        . $rollbackError->getMessage()
                    );
                }
            }

            // Membersihkan bukti transfer apabila
            // pembayaran dipastikan belum tersimpan.
            if (
                $namaFile !== null

                && (
                    !$commitDicoba
                    || $rollbackBerhasil
                )
            ) {
                try {

                    if (!$this->uploadService->hapus(
                        $namaFile
                    )) {
                        error_log(
                            'Bukti pembayaran denda '
                            . 'gagal dibersihkan.'
                        );
                    }

                } catch (Throwable $cleanupError) {

                    error_log(
                        'Gagal membersihkan bukti denda: '
                        . $cleanupError->getMessage()
                    );
                }
            }

            // Menangani kesalahan unggah file.
            if ($e instanceof InvalidArgumentException) {
                return [
                    'success' => false,

                    'message' => $e->getMessage(),

                    'errors' => [
                        'bukti_transfer' =>
                            $e->getMessage()
                    ]
                ];
            }

            // Menangani kesalahan proses bisnis.
            if ($e instanceof DomainException) {
                return [
                    'success' => false,

                    'message' => $e->getMessage(),

                    'errors' => []
                ];
            }

            error_log(
                'Gagal menyimpan pembayaran denda: '
                . $e->getMessage()
            );

            return [
                'success' => false,

                'message' =>
                    'Terjadi kesalahan saat menyimpan '
                    . 'pembayaran denda.',

                'errors' => []
            ];
        }
    }
}