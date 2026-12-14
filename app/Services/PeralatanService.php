<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Peralatan.php';
require_once __DIR__ . '/../Models/Kategori.php';

class PeralatanService
{
    private Peralatan $peralatanModel;
    private Kategori $kategoriModel;

    public function __construct(PDO $connection)
    {
        $this->peralatanModel = new Peralatan($connection);
        $this->kategoriModel = new Kategori($connection);
    }

    /**
     * Mengambil daftar peralatan untuk Admin.
     */
    public function getDaftarPeralatan(
        string $keyword = '',
        ?int $idKategori = null,
        ?int $statusAktif = null
    ): array {
        $keyword = trim($keyword);

        if ($idKategori !== null && $idKategori <= 0) {
            $idKategori = null;
        }

        if (
            $statusAktif !== null
            && !in_array($statusAktif, [0, 1], true)
        ) {
            $statusAktif = null;
        }

        return $this->peralatanModel->getAll(
            $keyword,
            $idKategori,
            $statusAktif
        );
    }

    /**
     * Mengambil detail peralatan untuk Admin.
     */
    public function getDetailPeralatan(
        int $idPeralatan
    ): ?array {
        if ($idPeralatan <= 0) {
            return null;
        }

        return $this->peralatanModel->getDetailById(
            $idPeralatan
        );
    }

    /**
     * Mengambil statistik peralatan.
     */
    public function getStatistik(): array
    {
        return $this->peralatanModel->getStatistik();
    }

    /**
     * Mengambil daftar kategori untuk formulir dan filter.
     */
    public function getDaftarKategori(
        bool $aktifSaja = false
    ): array {
        if ($aktifSaja) {
            return $this->kategoriModel->getAllAktif();
        }

        return $this->kategoriModel->getAll();
    }

    /**
     * Mengubah string kosong menjadi null.
     */
    private function normalisasiTeks(
        ?string $value
    ): ?string {
        $value = trim($value ?? '');

        return $value === '' ? null : $value;
    }

    /**
     * Memvalidasi format DECIMAL(12,2).
     *
     * Maksimal 10 digit sebelum desimal
     * dan 2 digit setelah desimal.
     */
    private function nominalValid(
        string $nominal,
        bool $bolehNol
    ): bool {
        if (
            !preg_match(
                '/\A[0-9]{1,10}(?:\.[0-9]{1,2})?\z/',
                $nominal
            )
        ) {
            return false;
        }

        if (
            !$bolehNol
            && trim($nominal, '0.') === ''
        ) {
            return false;
        }

        return true;
    }

    /**
     * Menyeragamkan nominal menjadi dua angka desimal.
     * Tidak menggunakan float.
     */
    private function formatNominal(
        string $nominal
    ): string {
        $parts = explode('.', $nominal, 2);

        $bilanganBulat = ltrim($parts[0], '0');

        if ($bilanganBulat === '') {
            $bilanganBulat = '0';
        }

        $desimal = str_pad(
            $parts[1] ?? '',
            2,
            '0'
        );

        return $bilanganBulat . '.' . $desimal;
    }

    /**
     * Memvalidasi data peralatan.
     */
    private function validasiPeralatan(
        int $idKategori,
        string $namaPeralatan,
        ?string $merek,
        ?string $deskripsi,
        ?string $spesifikasi,
        string $hargaSewaPerHari,
        string $dendaPerHari,
        ?int $idKategoriLama = null
    ): array {
        $errors = [];

        // Validasi kategori.
        $kategori = $idKategori > 0
            ? $this->kategoriModel->getById($idKategori)
            : null;

        if ($kategori === null) {
            $errors['id_kategori'] =
                'Kategori wajib dipilih dan harus tersedia.';

        } elseif (
            (int) $kategori['status_aktif'] !== 1
            && $idKategori !== $idKategoriLama
        ) {
            $errors['id_kategori'] =
                'Kategori yang dipilih harus berstatus aktif.';
        }

        // Validasi nama peralatan.
        if ($namaPeralatan === '') {
            $errors['nama_peralatan'] =
                'Nama peralatan wajib diisi.';

        } elseif (
            mb_strlen($namaPeralatan) < 3
            || mb_strlen($namaPeralatan) > 150
        ) {
            $errors['nama_peralatan'] =
                'Nama peralatan harus terdiri dari 3–150 karakter.';
        }

        // Validasi merek.
        if (
            $merek !== null
            && mb_strlen($merek) > 100
        ) {
            $errors['merek'] =
                'Merek maksimal 100 karakter.';
        }

        // Validasi deskripsi.
        if (
            $deskripsi !== null
            && mb_strlen($deskripsi) > 2000
        ) {
            $errors['deskripsi'] =
                'Deskripsi maksimal 2000 karakter.';
        }

        // Validasi spesifikasi.
        if (
            $spesifikasi !== null
            && mb_strlen($spesifikasi) > 2000
        ) {
            $errors['spesifikasi'] =
                'Spesifikasi maksimal 2000 karakter.';
        }

        // Validasi harga sewa.
        if (
            !$this->nominalValid(
                $hargaSewaPerHari,
                false
            )
        ) {
            $errors['harga_sewa_per_hari'] =
                'Harga sewa harus lebih besar dari 0 dan memiliki maksimal 2 angka desimal.';
        }

        // Validasi tarif denda.
        if (
            !$this->nominalValid(
                $dendaPerHari,
                true
            )
        ) {
            $errors['denda_per_hari'] =
                'Tarif denda tidak boleh negatif dan memiliki maksimal 2 angka desimal.';
        }

        return $errors;
    }

    /**
     * Menambahkan peralatan baru.
     */
    public function tambahPeralatan(
        int $idKategori,
        string $namaPeralatan,
        ?string $merek,
        ?string $deskripsi,
        ?string $spesifikasi,
        string $hargaSewaPerHari,
        string $dendaPerHari,
        ?string $lokasiFoto = null
    ): array {
        $namaPeralatan = trim($namaPeralatan);

        $merek = $this->normalisasiTeks($merek);
        $deskripsi = $this->normalisasiTeks($deskripsi);
        $spesifikasi = $this->normalisasiTeks($spesifikasi);
        $lokasiFoto = $this->normalisasiTeks($lokasiFoto);

        $hargaSewaPerHari = trim($hargaSewaPerHari);
        $dendaPerHari = trim($dendaPerHari);

        try {
            $errors = $this->validasiPeralatan(
                $idKategori,
                $namaPeralatan,
                $merek,
                $deskripsi,
                $spesifikasi,
                $hargaSewaPerHari,
                $dendaPerHari
            );

            if (!empty($errors)) {
                return [
                    'success' => false,
                    'message' =>
                        'Periksa kembali data yang dimasukkan.',
                    'errors' => $errors
                ];
            }

            $hargaSewaPerHari = $this->formatNominal(
                $hargaSewaPerHari
            );

            $dendaPerHari = $this->formatNominal(
                $dendaPerHari
            );

            $hasil = $this->peralatanModel->create(
                $idKategori,
                $namaPeralatan,
                $merek,
                $deskripsi,
                $spesifikasi,
                $hargaSewaPerHari,
                $dendaPerHari,
                $lokasiFoto
            );

            if (!$hasil) {
                return [
                    'success' => false,
                    'message' =>
                        'Peralatan gagal ditambahkan. Pastikan kategori masih aktif.',
                    'errors' => []
                ];
            }

            return [
                'success' => true,
                'message' =>
                    'Peralatan berhasil ditambahkan.',
                'errors' => []
            ];

        } catch (PDOException $exception) {
            return $this->handleDatabaseError($exception);
        }
    }

    /**
     * Memperbarui informasi peralatan.
     */
    public function editPeralatan(
        int $idPeralatan,
        int $idKategori,
        string $namaPeralatan,
        ?string $merek,
        ?string $deskripsi,
        ?string $spesifikasi,
        string $hargaSewaPerHari,
        string $dendaPerHari,
        ?string $lokasiFoto = null
    ): array {
        $namaPeralatan = trim($namaPeralatan);

        $merek = $this->normalisasiTeks($merek);
        $deskripsi = $this->normalisasiTeks($deskripsi);
        $spesifikasi = $this->normalisasiTeks($spesifikasi);
        $lokasiFoto = $this->normalisasiTeks($lokasiFoto);

        $hargaSewaPerHari = trim($hargaSewaPerHari);
        $dendaPerHari = trim($dendaPerHari);

        try {
            $peralatan = $this->getDetailPeralatan(
                $idPeralatan
            );

            if ($peralatan === null) {
                return [
                    'success' => false,
                    'message' =>
                        'Peralatan tidak ditemukan.',
                    'errors' => []
                ];
            }

            $errors = $this->validasiPeralatan(
                $idKategori,
                $namaPeralatan,
                $merek,
                $deskripsi,
                $spesifikasi,
                $hargaSewaPerHari,
                $dendaPerHari,
                (int) $peralatan['id_kategori']
            );

            if (!empty($errors)) {
                return [
                    'success' => false,
                    'message' =>
                        'Periksa kembali data yang dimasukkan.',
                    'errors' => $errors
                ];
            }

            // Pertahankan foto lama jika tidak ada foto baru.
            if ($lokasiFoto === null) {
                $lokasiFoto = $peralatan['lokasi_foto'];
            }

            $hargaSewaPerHari = $this->formatNominal(
                $hargaSewaPerHari
            );

            $dendaPerHari = $this->formatNominal(
                $dendaPerHari
            );

            // Memeriksa apakah terdapat perubahan data.
            if (
                (int) $peralatan['id_kategori'] === $idKategori
                && $peralatan['nama_peralatan'] === $namaPeralatan
                && $peralatan['merek'] === $merek
                && $peralatan['deskripsi'] === $deskripsi
                && $peralatan['spesifikasi'] === $spesifikasi
                && $this->formatNominal(
                    (string) $peralatan['harga_sewa_per_hari']
                ) === $hargaSewaPerHari
                && $this->formatNominal(
                    (string) $peralatan['denda_per_hari']
                ) === $dendaPerHari
                && $peralatan['lokasi_foto'] === $lokasiFoto
            ) {
                return [
                    'success' => true,
                    'message' =>
                        'Tidak ada perubahan data peralatan.',
                    'errors' => []
                ];
            }

            $hasil = $this->peralatanModel->update(
                $idPeralatan,
                $idKategori,
                $namaPeralatan,
                $merek,
                $deskripsi,
                $spesifikasi,
                $hargaSewaPerHari,
                $dendaPerHari,
                $lokasiFoto
            );

            if (!$hasil) {
                return [
                    'success' => false,
                    'message' =>
                        'Peralatan gagal diperbarui.',
                    'errors' => []
                ];
            }

            return [
                'success' => true,
                'message' =>
                    'Peralatan berhasil diperbarui.',
                'errors' => []
            ];

        } catch (PDOException $exception) {
            return $this->handleDatabaseError($exception);
        }
    }

    /**
     * Mengaktifkan atau menonaktifkan peralatan.
     */
    public function ubahStatusPeralatan(
        int $idPeralatan,
        int $statusAktif
    ): array {
        if (!in_array($statusAktif, [0, 1], true)) {
            return [
                'success' => false,
                'message' =>
                    'Status peralatan tidak valid.',
                'errors' => []
            ];
        }

        try {
            $peralatan = $this->getDetailPeralatan(
                $idPeralatan
            );

            if ($peralatan === null) {
                return [
                    'success' => false,
                    'message' =>
                        'Peralatan tidak ditemukan.',
                    'errors' => []
                ];
            }

            if (
                (int) $peralatan['status_aktif']
                === $statusAktif
            ) {
                return [
                    'success' => true,
                    'message' =>
                        'Tidak ada perubahan status peralatan.',
                    'errors' => []
                ];
            }

            $hasil = $this->peralatanModel->updateStatus(
                $idPeralatan,
                $statusAktif
            );

            if (!$hasil) {
                return [
                    'success' => false,
                    'message' =>
                        'Status peralatan gagal diperbarui.',
                    'errors' => []
                ];
            }

            return [
                'success' => true,
                'message' => $statusAktif === 1
                    ? 'Peralatan berhasil diaktifkan.'
                    : 'Peralatan berhasil dinonaktifkan.',
                'errors' => []
            ];

        } catch (PDOException $exception) {
            return $this->handleDatabaseError($exception);
        }
    }

    /**
     * Menghapus peralatan secara permanen
     * apabila tidak memiliki referensi.
     */
    public function hapusPeralatan(
        int $idPeralatan
    ): array {
        try {
            $peralatan = $this->getDetailPeralatan(
                $idPeralatan
            );

            if ($peralatan === null) {
                return [
                    'success' => false,
                    'message' =>
                        'Peralatan tidak ditemukan.',
                    'errors' => []
                ];
            }

            if ((int) $peralatan['jumlah_unit'] > 0) {
                return [
                    'success' => false,
                    'message' =>
                        'Peralatan tidak dapat dihapus karena masih memiliki unit inventaris.',
                    'errors' => []
                ];
            }

            $hasil = $this->peralatanModel->delete(
                $idPeralatan
            );

            if (!$hasil) {
                return [
                    'success' => false,
                    'message' =>
                        'Peralatan gagal dihapus atau masih memiliki riwayat penyewaan.',
                    'errors' => []
                ];
            }

            return [
                'success' => true,
                'message' =>
                    'Peralatan berhasil dihapus.',
                'errors' => [],
                'lokasi_foto' => $peralatan['lokasi_foto']
            ];

        } catch (PDOException $exception) {
            if (
                (int) ($exception->errorInfo[1] ?? 0)
                === 1451
            ) {
                return [
                    'success' => false,
                    'message' =>
                        'Peralatan tidak dapat dihapus karena masih digunakan oleh data lain.',
                    'errors' => []
                ];
            }

            return $this->handleDatabaseError($exception);
        }
    }

    /**
     * Menangani kesalahan database.
     */
    private function handleDatabaseError(
        PDOException $exception
    ): array {
        error_log(
            'PeralatanService: Database error '
            . $exception->getCode()
        );

        return [
            'success' => false,
            'message' =>
                'Terjadi kesalahan pada sistem. Silakan coba kembali.',
            'errors' => []
        ];
    }
}
