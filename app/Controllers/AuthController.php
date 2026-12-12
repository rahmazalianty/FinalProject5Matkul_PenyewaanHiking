<?php

declare(strict_types=1);

require_once __DIR__ . '/../Services/AuthService.php';

class AuthController
{
    private AuthService $authService;

    public function __construct(PDO $connection)
    {
        $this->authService = new AuthService(
            $connection
        );
    }

    // Menampilkan halaman login
    public function showLogin(): void
    {
        $pageTitle = 'Masuk - Hiking Rental';

        $error = $_SESSION['error'] ?? null;
        $success = $_SESSION['success'] ?? null;
        $old = $_SESSION['old'] ?? [];

        unset(
            $_SESSION['error'],
            $_SESSION['success'],
            $_SESSION['old']
        );

        require __DIR__ . '/../Views/auth/login.php';
    }

    // Memproses login pengguna
    public function login(): void
    {
        if (!$this->validateRequest()) {
            return;
        }

        // Konfigurasi pembatasan percobaan login
        $maxAttempts = 5;
        $lockDuration = 60;

        $attempts = (int) (
            $_SESSION['login_attempts'] ?? 0
        );

        $lockedUntil = (int) (
            $_SESSION['login_locked_until'] ?? 0
        );

        // Memeriksa apakah login masih diblokir
        if ($lockedUntil > time()) {

            $remainingTime = $lockedUntil - time();

            $_SESSION['error'] =
                'Terlalu banyak percobaan login. '
                . 'Silakan coba lagi dalam '
                . $remainingTime
                . ' detik.';

            $this->redirect('index.php?page=login');
        }

        // Reset percobaan setelah pemblokiran berakhir
        if ($lockedUntil > 0) {

            $attempts = 0;

            unset(
                $_SESSION['login_attempts'],
                $_SESSION['login_locked_until']
            );
        }

        $email = $this->getInput('email');
        $password = $this->getInput('password');

        $result = $this->authService->login(
            $email,
            $password
        );

        // Jika login gagal
        if (!$result['success']) {

            $attempts++;

            $_SESSION['login_attempts'] = $attempts;

            $_SESSION['old'] = [
                'email' => $email
            ];

            if ($attempts >= $maxAttempts) {

                $_SESSION['login_locked_until'] =
                    time() + $lockDuration;

                $_SESSION['error'] =
                    'Terlalu banyak percobaan login. '
                    . 'Silakan coba lagi dalam 60 detik.';

            } else {

                $_SESSION['error'] =
                    $result['message'];
            }

            $this->redirect('index.php?page=login');
        }

        // Reset percobaan jika login berhasil
        unset(
            $_SESSION['login_attempts'],
            $_SESSION['login_locked_until']
        );

        // Mencegah session fixation
        session_regenerate_id(true);

        $_SESSION['user'] = $result['user'];

        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );

        $_SESSION['success'] = 'Login berhasil.';

        $this->redirect('index.php?page=dashboard');
    }

    // Menampilkan halaman registrasi
    public function showRegister(): void
    {
        $pageTitle = 'Daftar - Hiking Rental';

        $error = $_SESSION['error'] ?? null;
        $errors = $_SESSION['errors'] ?? [];
        $old = $_SESSION['old'] ?? [];

        unset(
            $_SESSION['error'],
            $_SESSION['errors'],
            $_SESSION['old']
        );

        require __DIR__ . '/../Views/auth/register.php';
    }

    // Memproses registrasi pelanggan
    public function register(): void
    {
        if (!$this->validateRequest()) {
            return;
        }

        $namaLengkap = $this->getInput('nama_lengkap');
        $email = $this->getInput('email');
        $password = $this->getInput('password');

        $konfirmasiPassword = $this->getInput(
            'konfirmasi_password'
        );

        $nomorTelepon = $this->getInput('nomor_telepon');
        $alamat = $this->getInput('alamat');

        $result = $this->authService->register(
            $namaLengkap,
            $email,
            $password,
            $konfirmasiPassword,
            $nomorTelepon,
            $alamat
        );

        if (!$result['success']) {

            $_SESSION['error'] = $result['message'];

            $_SESSION['errors'] = $result['errors']
                ?? [];

            $_SESSION['old'] = [
                'nama_lengkap' => $namaLengkap,
                'email' => $email,
                'nomor_telepon' => $nomorTelepon,
                'alamat' => $alamat
            ];

            $this->redirect('index.php?page=register');
        }

        $_SESSION['success'] = $result['message'];

        $this->redirect('index.php?page=login');
    }

    // Memproses logout pengguna
    public function logout(): void
    {
        if (!$this->validateRequest()) {
            return;
        }

        $_SESSION = [];

        session_regenerate_id(true);

        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );

        $_SESSION['success'] =
            'Kamu berhasil keluar dari akun.';

        $this->redirect('index.php?page=login');
    }

    // Mengambil input POST dengan aman
    private function getInput(string $name): string
    {
        $value = $_POST[$name] ?? '';

        return is_string($value) ? $value : '';
    }

    // Memeriksa HTTP Method dan CSRF Token
    private function validateRequest(): bool
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

            http_response_code(405);

            echo 'Metode permintaan tidak diizinkan.';

            return false;
        }

        $token = $_POST['csrf_token'] ?? '';

        $sessionToken = $_SESSION['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            !is_string($sessionToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $token)
        ) {

            http_response_code(403);

            echo 'Permintaan tidak valid. '
                . 'Silakan muat ulang halaman.';

            return false;
        }

        return true;
    }

    // Mengalihkan halaman
    private function redirect(string $url): void
    {
        header('Location: ' . $url);

        exit;
    }
}
