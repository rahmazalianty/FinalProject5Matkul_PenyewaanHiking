<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Pengguna.php';

class UserManagementService
{
    private Pengguna $penggunaModel;

    /**
     * Inisialisasi Model Pengguna.
     */
    public function __construct(PDO $connection)
    {
        $this->penggunaModel = new Pengguna(
            $connection
        );
    }
        /**
     * Mengambil daftar pengguna berdasarkan
     * pencarian, filter peran, dan status akun.
     */
    public function getDaftarPengguna(
        string $keyword = '',
        ?int $idPeran = null,
        ?int $statusAktif = null
    ): array {
        $keyword = trim($keyword);

        if ($idPeran !== null && $idPeran <= 0) {
            $idPeran = null;
        }

        if (
            $statusAktif !== null
            && !in_array($statusAktif, [0, 1], true)
        ) {
            $statusAktif = null;
        }

        return $this->penggunaModel->getAll(
            $keyword,
            $idPeran,
            $statusAktif
        );
    }
        /**
     * Mengambil detail pengguna berdasarkan ID.
     */
    public function getDetailPengguna(
        int $idPengguna
    ): ?array {
        if ($idPengguna <= 0) {
            return null;
        }

        return $this->penggunaModel->getDetailById(
            $idPengguna
        );
    }
    /**
     * Mengambil statistik pengguna untuk
     * halaman pengelolaan pengguna.
     */
    public function getStatistik(): array
    {
        return $this->penggunaModel->getStatistik();
    }
        /**
     * Mengambil daftar peran pengguna.
     * Dapat dibatasi hanya untuk peran petugas.
     */
    public function getPeran(
        bool $petugasSaja = false
    ): array {
        return $this->penggunaModel->getPeran(
            $petugasSaja
        );
    }
        /**
     * Memvalidasi informasi pengguna untuk
     * proses tambah petugas dan edit pengguna.
     */
    private function validasiDataPengguna(
        string $namaLengkap,
        string $email,
        string $nomorTelepon,
        ?string $alamat = null,
        ?int $idPengguna = null
    ): array {
        $errors = [];

        $namaLengkap = trim($namaLengkap);
        $email = strtolower(trim($email));
        $nomorTelepon = trim($nomorTelepon);
        $alamat = trim($alamat ?? '');

        // Validasi nama lengkap.
        if ($namaLengkap === '') {
            $errors['nama_lengkap'] =
                'Nama lengkap wajib diisi.';
        } elseif (
            mb_strlen($namaLengkap) < 3
            || mb_strlen($namaLengkap) > 100
        ) {
            $errors['nama_lengkap'] =
                'Nama lengkap harus 3 sampai 100 karakter.';
        }

        // Validasi email.
        if ($email === '') {
            $errors['email'] =
                'Email wajib diisi.';
        } elseif (
            !filter_var($email, FILTER_VALIDATE_EMAIL)
            || mb_strlen($email) > 150
        ) {
            $errors['email'] =
                'Format email tidak valid.';
        } else {
            // Memeriksa duplikasi email.
            if ($idPengguna === null) {
                $emailTerdaftar =
                    $this->penggunaModel->emailExists(
                        $email
                    );
            } else {
                $emailTerdaftar =
                    $this->penggunaModel
                        ->emailExistsExceptId(
                            $email,
                            $idPengguna
                        );
            }

            if ($emailTerdaftar) {
                $errors['email'] =
                    'Email sudah digunakan pengguna lain.';
            }
        }

        // Validasi nomor telepon.
        if ($nomorTelepon === '') {
            $errors['nomor_telepon'] =
                'Nomor telepon wajib diisi.';
        } elseif (
            !preg_match(
                '/^\+?[0-9]{8,15}$/',
                $nomorTelepon
            )
        ) {
            $errors['nomor_telepon'] =
                'Nomor telepon harus terdiri dari 8 sampai 15 digit.';
        }

        // Validasi alamat.
        if (mb_strlen($alamat) > 1000) {
            $errors['alamat'] =
                'Alamat maksimal 1000 karakter.';
        }

        return $errors;
    }
        /**
     * Memvalidasi dan menambahkan akun petugas baru.
     */
    public function tambahPetugas(
        int $idPeran,
        string $namaLengkap,
        string $email,
        string $password,
        string $konfirmasiPassword,
        string $nomorTelepon,
        ?string $alamat = null
    ): array {
        // Normalisasi informasi pengguna.
        $namaLengkap = trim($namaLengkap);
        $email = strtolower(trim($email));
        $nomorTelepon = trim($nomorTelepon);
        $alamat = trim($alamat ?? '');

        // Validasi informasi pengguna.
        $errors = $this->validasiDataPengguna(
            $namaLengkap,
            $email,
            $nomorTelepon,
            $alamat
        );

        // Validasi peran petugas.
        $daftarPeran = $this->penggunaModel
            ->getPeran(true);

        $idPeranValid = array_map(
            'intval',
            array_column($daftarPeran, 'id_peran')
        );

        if (!in_array($idPeran, $idPeranValid, true)) {
            $errors['id_peran'] =
                'Silakan pilih peran petugas yang valid.';
        }

        // Validasi password.
        if ($password === '') {
            $errors['password'] =
                'Password wajib diisi.';
        } elseif (
            mb_strlen($password) < 12
            || strlen($password) > 72
            || str_contains($password, "\0")
        ) {
            $errors['password'] =
                'Password minimal 12 karakter dan maksimal 72 byte.';
        }

        // Validasi konfirmasi password.
        if ($konfirmasiPassword === '') {
            $errors['konfirmasi_password'] =
                'Konfirmasi password wajib diisi.';
        } elseif ($password !== $konfirmasiPassword) {
            $errors['konfirmasi_password'] =
                'Konfirmasi password tidak sesuai.';
        }

        // Menghentikan proses apabila data tidak valid.
        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => 'Periksa kembali data yang dimasukkan.',
                'errors' => $errors
            ];
        }

        try {
            $berhasil = $this->penggunaModel
                ->createPetugas(
                    $idPeran,
                    $namaLengkap,
                    $email,
                    $password,
                    $nomorTelepon,
                    $alamat === '' ? null : $alamat
                );

            if (!$berhasil) {
                return [
                    'success' => false,
                    'message' => 'Akun petugas gagal ditambahkan.',
                    'errors' => []
                ];
            }

            return [
                'success' => true,
                'message' => 'Akun petugas berhasil ditambahkan.',
                'errors' => []
            ];

        } catch (PDOException $e) {
            // Menangani email duplikat.
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return [
                    'success' => false,
                    'message' => 'Email sudah terdaftar.',
                    'errors' => [
                        'email' =>
                            'Email sudah digunakan pengguna lain.'
                    ]
                ];
            }

            error_log(
                'Gagal menambahkan akun petugas. SQLSTATE: '
                . $e->getCode()
            );

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data.',
                'errors' => []
            ];
        }
    }
        /**
     * Memvalidasi dan memperbarui informasi pengguna.
     */
    public function editPengguna(
        int $idPengguna,
        string $namaLengkap,
        string $email,
        string $nomorTelepon,
        ?string $alamat = null
    ): array {
        // Memeriksa keberadaan pengguna.
        $pengguna = $this->getDetailPengguna(
            $idPengguna
        );

        if ($pengguna === null) {
            return [
                'success' => false,
                'message' => 'Pengguna tidak ditemukan.',
                'errors' => []
            ];
        }

        // Melindungi akun Admin.
        if ($pengguna['nama_peran'] === 'Admin') {
            return [
                'success' => false,
                'message' => 'Akun Admin tidak dapat diubah melalui fitur ini.',
                'errors' => []
            ];
        }

        // Normalisasi informasi pengguna.
        $namaLengkap = trim($namaLengkap);
        $email = strtolower(trim($email));
        $nomorTelepon = trim($nomorTelepon);
        $alamat = trim($alamat ?? '');

        // Validasi informasi pengguna.
        $errors = $this->validasiDataPengguna(
            $namaLengkap,
            $email,
            $nomorTelepon,
            $alamat,
            $idPengguna
        );

        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => 'Periksa kembali data yang dimasukkan.',
                'errors' => $errors
            ];
        }

        // Memeriksa apakah terdapat perubahan data.
        if (
            $pengguna['nama_lengkap'] === $namaLengkap
            && $pengguna['email'] === $email
            && $pengguna['nomor_telepon'] === $nomorTelepon
            && ($pengguna['alamat'] ?? '') === $alamat
        ) {
            return [
                'success' => true,
                'message' => 'Tidak ada perubahan data pengguna.',
                'errors' => []
            ];
        }

        try {
            $berhasil = $this->penggunaModel
                ->updatePengguna(
                    $idPengguna,
                    $namaLengkap,
                    $email,
                    $nomorTelepon,
                    $alamat === '' ? null : $alamat
                );

            if (!$berhasil) {
                return [
                    'success' => false,
                    'message' => 'Data pengguna gagal diperbarui atau sudah berubah.',
                    'errors' => []
                ];
            }

            return [
                'success' => true,
                'message' => 'Data pengguna berhasil diperbarui.',
                'errors' => []
            ];

        } catch (PDOException $e) {
            // Menangani email duplikat.
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return [
                    'success' => false,
                    'message' => 'Email sudah terdaftar.',
                    'errors' => [
                        'email' =>
                            'Email sudah digunakan pengguna lain.'
                    ]
                ];
            }

            error_log(
                'Gagal memperbarui data pengguna. SQLSTATE: '
                . $e->getCode()
            );

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui data.',
                'errors' => []
            ];
        }
    }
        /**
     * Mengaktifkan atau menonaktifkan akun pengguna.
     */
    public function ubahStatusPengguna(
        int $idPengguna,
        int $statusAktif
    ): array {
        // Validasi nilai status.
        if (!in_array($statusAktif, [0, 1], true)) {
            return [
                'success' => false,
                'message' => 'Status pengguna tidak valid.',
                'errors' => []
            ];
        }

        // Memeriksa keberadaan pengguna.
        $pengguna = $this->getDetailPengguna(
            $idPengguna
        );

        if ($pengguna === null) {
            return [
                'success' => false,
                'message' => 'Pengguna tidak ditemukan.',
                'errors' => []
            ];
        }

        // Melindungi akun Admin.
        if ($pengguna['nama_peran'] === 'Admin') {
            return [
                'success' => false,
                'message' => 'Status akun Admin tidak dapat diubah.',
                'errors' => []
            ];
        }

        // Memeriksa apakah status sudah sesuai.
        if (
            (int) $pengguna['status_aktif']
            === $statusAktif
        ) {
            return [
                'success' => true,
                'message' => 'Tidak ada perubahan status pengguna.',
                'errors' => []
            ];
        }

        try {
            $berhasil = $this->penggunaModel
                ->updateStatus(
                    $idPengguna,
                    $statusAktif
                );

            if (!$berhasil) {
                return [
                    'success' => false,
                    'message' => 'Status pengguna gagal diperbarui atau sudah berubah.',
                    'errors' => []
                ];
            }

            $pesan = $statusAktif === 1
                ? 'Akun pengguna berhasil diaktifkan.'
                : 'Akun pengguna berhasil dinonaktifkan.';

            return [
                'success' => true,
                'message' => $pesan,
                'errors' => []
            ];

        } catch (PDOException $e) {
            error_log(
                'Gagal mengubah status pengguna. SQLSTATE: '
                . $e->getCode()
            );

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengubah status pengguna.',
                'errors' => []
            ];
        }
    }
}