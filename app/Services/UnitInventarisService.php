<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/UnitInventaris.php';
require_once __DIR__ . '/../Models/Peralatan.php';

class UnitInventarisService
{
    private UnitInventaris $unitModel;

    private Peralatan $peralatanModel;

    private const DAFTAR_KONDISI = [
        'Baik',
        'Rusak Ringan',
        'Rusak Berat'
    ];

    private const DAFTAR_STATUS = [
        'Siap',
        'Perawatan',
        'Hilang',
        'Tidak Aktif'
    ];

    public function __construct(PDO $connection)
    {
        $this->unitModel = new UnitInventaris(
            $connection
        );

        $this->peralatanModel = new Peralatan(
            $connection
        );
    }

    /**
     * Mengambil pilihan kondisi unit.
     */
    public function getDaftarKondisi(): array
    {
        return self::DAFTAR_KONDISI;
    }

    /**
     * Mengambil pilihan status operasional.
     */
    public function getDaftarStatus(): array
    {
        return self::DAFTAR_STATUS;
    }

    /**
     * Mengambil daftar unit berdasarkan
     * pencarian dan filter.
     */
    public function getDaftarUnit(
        string $keyword = '',
        ?int $idPeralatan = null,
        ?string $kondisi = null,
        ?string $status = null
    ): array {
        $keyword = trim($keyword);

        if ($idPeralatan !== null && $idPeralatan <= 0) {
            $idPeralatan = null;
        }

        if (!in_array(
            $kondisi,
            self::DAFTAR_KONDISI,
            true
        )) {
            $kondisi = null;
        }

        if (!in_array(
            $status,
            self::DAFTAR_STATUS,
            true
        )) {
            $status = null;
        }

        return $this->unitModel->getAll(
            $keyword,
            $idPeralatan,
            $kondisi,
            $status
        );
    }

    /**
     * Mengambil detail unit inventaris.
     */
    public function getDetailUnit(int $idUnit): ?array
    {
        if ($idUnit <= 0) {
            return null;
        }

        return $this->unitModel->getById($idUnit);
    }

    /**
     * Mengambil statistik inventaris.
     */
    public function getStatistik(): array
    {
        return $this->unitModel->getStatistik();
    }

    /**
     * Mengambil daftar master peralatan.
     */
    public function getDaftarPeralatan(
        bool $aktifSaja = false
    ): array {
        if ($aktifSaja) {
            return $this->peralatanModel->getAllAktif();
        }

        return $this->peralatanModel->getAll();
    }

    /**
     * Menormalisasi input teks opsional.
     */
    private function normalisasiTeks(
        ?string $value
    ): ?string {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * Memvalidasi format tanggal pengadaan.
     */
    private function tanggalValid(
        ?string $tanggal
    ): bool {
        if ($tanggal === null) {
            return true;
        }

        if (!preg_match(
            '/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/',
            $tanggal
        )) {
            return false;
        }

        $bagian = explode('-', $tanggal);

        $tahun = (int) $bagian[0];
        $bulan = (int) $bagian[1];
        $hari = (int) $bagian[2];

        if ($tahun < 1000 || $tahun > 9999) {
            return false;
        }

        if (!checkdate($bulan, $hari, $tahun)) {
            return false;
        }

        // Tanggal pengadaan tidak boleh di masa depan.
        return $tanggal <= date('Y-m-d');
    }

    /**
     * Memvalidasi informasi administratif unit.
     */
    private function validasiInformasiUnit(
        string $kodeUnit,
        ?string $tanggalPengadaan,
        ?string $catatan,
        ?int $idUnit = null
    ): array {
        $errors = [];

        // Validasi kode unit.
        if ($kodeUnit === '') {

            $errors['kode_unit'] =
                'Kode unit wajib diisi.';

        } elseif (!preg_match(
            '/\A[A-Z0-9-]{3,50}\z/',
            $kodeUnit
        )) {

            $errors['kode_unit'] =
                'Kode unit harus terdiri dari 3 sampai '
                . '50 karakter berupa huruf, angka, '
                . 'atau tanda hubung.';

        } elseif ($this->unitModel->kodeExists(
            $kodeUnit,
            $idUnit
        )) {

            $errors['kode_unit'] =
                'Kode unit sudah digunakan.';
        }

        // Validasi tanggal pengadaan.
        if (!$this->tanggalValid(
            $tanggalPengadaan
        )) {

            $errors['tanggal_pengadaan'] =
                'Tanggal pengadaan tidak valid '
                . 'atau melebihi tanggal hari ini.';
        }

        // Validasi catatan.
        if (
            $catatan !== null
            && mb_strlen($catatan) > 1000
        ) {

            $errors['catatan'] =
                'Catatan maksimal 1000 karakter.';
        }

        return $errors;
    }

    /**
     * Memvalidasi kondisi dan status operasional.
     */
    private function validasiKondisiStatus(
        string $kondisi,
        string $status
    ): array {
        $errors = [];

        if (!in_array(
            $kondisi,
            self::DAFTAR_KONDISI,
            true
        )) {

            $errors['kondisi_unit'] =
                'Kondisi unit tidak valid.';
        }

        if (!in_array(
            $status,
            self::DAFTAR_STATUS,
            true
        )) {

            $errors['status_operasional'] =
                'Status operasional tidak valid.';
        }

        if (
            $kondisi === 'Rusak Berat'
            && $status === 'Siap'
        ) {

            $errors['status_operasional'] =
                'Unit dengan kondisi Rusak Berat '
                . 'tidak boleh berstatus Siap.';
        }

        return $errors;
    }

    /**
     * Menambahkan unit inventaris baru.
     */
    public function tambahUnit(
        int $idPeralatan,
        string $kodeUnit,
        string $kondisi,
        string $status,
        ?string $tanggalPengadaan = null,
        ?string $catatan = null
    ): array {
        $kodeUnit = strtoupper(trim($kodeUnit));

        $kondisi = trim($kondisi);

        $status = trim($status);

        $tanggalPengadaan =
            $this->normalisasiTeks(
                $tanggalPengadaan
            );

        $catatan = $this->normalisasiTeks(
            $catatan
        );

        try {

            $errors = array_merge(

                $this->validasiInformasiUnit(
                    $kodeUnit,
                    $tanggalPengadaan,
                    $catatan
                ),

                $this->validasiKondisiStatus(
                    $kondisi,
                    $status
                )
            );

            $peralatan = $idPeralatan > 0
                ? $this->peralatanModel
                    ->getDetailById($idPeralatan)
                : null;

            if ($peralatan === null) {

                $errors['id_peralatan'] =
                    'Peralatan wajib dipilih.';

            } elseif (
                (int) $peralatan['status_aktif'] !== 1
                || (int) $peralatan['status_kategori'] !== 1
            ) {

                $errors['id_peralatan'] =
                    'Peralatan dan kategori harus aktif.';
            }

            if (!empty($errors)) {

                return $this->gagal(
                    'Mohon periksa kembali data unit.',
                    $errors
                );
            }

            $berhasil = $this->unitModel->create(
                $idPeralatan,
                $kodeUnit,
                $kondisi,
                $status,
                $tanggalPengadaan,
                $catatan
            );

            if (!$berhasil) {

                return $this->gagal(
                    'Unit gagal ditambahkan. '
                    . 'Periksa kembali status peralatan.'
                );
            }

            return $this->berhasil(
                'Unit inventaris berhasil ditambahkan.'
            );

        } catch (PDOException $e) {

            return $this->handleDatabaseError($e);
        }
    }

    /**
     * Mengubah informasi administratif unit.
     */
    public function editUnit(
        int $idUnit,
        string $kodeUnit,
        ?string $tanggalPengadaan = null,
        ?string $catatan = null
    ): array {
        $kodeUnit = strtoupper(trim($kodeUnit));

        $tanggalPengadaan =
            $this->normalisasiTeks(
                $tanggalPengadaan
            );

        $catatan = $this->normalisasiTeks(
            $catatan
        );

        try {

            $unit = $this->getDetailUnit($idUnit);

            if ($unit === null) {

                return $this->gagal(
                    'Unit inventaris tidak ditemukan.'
                );
            }

            $errors = $this->validasiInformasiUnit(
                $kodeUnit,
                $tanggalPengadaan,
                $catatan,
                $idUnit
            );

            // Kode unit tidak dapat diubah
            // jika sudah memiliki riwayat alokasi.
            if (
                $kodeUnit !== $unit['kode_unit']
                && (int) $unit['jumlah_alokasi'] > 0
            ) {

                $errors['kode_unit'] =
                    'Kode unit tidak dapat diubah '
                    . 'karena memiliki riwayat alokasi.';
            }

            if (!empty($errors)) {

                return $this->gagal(
                    'Mohon periksa kembali data unit.',
                    $errors
                );
            }

            // Memeriksa apakah terdapat perubahan.
            if (
                $kodeUnit === $unit['kode_unit']
                && $tanggalPengadaan
                    === $unit['tanggal_pengadaan']
                && $catatan === $unit['catatan']
            ) {

                return $this->berhasil(
                    'Tidak ada perubahan data unit.'
                );
            }

            $berhasil = $this->unitModel->update(
                $idUnit,
                $kodeUnit,
                $tanggalPengadaan,
                $catatan
            );

            if (!$berhasil) {

                return $this->gagal(
                    'Data unit gagal diperbarui. '
                    . 'Silakan muat ulang halaman.'
                );
            }

            return $this->berhasil(
                'Data unit inventaris berhasil diperbarui.'
            );

        } catch (PDOException $e) {

            return $this->handleDatabaseError($e);
        }
    }

    /**
     * Mengubah kondisi dan status operasional unit.
     */
    public function ubahKondisiStatus(
        int $idUnit,
        string $kondisi,
        string $status
    ): array {
        $kondisi = trim($kondisi);

        $status = trim($status);

        try {

            $unit = $this->getDetailUnit($idUnit);

            if ($unit === null) {

                return $this->gagal(
                    'Unit inventaris tidak ditemukan.'
                );
            }

            $errors = $this->validasiKondisiStatus(
                $kondisi,
                $status
            );

            if (!empty($errors)) {

                return $this->gagal(
                    'Kondisi atau status tidak valid.',
                    $errors
                );
            }

            if (
                $kondisi === $unit['kondisi_unit']
                && $status === $unit['status_operasional']
            ) {

                return $this->berhasil(
                    'Tidak ada perubahan kondisi atau status.'
                );
            }

            // Membatasi perubahan pada unit
            // yang masih memiliki alokasi aktif.
            if ($this->unitModel->hasAlokasiAktif(
                $idUnit
            )) {

                return $this->gagal(
                    'Kondisi dan status tidak dapat diubah '
                    . 'melalui menu ini karena unit masih '
                    . 'memiliki alokasi aktif.'
                );
            }

            $berhasil =
                $this->unitModel->updateKondisiStatus(
                    $idUnit,
                    $kondisi,
                    $status
                );

            if (!$berhasil) {

                return $this->gagal(
                    'Kondisi dan status gagal diperbarui. '
                    . 'Silakan muat ulang halaman.'
                );
            }

            return $this->berhasil(
                'Kondisi dan status unit berhasil diperbarui.'
            );

        } catch (PDOException $e) {

            return $this->handleDatabaseError($e);
        }
    }

    /**
     * Menghapus unit apabila belum memiliki
     * riwayat alokasi.
     */
    public function hapusUnit(int $idUnit): array
    {
        try {

            $unit = $this->getDetailUnit($idUnit);

            if ($unit === null) {

                return $this->gagal(
                    'Unit inventaris tidak ditemukan.'
                );
            }

            if ($this->unitModel->hasAlokasi(
                $idUnit
            )) {

                return $this->gagal(
                    'Unit tidak dapat dihapus karena '
                    . 'memiliki riwayat alokasi. '
                    . 'Gunakan status Tidak Aktif '
                    . 'apabila unit sudah tidak digunakan.'
                );
            }

            $berhasil = $this->unitModel->delete(
                $idUnit
            );

            if (!$berhasil) {

                return $this->gagal(
                    'Unit gagal dihapus karena data '
                    . 'telah berubah atau masih digunakan.'
                );
            }

            return $this->berhasil(
                'Unit inventaris berhasil dihapus.'
            );

        } catch (PDOException $e) {

            return $this->handleDatabaseError($e);
        }
    }

    /**
     * Menyeragamkan respons keberhasilan.
     */
    private function berhasil(
        string $message
    ): array {
        return [
            'success' => true,
            'message' => $message,
            'errors' => []
        ];
    }

    /**
     * Menyeragamkan respons kegagalan.
     */
    private function gagal(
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
     * Menangani kesalahan database.
     */
    private function handleDatabaseError(
        PDOException $e
    ): array {
        $errorCode = (int) (
            $e->errorInfo[1] ?? 0
        );

        // Duplicate entry.
        if ($errorCode === 1062) {

            return $this->gagal(
                'Kode unit sudah digunakan.',
                [
                    'kode_unit' =>
                        'Kode unit sudah digunakan.'
                ]
            );
        }

        // Foreign key restriction.
        if ($errorCode === 1451) {

            return $this->gagal(
                'Unit tidak dapat dihapus '
                . 'karena masih memiliki referensi.'
            );
        }

        if ($errorCode === 1452) {

            return $this->gagal(
                'Master peralatan tidak ditemukan '
                . 'atau sudah tidak tersedia.'
            );
        }

        error_log(
            'UnitInventarisService: '
            . $e->getMessage()
        );

        return $this->gagal(
            'Terjadi kesalahan pada sistem. '
            . 'Silakan coba kembali.'
        );
    }
}