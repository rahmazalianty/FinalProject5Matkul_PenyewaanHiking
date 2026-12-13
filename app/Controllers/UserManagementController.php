<?php

declare(strict_types=1);

require_once __DIR__
    . '/../Services/UserManagementService.php';

require_once __DIR__
    . '/../Middleware/AuthMiddleware.php';

class UserManagementController
{
    private UserManagementService $userService;

    /**
     * Inisialisasi User Management Service.
     */
    public function __construct(PDO $connection)
    {
        $this->userService = new UserManagementService(
            $connection
        );
    }
        /**
     * Menampilkan halaman daftar pengguna,
     * statistik, pencarian, dan filter.
     */
    public function index(): void
    {
        // Membatasi akses hanya untuk Admin.
        AuthMiddleware::requireRole(['Admin']);

        $pageTitle = 'Pengelolaan Pengguna - Hiking Rental';
        $dashboardTitle = 'Pengelolaan Pengguna';

        $user = Session::user();

        // Mengambil parameter pencarian.
        $keyword = $_GET['keyword'] ?? '';

        $keyword = is_string($keyword)
            ? trim($keyword)
            : '';

        $keyword = mb_substr($keyword, 0, 150);

        // Mengambil filter peran.
        $filterPeran = $_GET['id_peran'] ?? '';

        $idPeran = null;

        if (
            is_string($filterPeran)
            && ctype_digit($filterPeran)
            && (int) $filterPeran > 0
        ) {
            $idPeran = (int) $filterPeran;
        }

        // Mengambil filter status akun.
        $filterStatus = $_GET['status_aktif'] ?? '';

        $statusAktif = null;

        if (
            is_string($filterStatus)
            && in_array(
                $filterStatus,
                ['0', '1'],
                true
            )
        ) {
            $statusAktif = (int) $filterStatus;
        }

        // Mengambil daftar peran.
        $daftarPeran = $this->userService->getPeran();

        // Memastikan filter peran tersedia.
        $idPeranValid = array_map(
            'intval',
            array_column($daftarPeran, 'id_peran')
        );

        if (
            $idPeran !== null
            && !in_array($idPeran, $idPeranValid, true)
        ) {
            $idPeran = null;
        }

        // Mengambil statistik pengguna.
        $statistik = $this->userService
            ->getStatistik();

        // Mengambil daftar pengguna.
        $daftarPengguna = $this->userService
            ->getDaftarPengguna(
                $keyword,
                $idPeran,
                $statusAktif
            );

        // Mengambil pesan notifikasi.
        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;

        unset(
            $_SESSION['success'],
            $_SESSION['error']
        );

        // Menampilkan halaman pengelolaan pengguna.
        require __DIR__
            . '/../Views/pengguna/index.php';
    }
        /**
     * Menampilkan formulir tambah petugas baru.
     */
    public function create(): void
    {
        // Membatasi akses hanya untuk Admin.
        AuthMiddleware::requireRole(['Admin']);

        $pageTitle = 'Tambah Petugas - Hiking Rental';
        $dashboardTitle = 'Tambah Petugas';

        $user = Session::user();

        // Mengambil pilihan peran khusus petugas.
        $daftarPeran = $this->userService
            ->getPeran(true);

        // Mengambil pesan kesalahan dan input sebelumnya.
        $error = $_SESSION['error'] ?? null;
        $errors = $_SESSION['errors'] ?? [];
        $old = $_SESSION['old'] ?? [];

        // Menghapus flash message dari session.
        unset(
            $_SESSION['error'],
            $_SESSION['errors'],
            $_SESSION['old']
        );

        // Menampilkan formulir tambah petugas.
        require __DIR__
            . '/../Views/pengguna/create.php';
    }
        /**
     * Memproses penyimpanan akun petugas baru.
     */
    public function store(): void
    {
        // Membatasi akses hanya untuk Admin.
        AuthMiddleware::requireRole(['Admin']);

        // Memvalidasi request POST dan CSRF token.
        $this->validateRequest();

        // Mengambil input dari formulir.
        $inputPeran = $this->getInput('id_peran');

        $idPeran = ctype_digit($inputPeran)
            ? (int) $inputPeran
            : 0;

        $namaLengkap = trim(
            $this->getInput('nama_lengkap')
        );

        $email = strtolower(trim(
            $this->getInput('email')
        ));

        $nomorTelepon = trim(
            $this->getInput('nomor_telepon')
        );

        $alamat = trim(
            $this->getInput('alamat')
        );

        $password = $this->getInput('password');

        $konfirmasiPassword = $this->getInput(
            'konfirmasi_password'
        );

        // Memanggil Service untuk memvalidasi
        // dan menyimpan akun petugas.
        $hasil = $this->userService->tambahPetugas(
            $idPeran,
            $namaLengkap,
            $email,
            $password,
            $konfirmasiPassword,
            $nomorTelepon,
            $alamat === '' ? null : $alamat
        );

        // Menangani kegagalan penyimpanan.
        if (!$hasil['success']) {
            $_SESSION['error'] = $hasil['message'];

            $_SESSION['errors'] = $hasil['errors'];

            $_SESSION['old'] = [
                'id_peran' => $idPeran,
                'nama_lengkap' => $namaLengkap,
                'email' => $email,
                'nomor_telepon' => $nomorTelepon,
                'alamat' => $alamat
            ];

            $this->redirect(
                'index.php?page=pengguna-create'
            );

            return;
        }

        // Menghapus data formulir sebelumnya.
        unset(
            $_SESSION['error'],
            $_SESSION['errors'],
            $_SESSION['old']
        );

        // Menyimpan pesan keberhasilan.
        $_SESSION['success'] = $hasil['message'];

        // Kembali ke halaman daftar pengguna.
        $this->redirect(
            'index.php?page=pengguna'
        );
    }
        /**
     * Menampilkan halaman detail pengguna.
     */
    public function detail(): void
    {
        // Membatasi akses hanya untuk Admin.
        AuthMiddleware::requireRole(['Admin']);

        // Mengambil ID pengguna dari URL.
        $inputId = $_GET['id'] ?? '';

        $idPengguna = (
            is_string($inputId)
            && ctype_digit($inputId)
        ) ? (int) $inputId : 0;

        // Mengambil detail pengguna melalui Service.
        $pengguna = $this->userService
            ->getDetailPengguna($idPengguna);

        // Menangani pengguna yang tidak ditemukan.
        if ($pengguna === null) {
            $_SESSION['error'] =
                'Pengguna tidak ditemukan.';

            $this->redirect(
                'index.php?page=pengguna'
            );

            return;
        }

        // Menyiapkan informasi halaman.
        $pageTitle = 'Detail Pengguna - Hiking Rental';
        $dashboardTitle = 'Detail Pengguna';

        $user = Session::user();

        // Mengambil pesan notifikasi.
        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;

        unset(
            $_SESSION['success'],
            $_SESSION['error']
        );

        // Menampilkan halaman detail pengguna.
        require __DIR__
            . '/../Views/pengguna/detail.php';
    }
        /**
     * Menampilkan formulir edit pengguna.
     */
    public function edit(): void
    {
        // Membatasi akses hanya untuk Admin.
        AuthMiddleware::requireRole(['Admin']);

        // Mengambil ID pengguna dari URL.
        $inputId = $_GET['id'] ?? '';

        $idPengguna = (
            is_string($inputId)
            && ctype_digit($inputId)
        ) ? (int) $inputId : 0;

        // Mengambil informasi pengguna.
        $pengguna = $this->userService
            ->getDetailPengguna($idPengguna);

        // Memeriksa keberadaan pengguna.
        if ($pengguna === null) {
            $_SESSION['error'] =
                'Pengguna tidak ditemukan.';

            $this->redirect(
                'index.php?page=pengguna'
            );

            return;
        }

        // Melindungi akun Admin dari perubahan.
        if ($pengguna['nama_peran'] === 'Admin') {
            $_SESSION['error'] =
                'Akun Admin tidak dapat diubah melalui fitur ini.';

            $this->redirect(
                'index.php?page=pengguna-detail&id='
                . $idPengguna
            );

            return;
        }

        // Menyiapkan informasi halaman.
        $pageTitle = 'Edit Pengguna - Hiking Rental';
        $dashboardTitle = 'Edit Pengguna';

        $user = Session::user();

        // Mengambil pesan kesalahan.
        $error = $_SESSION['error'] ?? null;
        $errors = $_SESSION['errors'] ?? [];
        $old = $_SESSION['old'] ?? [];

        // Memastikan input sebelumnya berasal
        // dari pengguna yang sedang diedit.
        if (
            (int) ($old['id_pengguna'] ?? 0)
            !== $idPengguna
        ) {
            $old = [];
            $errors = [];
        }

        // Menghapus flash message dari session.
        unset(
            $_SESSION['error'],
            $_SESSION['errors'],
            $_SESSION['old']
        );

        // Menampilkan formulir edit pengguna.
        require __DIR__
            . '/../Views/pengguna/edit.php';
    }
        /**
     * Memproses perubahan informasi pengguna.
     */
    public function update(): void
    {
        // Membatasi akses hanya untuk Admin.
        AuthMiddleware::requireRole(['Admin']);

        // Memvalidasi request POST dan CSRF token.
        $this->validateRequest();

        // Mengambil ID pengguna dari formulir.
        $inputId = $this->getInput('id_pengguna');

        $idPengguna = ctype_digit($inputId)
            ? (int) $inputId
            : 0;

        // Memeriksa keberadaan pengguna.
        $pengguna = $this->userService
            ->getDetailPengguna($idPengguna);

        if ($pengguna === null) {
            $_SESSION['error'] =
                'Pengguna tidak ditemukan.';

            $this->redirect(
                'index.php?page=pengguna'
            );

            return;
        }

        // Melindungi akun Admin.
        if ($pengguna['nama_peran'] === 'Admin') {
            $_SESSION['error'] =
                'Akun Admin tidak dapat diubah melalui fitur ini.';

            $this->redirect(
                'index.php?page=pengguna-detail&id='
                . $idPengguna
            );

            return;
        }

        // Mengambil input formulir.
        $namaLengkap = trim(
            $this->getInput('nama_lengkap')
        );

        $email = strtolower(trim(
            $this->getInput('email')
        ));

        $nomorTelepon = trim(
            $this->getInput('nomor_telepon')
        );

        $alamat = trim(
            $this->getInput('alamat')
        );

        // Memanggil Service untuk memperbarui data.
        $hasil = $this->userService->editPengguna(
            $idPengguna,
            $namaLengkap,
            $email,
            $nomorTelepon,
            $alamat === '' ? null : $alamat
        );

        // Menangani kegagalan penyimpanan.
        if (!$hasil['success']) {
            $_SESSION['error'] = $hasil['message'];

            $_SESSION['errors'] = $hasil['errors'];

            $_SESSION['old'] = [
                'id_pengguna' => $idPengguna,
                'nama_lengkap' => $namaLengkap,
                'email' => $email,
                'nomor_telepon' => $nomorTelepon,
                'alamat' => $alamat
            ];

            $this->redirect(
                'index.php?page=pengguna-edit&id='
                . $idPengguna
            );

            return;
        }

        // Menghapus data formulir sebelumnya.
        unset(
            $_SESSION['error'],
            $_SESSION['errors'],
            $_SESSION['old']
        );

        // Menyimpan pesan keberhasilan.
        $_SESSION['success'] = $hasil['message'];

        // Kembali ke halaman detail pengguna.
        $this->redirect(
            'index.php?page=pengguna-detail&id='
            . $idPengguna
        );
    }
        /**
     * Memproses aktivasi dan nonaktivasi akun pengguna.
     */
    public function updateStatus(): void
    {
        // Membatasi akses hanya untuk Admin.
        AuthMiddleware::requireRole(['Admin']);

        // Memvalidasi request POST dan CSRF token.
        $this->validateRequest();

        // Mengambil ID pengguna dari formulir.
        $inputId = $this->getInput('id_pengguna');

        $idPengguna = ctype_digit($inputId)
            ? (int) $inputId
            : 0;

        // Mengambil status baru dari formulir.
        $inputStatus = $this->getInput('status_aktif');

        // Memastikan status hanya bernilai 0 atau 1.
        if (!in_array($inputStatus, ['0', '1'], true)) {
            $_SESSION['error'] =
                'Status pengguna tidak valid.';

            $this->redirect(
                'index.php?page=pengguna'
            );

            return;
        }

        $statusAktif = (int) $inputStatus;

        // Memeriksa keberadaan pengguna.
        $pengguna = $this->userService
            ->getDetailPengguna($idPengguna);

        if ($pengguna === null) {
            $_SESSION['error'] =
                'Pengguna tidak ditemukan.';

            $this->redirect(
                'index.php?page=pengguna'
            );

            return;
        }

        // Melindungi akun Admin.
        if ($pengguna['nama_peran'] === 'Admin') {
            $_SESSION['error'] =
                'Status akun Admin tidak dapat diubah.';

            $this->redirect(
                'index.php?page=pengguna-detail&id='
                . $idPengguna
            );

            return;
        }

        // Memanggil Service untuk mengubah status akun.
        $hasil = $this->userService
            ->ubahStatusPengguna(
                $idPengguna,
                $statusAktif
            );

        // Menyiapkan pesan notifikasi.
        unset(
            $_SESSION['success'],
            $_SESSION['error']
        );

        if ($hasil['success']) {
            $_SESSION['success'] = $hasil['message'];
        } else {
            $_SESSION['error'] = $hasil['message'];
        }

        // Kembali ke halaman detail pengguna.
        $this->redirect(
            'index.php?page=pengguna-detail&id='
            . $idPengguna
        );
    }
        /**
     * Mengambil input POST dalam bentuk string.
     */
    private function getInput(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value)
            ? $value
            : '';
    }
        /**
     * Memvalidasi metode request dan CSRF token.
     */
    private function validateRequest(): void
    {
        // Memastikan request menggunakan metode POST.
        if (
            ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
        ) {
            header('Allow: POST');
            http_response_code(405);

            exit('Metode request tidak diizinkan.');
        }

        // Mengambil CSRF token dari formulir.
        $token = $this->getInput('csrf_token');

        // Mengambil CSRF token dari session.
        $sessionToken = Session::csrfToken();

        // Memastikan CSRF token valid.
        if (
            $token === ''
            || $sessionToken === ''
            || !hash_equals($sessionToken, $token)
        ) {
            http_response_code(403);

            exit('CSRF token tidak valid.');
        }
    }
        /**
     * Mengarahkan pengguna ke halaman tujuan.
     */
    private function redirect(string $url): void
    {
        header('Location: ' . $url, true, 303);
        exit;
    }
}