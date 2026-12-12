<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/Session.php';

class AuthMiddleware
{
    // Memastikan pengguna sudah login
    public static function requireLogin(): void
    {
        if (!Session::isLoggedIn()) {

            $_SESSION['error'] =
                'Silakan login terlebih dahulu.';

            header('Location: index.php?page=login');

            exit;
        }
    }

    // Membatasi akses berdasarkan peran
    public static function requireRole(
        array $allowedRoles
    ): void {

        self::requireLogin();

        $user = Session::user();

        $role = $user['nama_peran'] ?? '';

        if (!in_array($role, $allowedRoles, true)) {

            http_response_code(403);

            echo '<h1>403 - Akses Ditolak</h1>';

            echo '<p>Kamu tidak memiliki hak akses
                  untuk halaman ini.</p>';

            echo '<a href="index.php?page=dashboard">
                    Kembali ke Dashboard
                  </a>';

            exit;
        }
    }

    // Membatasi akses hanya untuk pengunjung
    public static function requireGuest(): void
    {
        if (Session::isLoggedIn()) {

            header('Location: index.php?page=dashboard');

            exit;
        }
    }
}
