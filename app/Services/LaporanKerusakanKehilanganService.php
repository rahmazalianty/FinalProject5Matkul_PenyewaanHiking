<?php

declare(strict_types=1);

require_once __DIR__
    . '/../Models/LaporanKerusakanKehilangan.php';

require_once __DIR__
    . '/../Models/Pengguna.php';

require_once __DIR__
    . '/PemeriksaanPhotoUploadService.php';

require_once __DIR__
    . '/../Models/Penyewaan.php';

class LaporanKerusakanKehilanganService
{
    private PDO $connection;

    private LaporanKerusakanKehilangan $laporanModel;

    private Pengguna $penggunaModel;

    private PemeriksaanPhotoUploadService $uploadService;

    private Penyewaan $penyewaanModel;

    /**
     * Inisialisasi koneksi database,
     * Model, dan Service unggahan foto.
     */
    public function __construct(PDO $connection)
    {
        $this->connection = $connection;

        $this->laporanModel =
            new LaporanKerusakanKehilangan(
                $connection
            );

        $this->penggunaModel =
            new Pengguna(
                $connection
            );

        $this->penyewaanModel =
            new Penyewaan(
                $connection
            );

        $this->uploadService =
            new PemeriksaanPhotoUploadService();
    }

    /**
     * Memastikan pengguna memiliki peran
     * yang sesuai dan akun masih aktif.
     */
    private function validasiPeran(
        int $idPengguna,
        string $namaPeran
    ): bool {
        if ($idPengguna <= 0) {
            return false;
        }

        $pengguna = $this->penggunaModel
            ->getDetailById(
                $idPengguna
            );

        if ($pengguna === null) {
            return false;
        }

        return
            $pengguna['nama_peran'] === $namaPeran

            && (int) $pengguna['status_aktif'] === 1;
    }

    /**
     * Membentuk respons kegagalan.
     */
    private function hasilGagal(
        string $message,
        array $errors = []
    ): array {
        return [
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ];
    }

    /**
     * Membentuk respons keberhasilan.
     */
    private function hasilBerhasil(
        string $message,
        ?int $idLaporan = null
    ): array {
        return [
            'success' => true,
            'message' => $message,
            'errors' => [],
            'id_laporan' => $idLaporan
        ];
    }
    /**
     * Mengambil daftar unit yang dapat
     * dibuatkan laporan kejadian.
     */
    public function getKandidatLaporan(
        string $keyword = ''
    ): array {
        $keyword = mb_substr(
            trim($keyword),
            0,
            150
        );

        return $this->laporanModel
            ->getKandidatLaporan(
                $keyword
            );
    }
    /**
     * Menentukan jenis laporan berdasarkan
     * hasil pengembalian unit.
     */
    private function tentukanJenisLaporan(
        array $detail
    ): ?string {
        // Memastikan transaksi masih dapat
        // ditindaklanjuti.
        if (!in_array(
            $detail['status_penyewaan'],
            ['Aktif', 'Dikembalikan'],
            true
        )) {
            return null;
        }

        // Menentukan laporan kehilangan.
        if (
            $detail['status_pengembalian']
            === 'Hilang'

            && $detail['status_alokasi']
                === 'Hilang'
        ) {
            return 'Kehilangan';
        }

        // Menentukan laporan kerusakan.
        if (
            $detail['status_pengembalian']
            === 'Dikembalikan'

            && $detail['status_alokasi']
                === 'Dikembalikan'

            && in_array(
                $detail['kondisi_setelah'],
                ['Rusak Ringan', 'Rusak Berat'],
                true
            )
        ) {
            return 'Kerusakan';
        }

        return null;
    }
    /**
     * Mengambil detail unit sebagai dasar
     * pembuatan laporan baru.
     */
    public function getDetailKandidat(
        int $idDetailPengembalian
    ): ?array {
        if ($idDetailPengembalian <= 0) {
            return null;
        }

        $detail = $this->laporanModel
            ->getDetailPengembalian(
                $idDetailPengembalian
            );

        if ($detail === null) {
            return null;
        }

        $jenisLaporan =
            $this->tentukanJenisLaporan(
                $detail
            );

        if ($jenisLaporan === null) {
            return null;
        }

        // Memeriksa keberadaan laporan sebelumnya.
        if (
            $this->laporanModel->laporanExists(
                $idDetailPengembalian,
                $jenisLaporan
            )
        ) {
            return null;
        }

        $detail['jenis_laporan'] =
            $jenisLaporan;

        return $detail;
    }
    /**
     * Mengambil daftar laporan berdasarkan
     * pencarian, jenis, dan status.
     */
    public function getDaftarLaporan(
        string $keyword = '',
        ?string $jenisLaporan = null,
        ?string $statusLaporan = null,
        ?int $idPetugasPelapor = null
    ): array {
        $keyword = mb_substr(
            trim($keyword),
            0,
            150
        );

        // Memvalidasi filter jenis laporan.
        if (!in_array(
            $jenisLaporan,
            ['Kerusakan', 'Kehilangan'],
            true
        )) {
            $jenisLaporan = null;
        }

        // Memvalidasi filter status laporan.
        if (!in_array(
            $statusLaporan,
            [
                'Menunggu Verifikasi',
                'Perlu Revisi',
                'Terverifikasi',
                'Ditolak'
            ],
            true
        )) {
            $statusLaporan = null;
        }

        if (
            $idPetugasPelapor !== null
            && $idPetugasPelapor <= 0
        ) {
            return [];
        }

        return $this->laporanModel
            ->getDaftarLaporan(
                $keyword,
                $jenisLaporan,
                $statusLaporan,
                $idPetugasPelapor
            );
    }
    /**
     * Mengambil informasi lengkap laporan.
     */
    public function getDetailLaporan(
        int $idLaporan,
        ?int $idPetugasPelapor = null
    ): ?array {
        if ($idLaporan <= 0) {
            return null;
        }

        if (
            $idPetugasPelapor !== null
            && $idPetugasPelapor <= 0
        ) {
            return null;
        }

        return $this->laporanModel
            ->getDetailById(
                $idLaporan,
                $idPetugasPelapor
            );
    }
    /**
     * Mengambil statistik laporan kerusakan
     * dan kehilangan.
     */
    public function getStatistik(
        ?int $idPetugasPelapor = null
    ): array {
        return $this->laporanModel
            ->getStatistik(
                $idPetugasPelapor
            );
    }
    /**
     * Memvalidasi deskripsi kejadian.
     */
    private function validasiDeskripsi(
        string $deskripsi
    ): array {
        $errors = [];

        $deskripsi = trim($deskripsi);

        if ($deskripsi === '') {
            $errors['deskripsi'] =
                'Deskripsi kejadian wajib diisi.';

        } elseif (
            mb_strlen($deskripsi) < 10

            || mb_strlen($deskripsi) > 2000
        ) {
            $errors['deskripsi'] =
                'Deskripsi harus terdiri dari '
                . '10 sampai 2000 karakter.';
        }

        return $errors;
    }
    /**
     * Menyimpan foto bukti laporan
     * apabila petugas mengunggahnya.
     */
    private function simpanFotoBukti(
        array $file
    ): ?string {
        // Foto bukti bersifat opsional.
        if (
            empty($file)

            || ($file['error'] ?? null)
                === UPLOAD_ERR_NO_FILE
        ) {
            return null;
        }

        return $this->uploadService
            ->simpan(
                $file
            );
    }
    /**
     * Membersihkan foto laporan apabila
     * transaksi database gagal disimpan.
     */
    private function bersihkanFoto(
        ?string $namaFile
    ): void {
        if ($namaFile === null) {
            return;
        }

        try {
            if (
                !$this->uploadService
                    ->hapus($namaFile)
            ) {
                error_log(
                    'Foto bukti laporan gagal dibersihkan: '
                    . $namaFile
                );
            }

        } catch (Throwable $e) {

            error_log(
                'Gagal membersihkan foto laporan: '
                . $e->getMessage()
            );
        }
    }
    /**
     * Memvalidasi dan menyimpan laporan
     * kerusakan atau kehilangan.
     */
    public function buatLaporan(
        int $idDetailPengembalian,
        int $idPetugas,
        string $deskripsi,
        array $file = []
    ): array {
        // Memvalidasi ID detail pengembalian.
        if ($idDetailPengembalian <= 0) {
            return $this->hasilGagal(
                'Detail pengembalian tidak valid.'
            );
        }

        // Memastikan Service mengelola
        // transaksi database sendiri.
        if ($this->connection->inTransaction()) {
            return $this->hasilGagal(
                'Proses pembuatan laporan tidak dapat dijalankan.'
            );
        }

        // Normalisasi deskripsi.
        $deskripsi = trim($deskripsi);

        $errors = $this->validasiDeskripsi(
            $deskripsi
        );

        if (!empty($errors)) {
            return $this->hasilGagal(
                'Periksa kembali data laporan.',
                $errors
            );
        }

        // Menyimpan nama foto baru apabila tersedia.
        $lokasiBukti = null;

        try {
            // Memvalidasi kewenangan petugas.
            if (!$this->validasiPeran(
                $idPetugas,
                'Petugas Gudang'
            )) {
                return $this->hasilGagal(
                    'Pengguna tidak memiliki hak membuat laporan.'
                );
            }

            // Mengambil informasi awal pengembalian.
            $detail = $this->laporanModel
                ->getDetailPengembalian(
                    $idDetailPengembalian
                );

            if ($detail === null) {
                return $this->hasilGagal(
                    'Detail pengembalian tidak ditemukan.'
                );
            }

            $idPenyewaan = (int) (
                $detail['id_penyewaan']
            );

            // Memulai transaksi database.
            $this->connection->beginTransaction();

            // Mengunci transaksi penyewaan.
            $penyewaan = $this->penyewaanModel
                ->lockPenyewaan(
                    $idPenyewaan
                );

            if (
                $penyewaan === null

                || !in_array(
                    $penyewaan['status_penyewaan'],
                    ['Aktif', 'Dikembalikan'],
                    true
                )
            ) {
                throw new DomainException(
                    'Status penyewaan tidak memungkinkan '
                    . 'pembuatan laporan.'
                );
            }

            // Mengunci detail pengembalian.
            $terkunci = $this->laporanModel
                ->lockDetailPengembalian(
                    $idDetailPengembalian
                );

            if (!$terkunci) {
                throw new DomainException(
                    'Detail pengembalian tidak ditemukan.'
                );
            }

            // Memeriksa ulang data setelah penguncian.
            $detail = $this->laporanModel
                ->getDetailPengembalian(
                    $idDetailPengembalian
                );

            if (
                $detail === null

                || (int) $detail['id_penyewaan']
                    !== $idPenyewaan
            ) {
                throw new DomainException(
                    'Detail pengembalian tidak valid.'
                );
            }

            // Menentukan jenis laporan secara otomatis.
            $jenisLaporan =
                $this->tentukanJenisLaporan(
                    $detail
                );

            if ($jenisLaporan === null) {
                throw new DomainException(
                    'Unit tidak memenuhi syarat pembuatan laporan.'
                );
            }

            // Mencegah laporan duplikat.
            if (
                $this->laporanModel->laporanExists(
                    $idDetailPengembalian,
                    $jenisLaporan
                )
            ) {
                throw new DomainException(
                    'Laporan untuk unit tersebut sudah tersedia.'
                );
            }

            // Menyimpan foto bukti jika tersedia.
            try {
                $lokasiBukti =
                    $this->simpanFotoBukti(
                        $file
                    );

            } catch (InvalidArgumentException $e) {

                $this->connection->rollBack();

                return $this->hasilGagal(
                    'Foto bukti laporan tidak valid.',
                    [
                        'bukti' => $e->getMessage()
                    ]
                );
            }

            // Menyimpan laporan baru.
            $idLaporan = $this->laporanModel
                ->createLaporan(
                    $idDetailPengembalian,
                    $idPetugas,
                    $jenisLaporan,
                    $deskripsi,
                    $lokasiBukti
                );

            if ($idLaporan <= 0) {
                throw new RuntimeException(
                    'Laporan gagal disimpan.'
                );
            }

            // Menyimpan seluruh perubahan database.
            $this->connection->commit();

            return $this->hasilBerhasil(
                'Laporan berhasil dibuat dan '
                . 'menunggu verifikasi Admin.',
                $idLaporan
            );

        } catch (DomainException $e) {

            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            $this->bersihkanFoto(
                $lokasiBukti
            );

            return $this->hasilGagal(
                $e->getMessage()
            );

        } catch (PDOException $e) {

            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            $this->bersihkanFoto(
                $lokasiBukti
            );

            // Menangani laporan duplikat.
            if (
                (int) ($e->errorInfo[1] ?? 0)
                === 1062
            ) {
                return $this->hasilGagal(
                    'Laporan untuk unit tersebut sudah tersedia.'
                );
            }

            error_log(
                'Gagal menyimpan laporan. SQLSTATE: '
                . $e->getCode()
            );

            return $this->hasilGagal(
                'Terjadi kesalahan saat menyimpan laporan.'
            );

        } catch (Throwable $e) {

            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            $this->bersihkanFoto(
                $lokasiBukti
            );

            error_log(
                'Gagal membuat laporan: '
                . $e->getMessage()
            );

            return $this->hasilGagal(
                'Terjadi kesalahan saat membuat laporan.'
            );
        }
    }
        /**
     * Memperbaiki laporan yang memerlukan revisi
     * dan mengajukannya kembali kepada Admin.
     */
    public function revisiLaporan(
        int $idLaporan,
        int $idPetugas,
        string $deskripsi,
        array $file = []
    ): array {
        if ($idLaporan <= 0) {
            return $this->hasilGagal(
                'ID laporan tidak valid.'
            );
        }

        if ($this->connection->inTransaction()) {
            return $this->hasilGagal(
                'Proses revisi tidak dapat dijalankan.'
            );
        }

        // Memvalidasi deskripsi laporan.
        $deskripsi = trim($deskripsi);

        $errors = $this->validasiDeskripsi(
            $deskripsi
        );

        if (!empty($errors)) {
            return $this->hasilGagal(
                'Periksa kembali data laporan.',
                $errors
            );
        }

        $lokasiBuktiBaru = null;

        try {
            // Memastikan pengguna merupakan
            // Petugas Gudang yang aktif.
            if (!$this->validasiPeran(
                $idPetugas,
                'Petugas Gudang'
            )) {
                return $this->hasilGagal(
                    'Pengguna tidak memiliki hak merevisi laporan.'
                );
            }

            // Mengambil informasi awal laporan.
            $laporan = $this->laporanModel
                ->getDetailById(
                    $idLaporan,
                    $idPetugas
                );

            if ($laporan === null) {
                return $this->hasilGagal(
                    'Laporan tidak ditemukan.'
                );
            }

            $idPenyewaan = (int) (
                $laporan['id_penyewaan']
            );

            // Memulai transaksi database.
            $this->connection->beginTransaction();

            // Mengunci transaksi penyewaan.
            $penyewaan = $this->penyewaanModel
                ->lockPenyewaan(
                    $idPenyewaan
                );

            if (
                $penyewaan === null

                || !in_array(
                    $penyewaan['status_penyewaan'],
                    ['Aktif', 'Dikembalikan'],
                    true
                )
            ) {
                throw new DomainException(
                    'Status penyewaan tidak memungkinkan '
                    . 'revisi laporan.'
                );
            }

            // Mengunci laporan yang akan direvisi.
            $laporan = $this->laporanModel
                ->lockLaporan(
                    $idLaporan
                );

            // Memeriksa kepemilikan laporan.
            if (
                $laporan === null

                || (int) $laporan['id_petugas_pelapor']
                    !== $idPetugas
            ) {
                throw new DomainException(
                    'Laporan tidak ditemukan.'
                );
            }

            // Memastikan laporan memerlukan revisi.
            if (
                $laporan['status_laporan']
                !== 'Perlu Revisi'
            ) {
                throw new DomainException(
                    'Hanya laporan berstatus Perlu Revisi '
                    . 'yang dapat diperbaiki.'
                );
            }

            // Mempertahankan foto bukti sebelumnya.
            $lokasiBuktiLama =
                $laporan['lokasi_bukti'];

            // Menyimpan foto baru apabila tersedia.
            try {
                $lokasiBuktiBaru =
                    $this->simpanFotoBukti(
                        $file
                    );

            } catch (InvalidArgumentException $e) {

                $this->connection->rollBack();

                return $this->hasilGagal(
                    'Foto bukti laporan tidak valid.',
                    [
                        'bukti' => $e->getMessage()
                    ]
                );
            }

            // Menggunakan foto lama jika petugas
            // tidak mengunggah foto pengganti.
            $lokasiBukti =
                $lokasiBuktiBaru
                    ?? $lokasiBuktiLama;

            // Menyimpan revisi laporan.
            $berhasil = $this->laporanModel
                ->revisiLaporan(
                    $idLaporan,
                    $idPetugas,
                    $deskripsi,
                    $lokasiBukti
                );

            if (!$berhasil) {
                throw new RuntimeException(
                    'Revisi laporan gagal disimpan.'
                );
            }

            $this->connection->commit();

            return $this->hasilBerhasil(
                'Revisi laporan berhasil disimpan '
                . 'dan diajukan kembali kepada Admin.',
                $idLaporan
            );

        } catch (DomainException $e) {

            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            $this->bersihkanFoto(
                $lokasiBuktiBaru
            );

            return $this->hasilGagal(
                $e->getMessage()
            );

        } catch (Throwable $e) {

            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            $this->bersihkanFoto(
                $lokasiBuktiBaru
            );

            error_log(
                'Gagal merevisi laporan: '
                . $e->getMessage()
            );

            return $this->hasilGagal(
                'Terjadi kesalahan saat menyimpan revisi laporan.'
            );
        }
    }
        /**
     * Memproses keputusan Admin terhadap
     * laporan kerusakan atau kehilangan.
     */
    public function verifikasiLaporan(
        int $idLaporan,
        int $idAdmin,
        string $statusLaporan,
        ?string $catatanVerifikasi = null
    ): array {
        if ($idLaporan <= 0) {
            return $this->hasilGagal(
                'ID laporan tidak valid.'
            );
        }

        if ($this->connection->inTransaction()) {
            return $this->hasilGagal(
                'Proses verifikasi tidak dapat dijalankan.'
            );
        }

        $errors = [];

        // Normalisasi input.
        $statusLaporan = trim($statusLaporan);

        $catatanVerifikasi = trim(
            $catatanVerifikasi ?? ''
        );

        // Memvalidasi keputusan Admin.
        if (!in_array(
            $statusLaporan,
            [
                'Terverifikasi',
                'Perlu Revisi',
                'Ditolak'
            ],
            true
        )) {
            $errors['status_laporan'] =
                'Keputusan verifikasi tidak valid.';
        }

        // Catatan wajib untuk revisi atau penolakan.
        if (
            in_array(
                $statusLaporan,
                ['Perlu Revisi', 'Ditolak'],
                true
            )

            && $catatanVerifikasi === ''
        ) {
            $errors['catatan_verifikasi'] =
                'Alasan revisi atau penolakan wajib diisi.';

        } elseif (
            mb_strlen($catatanVerifikasi) > 2000
        ) {
            $errors['catatan_verifikasi'] =
                'Catatan verifikasi maksimal 2000 karakter.';
        }

        if (!empty($errors)) {
            return $this->hasilGagal(
                'Periksa kembali keputusan verifikasi.',
                $errors
            );
        }

        try {
            // Memvalidasi kewenangan Admin.
            if (!$this->validasiPeran(
                $idAdmin,
                'Admin'
            )) {
                return $this->hasilGagal(
                    'Hanya Admin yang dapat memverifikasi laporan.'
                );
            }

            // Mengambil informasi awal laporan.
            $laporan = $this->laporanModel
                ->getDetailById(
                    $idLaporan
                );

            if ($laporan === null) {
                return $this->hasilGagal(
                    'Laporan tidak ditemukan.'
                );
            }

            $idPenyewaan = (int) (
                $laporan['id_penyewaan']
            );

            // Memulai transaksi database.
            $this->connection->beginTransaction();

            // Mengunci transaksi penyewaan.
            $penyewaan = $this->penyewaanModel
                ->lockPenyewaan(
                    $idPenyewaan
                );

            if (
                $penyewaan === null

                || !in_array(
                    $penyewaan['status_penyewaan'],
                    ['Aktif', 'Dikembalikan'],
                    true
                )
            ) {
                throw new DomainException(
                    'Status penyewaan tidak memungkinkan '
                    . 'verifikasi laporan.'
                );
            }

            // Mengunci laporan.
            $laporan = $this->laporanModel
                ->lockLaporan(
                    $idLaporan
                );

            if ($laporan === null) {
                throw new DomainException(
                    'Laporan tidak ditemukan.'
                );
            }

            // Mencegah verifikasi berulang.
            if (
                $laporan['status_laporan']
                !== 'Menunggu Verifikasi'
            ) {
                throw new DomainException(
                    'Laporan tidak sedang menunggu verifikasi.'
                );
            }

            // Menyimpan keputusan Admin.
            $berhasil = $this->laporanModel
                ->verifikasiLaporan(
                    $idLaporan,
                    $idAdmin,
                    $statusLaporan,
                    $catatanVerifikasi === ''
                        ? null
                        : $catatanVerifikasi
                );

            if (!$berhasil) {
                throw new RuntimeException(
                    'Keputusan verifikasi gagal disimpan.'
                );
            }

            // Menyimpan perubahan database.
            $this->connection->commit();

            // Menentukan pesan keberhasilan.
            $pesan = match ($statusLaporan) {

                'Terverifikasi' =>
                    'Laporan berhasil diverifikasi.',

                'Perlu Revisi' =>
                    'Laporan dikembalikan kepada '
                    . 'Petugas Gudang untuk diperbaiki.',

                'Ditolak' =>
                    'Laporan berhasil ditolak.'
            };

            return $this->hasilBerhasil(
                $pesan,
                $idLaporan
            );

        } catch (DomainException $e) {

            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            return $this->hasilGagal(
                $e->getMessage()
            );

        } catch (Throwable $e) {

            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            error_log(
                'Gagal memverifikasi laporan: '
                . $e->getMessage()
            );

            return $this->hasilGagal(
                'Terjadi kesalahan saat memverifikasi laporan.'
            );
        }
    }
    /**
     * Mengambil foto bukti laporan secara aman
     * berdasarkan kewenangan pengguna.
     */
    public function getFotoBukti(
        int $idLaporan,
        int $idPengguna,
        string $jenisFoto = 'laporan'
    ): ?array {
        if (
            $idLaporan <= 0

            || $idPengguna <= 0

            || !in_array(
                $jenisFoto,
                ['laporan', 'pemeriksaan'],
                true
            )
        ) {
            return null;
        }

        // Memeriksa kewenangan pengguna.
        if ($this->validasiPeran(
            $idPengguna,
            'Admin'
        )) {
            $idPetugasPelapor = null;

        } elseif ($this->validasiPeran(
            $idPengguna,
            'Petugas Gudang'
        )) {
            $idPetugasPelapor = $idPengguna;

        } else {
            return null;
        }

        // Mengambil laporan sesuai kewenangan.
        $laporan = $this->laporanModel
            ->getDetailById(
                $idLaporan,
                $idPetugasPelapor
            );

        if ($laporan === null) {
            return null;
        }

        // Menentukan sumber foto bukti.
        if ($jenisFoto === 'pemeriksaan') {

            $detail = $this->laporanModel
                ->getDetailPengembalian(
                    (int) $laporan[
                        'id_detail_pengembalian'
                    ]
                );

            if ($detail === null) {
                return null;
            }

            $namaFile =
                $detail['foto_setelah'] ?? null;

        } else {

            $namaFile =
                $laporan['lokasi_bukti'] ?? null;
        }

        // Memastikan nama file tersedia.
        if (
            !is_string($namaFile)

            || $namaFile === ''
        ) {
            return null;
        }

        // Mengambil lokasi foto dari penyimpanan privat.
        $path = $this->uploadService
            ->getPath(
                $namaFile
            );

        if ($path === null) {
            return null;
        }

        // Memeriksa MIME type file.
        $finfo = new finfo(
            FILEINFO_MIME_TYPE
        );

        $mime = $finfo->file($path);

        if (
            !is_string($mime)

            || !in_array(
                $mime,
                [
                    'image/jpeg',
                    'image/png',
                    'image/webp'
                ],
                true
            )
        ) {
            return null;
        }

        return [
            'path' => $path,
            'mime' => $mime,
            'nama_file' => $namaFile
        ];
    }
}