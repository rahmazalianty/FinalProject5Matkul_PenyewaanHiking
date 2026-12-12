<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Pengguna.php';

class AuthService
{
    private Pengguna $penggunaModel;

    public function __construct(PDO $connection)
    {
        $this->penggunaModel = new Pengguna(
            $connection
        );
    }

    // Proses login pengguna
    public function login(
        string $email,
        string $password
    ): array {

        $email = strtolower(trim($email));

        if ($email === '' || $password === '') {

            return [
                'success' => false,
                'message' => 'Email dan password wajib diisi.'
            ];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            return [
                'success' => false,
                'message' => 'Format email tidak valid.'
            ];
        }

        $pengguna = $this->penggunaModel
            ->getByEmail($email);

        if (
            $pengguna === null ||
            !password_verify(
                $password,
                $pengguna['kata_sandi_hash']
            )
        ) {

            return [
                'success' => false,
                'message' => 'Email atau password salah.'
            ];
        }

        if ((int) $pengguna['status_aktif'] !== 1) {

            return [
                'success' => false,
                'message' => 'Akun tidak aktif.'
            ];
        }

        return [
            'success' => true,
            'message' => 'Login berhasil.',
            'user' => [
                'id_pengguna' =>
                    (int) $pengguna['id_pengguna'],

                'id_peran' =>
                    (int) $pengguna['id_peran'],

                'nama_lengkap' =>
                    $pengguna['nama_lengkap'],

                'email' =>
                    $pengguna['email'],

                'nama_peran' =>
                    $pengguna['nama_peran']
            ]
        ];
    }

    // Proses registrasi pelanggan
    public function register(
        string $namaLengkap,
        string $email,
        string $password,
        string $konfirmasiPassword,
        string $nomorTelepon,
        ?string $alamat = null
    ): array {

        $namaLengkap = trim($namaLengkap);
        $email = strtolower(trim($email));
        $nomorTelepon = trim($nomorTelepon);

        $alamat = $alamat !== null
            ? trim($alamat)
            : null;

        $errors = [];

        // Validasi nama
        if (
            mb_strlen($namaLengkap) < 3 ||
            mb_strlen($namaLengkap) > 100
        ) {

            $errors['nama_lengkap'] =
                'Nama harus terdiri dari 3-100 karakter.';
        }

        // Validasi email
        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 150
        ) {

            $errors['email'] =
                'Email tidak valid.';
        }

        // Validasi password
        if (
            strlen($password) < 8 ||
            strlen($password) > 72 ||
            strpos($password, "\0") !== false
        ) {

            $errors['password'] =
                'Password harus terdiri dari 8-72 byte.';
        }

        // Validasi konfirmasi password
        if ($password !== $konfirmasiPassword) {

            $errors['konfirmasi_password'] =
                'Konfirmasi password tidak sesuai.';
        }

        // Validasi nomor telepon
        if (
            !preg_match(
                '/^\+?[0-9]{8,15}$/',
                $nomorTelepon
            )
        ) {

            $errors['nomor_telepon'] =
                'Nomor telepon tidak valid.';
        }

        // Validasi alamat
        if (
            $alamat !== null &&
            mb_strlen($alamat) > 1000
        ) {

            $errors['alamat'] =
                'Alamat maksimal 1000 karakter.';
        }

        // Hentikan proses jika input tidak valid
        if (!empty($errors)) {

            return [
                'success' => false,
                'message' => 'Periksa kembali data registrasi.',
                'errors' => $errors
            ];
        }

        // Memeriksa email duplikat
        if ($this->penggunaModel->emailExists($email)) {

            return [
                'success' => false,
                'message' => 'Email sudah terdaftar.',
                'errors' => [
                    'email' => 'Gunakan email lain.'
                ]
            ];
        }

        try {

            $berhasil = $this->penggunaModel
                ->registerPelanggan(
                    $namaLengkap,
                    $email,
                    $password,
                    $nomorTelepon,
                    $alamat === '' ? null : $alamat
                );

            return [
                'success' => $berhasil,
                'message' => $berhasil
                    ? 'Registrasi berhasil. Silakan login.'
                    : 'Registrasi gagal.'
            ];

        } catch (PDOException $e) {

            if (
                (int) ($e->errorInfo[1] ?? 0)
                === 1062
            ) {

                return [
                    'success' => false,
                    'message' => 'Email sudah terdaftar.'
                ];
            }

            error_log($e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan pada sistem.'
            ];
        }
    }
}
