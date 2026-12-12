<?php

declare(strict_types=1);

class Session
{
    // Memulai session dengan konfigurasi keamanan
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_name('HIKING_SESSION');

        $isHttps = !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off';

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        session_start();

        if (
            empty($_SESSION['csrf_token']) ||
            !is_string($_SESSION['csrf_token'])
        ) {
            $_SESSION['csrf_token'] = bin2hex(
                random_bytes(32)
            );
        }
    }

    // Mengambil CSRF Token
    public static function csrfToken(): string
    {
        return $_SESSION['csrf_token'] ?? '';
    }

    // Memeriksa status login
    public static function isLoggedIn(): bool
    {
        return isset($_SESSION['user']['id_pengguna']);
    }

    // Mengambil informasi pengguna
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    // Memeriksa peran pengguna
    public static function hasRole(string $role): bool
    {
        $user = self::user();

        return $user !== null
            && $user['nama_peran'] === $role;
    }
        // Memeriksa kembali akun yang sedang login
    public static function validateUser(
        PDO $connection
    ): void {

        if (!self::isLoggedIn()) {
            return;
        }

        $currentUser = self::user();

        $penggunaModel = new Pengguna($connection);

        $pengguna = $penggunaModel->getById(
            (int) $currentUser['id_pengguna']
        );

        // Memeriksa status akun dan perubahan peran
        if (
            $pengguna === null ||
            (int) $pengguna['status_aktif'] !== 1 ||
            (int) $pengguna['id_peran'] !==
                (int) $currentUser['id_peran'] ||
            $pengguna['nama_peran'] !==
                $currentUser['nama_peran']
        ) {

            $_SESSION = [];

            session_regenerate_id(true);

            $_SESSION['csrf_token'] = bin2hex(
                random_bytes(32)
            );

            $_SESSION['error'] =
                'Status akun atau hak akses berubah. '
                . 'Silakan login kembali.';

            header('Location: index.php?page=login');

            exit;
        }

        // Memperbarui informasi pengguna dalam session
        $_SESSION['user'] = [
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
        ];
    }
}
