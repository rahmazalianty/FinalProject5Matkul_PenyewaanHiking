<?php

declare(strict_types=1);

require_once __DIR__ . '/../Services/KategoriService.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';

class KategoriController
{
    private KategoriService $kategoriService;

    public function __construct(PDO $connection)
    {
        $this->kategoriService = new KategoriService(
            $connection
        );
    }

    /**
     * Menampilkan daftar kategori.
     */
    public function index(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $pageTitle = 'Pengelolaan Kategori - Hiking Rental';
        $dashboardTitle = 'Pengelolaan Kategori';
        $user = Session::user();

        $keyword = $_GET['keyword'] ?? '';

        $keyword = is_string($keyword)
            ? mb_substr(trim($keyword), 0, 100)
            : '';

        $status = $_GET['status_aktif'] ?? '';

        $statusAktif = in_array(
            $status,
            ['0', '1'],
            true
        ) ? (int) $status : null;

        $statistik = $this->kategoriService
            ->getStatistik();

        $daftarKategori = $this->kategoriService
            ->getDaftarKategori(
                $keyword,
                $statusAktif
            );

        $success = $_SESSION['kategori_success'] ?? null;
        $error = $_SESSION['kategori_error'] ?? null;

        unset(
            $_SESSION['kategori_success'],
            $_SESSION['kategori_error']
        );

        require __DIR__ . '/../Views/kategori/index.php';
    }

    /**
     * Menampilkan formulir tambah kategori.
     */
    public function create(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $pageTitle = 'Tambah Kategori - Hiking Rental';
        $dashboardTitle = 'Tambah Kategori';
        $user = Session::user();

        $error = $_SESSION['kategori_error'] ?? null;

        $errors =
            $_SESSION['kategori_errors'] ?? [];

        $old =
            $_SESSION['kategori_old'] ?? [];

        unset(
            $_SESSION['kategori_error'],
            $_SESSION['kategori_errors'],
            $_SESSION['kategori_old']
        );

        require __DIR__ . '/../Views/kategori/create.php';
    }

    /**
     * Memproses penambahan kategori.
     */
    public function store(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $this->validateRequest();

        $namaKategori = trim(
            $this->getInput('nama_kategori')
        );

        $deskripsi = trim(
            $this->getInput('deskripsi')
        );

        $hasil = $this->kategoriService
            ->tambahKategori(
                $namaKategori,
                $deskripsi
            );

        if (!$hasil['success']) {
            $_SESSION['kategori_error'] =
                $hasil['message'];

            $_SESSION['kategori_errors'] =
                $hasil['errors'];

            $_SESSION['kategori_old'] = [
                'nama_kategori' => $namaKategori,
                'deskripsi' => $deskripsi
            ];

            $this->redirect(
                'index.php?page=kategori-create'
            );
        }

        unset(
            $_SESSION['kategori_error'],
            $_SESSION['kategori_errors'],
            $_SESSION['kategori_old']
        );

        $_SESSION['kategori_success'] =
            $hasil['message'];

        $this->redirect(
            'index.php?page=kategori'
        );
    }

    /**
     * Menampilkan detail kategori.
     */
    public function detail(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $idKategori = $this->parseId(
            $_GET['id'] ?? null
        );

        $kategori = $this->kategoriService
            ->getDetailKategori($idKategori);

        if ($kategori === null) {
            $_SESSION['kategori_error'] =
                'Kategori tidak ditemukan.';

            $this->redirect(
                'index.php?page=kategori'
            );
        }

        $pageTitle = 'Detail Kategori - Hiking Rental';
        $dashboardTitle = 'Detail Kategori';
        $user = Session::user();

        $success = $_SESSION['kategori_success'] ?? null;
        $error = $_SESSION['kategori_error'] ?? null;

        unset(
            $_SESSION['kategori_success'],
            $_SESSION['kategori_error']
        );

        require __DIR__ . '/../Views/kategori/detail.php';
    }

    /**
     * Menampilkan formulir edit kategori.
     */
    public function edit(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $idKategori = $this->parseId(
            $_GET['id'] ?? null
        );

        $kategori = $this->kategoriService
            ->getDetailKategori($idKategori);

        if ($kategori === null) {
            $_SESSION['kategori_error'] =
                'Kategori tidak ditemukan.';

            $this->redirect(
                'index.php?page=kategori'
            );
        }

        $pageTitle = 'Edit Kategori - Hiking Rental';
        $dashboardTitle = 'Edit Kategori';
        $user = Session::user();

        $error =
            $_SESSION['kategori_error'] ?? null;

        $errors =
            $_SESSION['kategori_errors'] ?? [];

        $old =
            $_SESSION['kategori_old'] ?? [];

        if (
            (int) ($old['id_kategori'] ?? 0)
            !== $idKategori
        ) {
            $old = [];
            $errors = [];
        }

        unset(
            $_SESSION['kategori_error'],
            $_SESSION['kategori_errors'],
            $_SESSION['kategori_old']
        );

        require __DIR__ . '/../Views/kategori/edit.php';
    }

    /**
     * Memproses perubahan informasi kategori.
     */
    public function update(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $this->validateRequest();

        $idKategori = $this->parseId(
            $_POST['id_kategori'] ?? null
        );

        $kategori = $this->kategoriService
            ->getDetailKategori($idKategori);

        if ($kategori === null) {
            $_SESSION['kategori_error'] =
                'Kategori tidak ditemukan.';

            $this->redirect(
                'index.php?page=kategori'
            );
        }

        $namaKategori = trim(
            $this->getInput('nama_kategori')
        );

        $deskripsi = trim(
            $this->getInput('deskripsi')
        );

        $hasil = $this->kategoriService
            ->editKategori(
                $idKategori,
                $namaKategori,
                $deskripsi
            );

        if (!$hasil['success']) {
            $_SESSION['kategori_error'] =
                $hasil['message'];

            $_SESSION['kategori_errors'] =
                $hasil['errors'];

            $_SESSION['kategori_old'] = [
                'id_kategori' => $idKategori,
                'nama_kategori' => $namaKategori,
                'deskripsi' => $deskripsi
            ];

            $this->redirect(
                'index.php?page=kategori-edit&id='
                . $idKategori
            );
        }

        unset(
            $_SESSION['kategori_error'],
            $_SESSION['kategori_errors'],
            $_SESSION['kategori_old']
        );

        $_SESSION['kategori_success'] =
            $hasil['message'];

        $this->redirect(
            'index.php?page=kategori-detail&id='
            . $idKategori
        );
    }

    /**
     * Mengaktifkan atau menonaktifkan kategori.
     */
    public function updateStatus(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $this->validateRequest();

        $idKategori = $this->parseId(
            $_POST['id_kategori'] ?? null
        );

        $status = $this->getInput('status_aktif');

        if (
            !in_array($status, ['0', '1'], true)
        ) {
            $_SESSION['kategori_error'] =
                'Status kategori tidak valid.';

            $this->redirect(
                'index.php?page=kategori'
            );
        }

        $kategori = $this->kategoriService
            ->getDetailKategori($idKategori);

        if ($kategori === null) {
            $_SESSION['kategori_error'] =
                'Kategori tidak ditemukan.';

            $this->redirect(
                'index.php?page=kategori'
            );
        }

        $hasil = $this->kategoriService
            ->ubahStatusKategori(
                $idKategori,
                (int) $status
            );

        unset(
            $_SESSION['kategori_success'],
            $_SESSION['kategori_error']
        );

        if ($hasil['success']) {
            $_SESSION['kategori_success'] =
                $hasil['message'];
        } else {
            $_SESSION['kategori_error'] =
                $hasil['message'];
        }

        $this->redirect(
            'index.php?page=kategori-detail&id='
            . $idKategori
        );
    }

    /**
     * Memproses penghapusan permanen kategori.
     */
    public function delete(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $this->validateRequest();

        $idKategori = $this->parseId(
            $_POST['id_kategori'] ?? null
        );

        $hasil = $this->kategoriService
            ->hapusKategori($idKategori);

        unset(
            $_SESSION['kategori_success'],
            $_SESSION['kategori_error']
        );

        if ($hasil['success']) {
            $_SESSION['kategori_success'] =
                $hasil['message'];
        } else {
            $_SESSION['kategori_error'] =
                $hasil['message'];
        }

        $this->redirect(
            'index.php?page=kategori'
        );
    }

    /**
     * Mengambil input POST dengan aman.
     */
    private function getInput(
        string $key
    ): string {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    /**
     * Memvalidasi parameter ID.
     */
    private function parseId(
        mixed $value
    ): int {
        if (
            !is_string($value)
            || !ctype_digit($value)
        ) {
            return 0;
        }

        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 2147483647
                ]
            ]
        );

        return $id === false ? 0 : $id;
    }

    /**
     * Memastikan request menggunakan POST
     * dan memiliki CSRF Token yang valid.
     */
    private function validateRequest(): void
    {
        if (
            ($_SERVER['REQUEST_METHOD'] ?? '')
            !== 'POST'
        ) {
            header('Allow: POST');
            http_response_code(405);

            exit('Metode request tidak diizinkan.');
        }

        $token = $this->getInput('csrf_token');
        $sessionToken = Session::csrfToken();

        if (
            $token === ''
            || !hash_equals($sessionToken, $token)
        ) {
            http_response_code(403);

            exit('CSRF Token tidak valid.');
        }
    }

    /**
     * Mengarahkan pengguna ke halaman lain.
     */
    private function redirect(
        string $url
    ): void {
        header(
            'Location: ' . $url,
            true,
            303
        );

        exit;
    }
}
