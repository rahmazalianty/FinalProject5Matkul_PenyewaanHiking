<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Kategori.php';

class KategoriService
{
    private Kategori $kategoriModel;

    public function __construct(PDO $connection)
    {
        $this->kategoriModel = new Kategori($connection);
    }

    /**
     * Mengambil daftar kategori.
     */
    public function getDaftarKategori(
        string $keyword = '',
        ?int $statusAktif = null
    ): array {
        $keyword = trim($keyword);

        if (
            $statusAktif !== null
            && !in_array($statusAktif, [0, 1], true)
        ) {
            $statusAktif = null;
        }

        return $this->kategoriModel->getAll(
            $keyword,
            $statusAktif
        );
    }

    /**
     * Mengambil detail kategori.
     */
    public function getDetailKategori(
        int $idKategori
    ): ?array {
        if ($idKategori <= 0) {
            return null;
        }

        return $this->kategoriModel->getById(
            $idKategori
        );
    }

    /**
     * Mengambil statistik kategori.
     */
    public function getStatistik(): array
    {
        return $this->kategoriModel->getStatistik();
    }

    /**
     * Mengambil kategori aktif.
     */
    public function getKategoriAktif(): array
    {
        return $this->kategoriModel->getAllAktif();
    }

    /**
     * Memvalidasi data kategori.
     */
    private function validasiKategori(
        string $namaKategori,
        ?string $deskripsi,
        ?int $idKategori = null
    ): array {
        $errors = [];

        if ($namaKategori === '') {
            $errors['nama_kategori'] =
                'Nama kategori wajib diisi.';

        } elseif (
            mb_strlen($namaKategori) < 3
            || mb_strlen($namaKategori) > 100
        ) {
            $errors['nama_kategori'] =
                'Nama kategori harus terdiri dari 3–100 karakter.';

        } elseif (
            $this->kategoriModel->namaExists(
                $namaKategori,
                $idKategori
            )
        ) {
            $errors['nama_kategori'] =
                'Nama kategori sudah digunakan.';
        }

        if (
            $deskripsi !== null
            && mb_strlen($deskripsi) > 1000
        ) {
            $errors['deskripsi'] =
                'Deskripsi maksimal 1000 karakter.';
        }

        return $errors;
    }

    /**
     * Menambahkan kategori baru.
     */
    public function tambahKategori(
        string $namaKategori,
        ?string $deskripsi = null
    ): array {
        $namaKategori = trim($namaKategori);
        $deskripsi = trim($deskripsi ?? '');

        if ($deskripsi === '') {
            $deskripsi = null;
        }

        try {
            $errors = $this->validasiKategori(
                $namaKategori,
                $deskripsi
            );

            if (!empty($errors)) {
                return [
                    'success' => false,
                    'message' =>
                        'Periksa kembali data yang dimasukkan.',
                    'errors' => $errors
                ];
            }

            $hasil = $this->kategoriModel->create(
                $namaKategori,
                $deskripsi
            );

            if (!$hasil) {
                return [
                    'success' => false,
                    'message' =>
                        'Kategori gagal ditambahkan.',
                    'errors' => []
                ];
            }

            return [
                'success' => true,
                'message' =>
                    'Kategori berhasil ditambahkan.',
                'errors' => []
            ];

        } catch (PDOException $exception) {
            return $this->handleDatabaseError($exception);
        }
    }

    /**
     * Memperbarui informasi kategori.
     */
    public function editKategori(
        int $idKategori,
        string $namaKategori,
        ?string $deskripsi = null
    ): array {
        $namaKategori = trim($namaKategori);
        $deskripsi = trim($deskripsi ?? '');

        if ($deskripsi === '') {
            $deskripsi = null;
        }

        try {
            $kategori = $this->getDetailKategori(
                $idKategori
            );

            if ($kategori === null) {
                return [
                    'success' => false,
                    'message' =>
                        'Kategori tidak ditemukan.',
                    'errors' => []
                ];
            }

            $errors = $this->validasiKategori(
                $namaKategori,
                $deskripsi,
                $idKategori
            );

            if (!empty($errors)) {
                return [
                    'success' => false,
                    'message' =>
                        'Periksa kembali data yang dimasukkan.',
                    'errors' => $errors
                ];
            }

            if (
                $kategori['nama_kategori'] === $namaKategori
                && $kategori['deskripsi'] === $deskripsi
            ) {
                return [
                    'success' => true,
                    'message' =>
                        'Tidak ada perubahan data kategori.',
                    'errors' => []
                ];
            }

            $hasil = $this->kategoriModel->update(
                $idKategori,
                $namaKategori,
                $deskripsi
            );

            if (!$hasil) {
                return [
                    'success' => false,
                    'message' =>
                        'Kategori gagal diperbarui.',
                    'errors' => []
                ];
            }

            return [
                'success' => true,
                'message' =>
                    'Kategori berhasil diperbarui.',
                'errors' => []
            ];

        } catch (PDOException $exception) {
            return $this->handleDatabaseError($exception);
        }
    }

    /**
     * Mengaktifkan atau menonaktifkan kategori.
     */
    public function ubahStatusKategori(
        int $idKategori,
        int $statusAktif
    ): array {
        if (!in_array($statusAktif, [0, 1], true)) {
            return [
                'success' => false,
                'message' => 'Status kategori tidak valid.',
                'errors' => []
            ];
        }

        try {
            $kategori = $this->getDetailKategori(
                $idKategori
            );

            if ($kategori === null) {
                return [
                    'success' => false,
                    'message' =>
                        'Kategori tidak ditemukan.',
                    'errors' => []
                ];
            }

            if (
                (int) $kategori['status_aktif']
                === $statusAktif
            ) {
                return [
                    'success' => true,
                    'message' =>
                        'Tidak ada perubahan status kategori.',
                    'errors' => []
                ];
            }

            $hasil = $this->kategoriModel->updateStatus(
                $idKategori,
                $statusAktif
            );

            if (!$hasil) {
                return [
                    'success' => false,
                    'message' =>
                        'Status kategori gagal diperbarui.',
                    'errors' => []
                ];
            }

            return [
                'success' => true,
                'message' => $statusAktif === 1
                    ? 'Kategori berhasil diaktifkan.'
                    : 'Kategori berhasil dinonaktifkan.',
                'errors' => []
            ];

        } catch (PDOException $exception) {
            return $this->handleDatabaseError($exception);
        }
    }

        /**
     * Menghapus kategori yang tidak memiliki peralatan.
     */
    public function hapusKategori(
        int $idKategori
    ): array {
        try {
            $kategori = $this->getDetailKategori(
                $idKategori
            );

            if ($kategori === null) {
                return [
                    'success' => false,
                    'message' =>
                        'Kategori tidak ditemukan.',
                    'errors' => []
                ];
            }

            if ((int) $kategori['jumlah_peralatan'] > 0) {
                return [
                    'success' => false,
                    'message' =>
                        'Kategori tidak dapat dihapus karena masih memiliki peralatan.',
                    'errors' => []
                ];
            }

            $hasil = $this->kategoriModel->delete(
                $idKategori
            );

            if (!$hasil) {
                return [
                    'success' => false,
                    'message' =>
                        'Kategori gagal dihapus atau masih memiliki peralatan.',
                    'errors' => []
                ];
            }

            return [
                'success' => true,
                'message' =>
                    'Kategori berhasil dihapus.',
                'errors' => []
            ];

        } catch (PDOException $exception) {
            if (
                (int) ($exception->errorInfo[1] ?? 0)
                === 1451
            ) {
                return [
                    'success' => false,
                    'message' =>
                        'Kategori tidak dapat dihapus karena masih digunakan oleh data lain.',
                    'errors' => []
                ];
            }

            return $this->handleDatabaseError(
                $exception
            );
        }
    }

    /**
     * Menangani kesalahan operasi database.
     */
    private function handleDatabaseError(
        PDOException $exception
    ): array {
        if (
            (int) ($exception->errorInfo[1] ?? 0)
            === 1062
        ) {
            return [
                'success' => false,
                'message' =>
                    'Nama kategori sudah digunakan.',
                'errors' => [
                    'nama_kategori' =>
                        'Nama kategori sudah digunakan.'
                ]
            ];
        }

        error_log(
            'KategoriService: Database error '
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