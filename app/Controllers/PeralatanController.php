<?php

declare(strict_types=1);

require_once __DIR__ . '/../Services/PeralatanService.php';
require_once __DIR__ . '/../Services/PhotoUploadService.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';

class PeralatanController
{
    private PeralatanService $peralatanService;
    private PhotoUploadService $photoUploadService;

    public function __construct(PDO $connection)
    {
        $this->peralatanService = new PeralatanService(
            $connection
        );

        $this->photoUploadService = new PhotoUploadService();
    }

    /**
     * Menampilkan daftar peralatan.
     */
    public function index(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $pageTitle = 'Pengelolaan Peralatan - Hiking Rental';
        $dashboardTitle = 'Pengelolaan Peralatan';
        $user = Session::user();

        $keyword = $_GET['keyword'] ?? '';

        $keyword = is_string($keyword)
            ? mb_substr(trim($keyword), 0, 150)
            : '';

        $idKategori = $this->parseId(
            $_GET['id_kategori'] ?? null
        );

        $idKategori = $idKategori > 0
            ? $idKategori
            : null;

        $status = $_GET['status_aktif'] ?? '';

        $statusAktif = in_array(
            $status,
            ['0', '1'],
            true
        ) ? (int) $status : null;

        $daftarKategori = $this->peralatanService
            ->getDaftarKategori();

        $statistik = $this->peralatanService
            ->getStatistik();

        $daftarPeralatan = $this->peralatanService
            ->getDaftarPeralatan(
                $keyword,
                $idKategori,
                $statusAktif
            );

        $success = $_SESSION['peralatan_success'] ?? null;
        $error = $_SESSION['peralatan_error'] ?? null;

        unset(
            $_SESSION['peralatan_success'],
            $_SESSION['peralatan_error']
        );

        require __DIR__ . '/../Views/peralatan/index.php';
    }

    /**
     * Menampilkan formulir tambah peralatan.
     */
    public function create(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $pageTitle = 'Tambah Peralatan - Hiking Rental';
        $dashboardTitle = 'Tambah Peralatan';
        $user = Session::user();

        $daftarKategori = $this->peralatanService
            ->getDaftarKategori(true);

        $error = $_SESSION['peralatan_error'] ?? null;
        $errors = $_SESSION['peralatan_errors'] ?? [];
        $old = $_SESSION['peralatan_old'] ?? [];

        if (isset($old['id_peralatan'])) {
            $old = [];
            $errors = [];
        }

        unset(
            $_SESSION['peralatan_error'],
            $_SESSION['peralatan_errors'],
            $_SESSION['peralatan_old']
        );

        require __DIR__ . '/../Views/peralatan/create.php';
    }

    /**
     * Memproses penambahan peralatan dan foto.
     */
    public function store(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $this->validateRequest();

        $data = $this->getFormData();

        // Memvalidasi dan menyimpan foto.
        $upload = $this->uploadFoto();

        if (!$upload['success']) {
            $_SESSION['peralatan_error'] =
                $upload['message'];

            $_SESSION['peralatan_errors'] = [
                'foto_peralatan' => $upload['message']
            ];

            $_SESSION['peralatan_old'] = $data;

            $this->redirect(
                'index.php?page=peralatan-create'
            );
        }

        $lokasiFoto = $upload['lokasi_foto'];

        // Menyimpan data peralatan ke database.
        $hasil = $this->peralatanService
            ->tambahPeralatan(
                $data['id_kategori'],
                $data['nama_peralatan'],
                $data['merek'],
                $data['deskripsi'],
                $data['spesifikasi'],
                $data['harga_sewa_per_hari'],
                $data['denda_per_hari'],
                $lokasiFoto
            );

        if (!$hasil['success']) {
            // Membersihkan foto jika penyimpanan gagal.
            $this->bersihkanFoto($lokasiFoto);

            $_SESSION['peralatan_error'] =
                $hasil['message'];

            $_SESSION['peralatan_errors'] =
                $hasil['errors'];

            $_SESSION['peralatan_old'] = $data;

            $this->redirect(
                'index.php?page=peralatan-create'
            );
        }

        unset(
            $_SESSION['peralatan_error'],
            $_SESSION['peralatan_errors'],
            $_SESSION['peralatan_old']
        );

        $_SESSION['peralatan_success'] =
            $hasil['message'];

        $this->redirect(
            'index.php?page=peralatan'
        );
    }

    /**
     * Menampilkan detail peralatan.
     */
    public function detail(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $idPeralatan = $this->parseId(
            $_GET['id'] ?? null
        );

        $peralatan = $this->peralatanService
            ->getDetailPeralatan($idPeralatan);

        if ($peralatan === null) {
            $_SESSION['peralatan_error'] =
                'Peralatan tidak ditemukan.';

            $this->redirect(
                'index.php?page=peralatan'
            );
        }

        $pageTitle = 'Detail Peralatan - Hiking Rental';
        $dashboardTitle = 'Detail Peralatan';
        $user = Session::user();

        $success = $_SESSION['peralatan_success'] ?? null;
        $error = $_SESSION['peralatan_error'] ?? null;

        unset(
            $_SESSION['peralatan_success'],
            $_SESSION['peralatan_error']
        );

        require __DIR__ . '/../Views/peralatan/detail.php';
    }

    /**
     * Menampilkan formulir edit peralatan.
     */
    public function edit(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $idPeralatan = $this->parseId(
            $_GET['id'] ?? null
        );

        $peralatan = $this->peralatanService
            ->getDetailPeralatan($idPeralatan);

        if ($peralatan === null) {
            $_SESSION['peralatan_error'] =
                'Peralatan tidak ditemukan.';

            $this->redirect(
                'index.php?page=peralatan'
            );
        }

        $pageTitle = 'Edit Peralatan - Hiking Rental';
        $dashboardTitle = 'Edit Peralatan';
        $user = Session::user();

        /*
         * Menampilkan kategori aktif serta kategori
         * asal peralatan, meskipun sudah nonaktif.
         */
        $semuaKategori = $this->peralatanService
            ->getDaftarKategori();

        $daftarKategori = array_values(
            array_filter(
                $semuaKategori,
                static function (
                    array $kategori
                ) use ($peralatan): bool {
                    return
                        (int) $kategori['status_aktif'] === 1
                        || (int) $kategori['id_kategori']
                            === (int) $peralatan['id_kategori'];
                }
            )
        );

        $error = $_SESSION['peralatan_error'] ?? null;
        $errors = $_SESSION['peralatan_errors'] ?? [];
        $old = $_SESSION['peralatan_old'] ?? [];

        if (
            (int) ($old['id_peralatan'] ?? 0)
            !== $idPeralatan
        ) {
            $old = [];
            $errors = [];
        }

        unset(
            $_SESSION['peralatan_error'],
            $_SESSION['peralatan_errors'],
            $_SESSION['peralatan_old']
        );

        require __DIR__ . '/../Views/peralatan/edit.php';
    }

    
    /**
     * Memproses perubahan informasi dan foto peralatan.
     */
    public function update(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $this->validateRequest();

        $idPeralatan = $this->parseId(
            $_POST['id_peralatan'] ?? null
        );

        $peralatan = $this->peralatanService
            ->getDetailPeralatan($idPeralatan);

        if ($peralatan === null) {
            $_SESSION['peralatan_error'] =
                'Peralatan tidak ditemukan.';

            $this->redirect(
                'index.php?page=peralatan'
            );
        }

        $data = $this->getFormData();

        // Menyimpan lokasi foto lama.
        $fotoLama = $peralatan['lokasi_foto'];

        // Memproses upload foto baru.
        $upload = $this->uploadFoto();

        if (!$upload['success']) {
            $_SESSION['peralatan_error'] =
                $upload['message'];

            $_SESSION['peralatan_errors'] = [
                'foto_peralatan' => $upload['message']
            ];

            $_SESSION['peralatan_old'] = array_merge(
                ['id_peralatan' => $idPeralatan],
                $data
            );

            $this->redirect(
                'index.php?page=peralatan-edit&id='
                . $idPeralatan
            );
        }

        $fotoBaru = $upload['lokasi_foto'];

        // Memperbarui informasi peralatan.
        $hasil = $this->peralatanService
            ->editPeralatan(
                $idPeralatan,
                $data['id_kategori'],
                $data['nama_peralatan'],
                $data['merek'],
                $data['deskripsi'],
                $data['spesifikasi'],
                $data['harga_sewa_per_hari'],
                $data['denda_per_hari'],
                $fotoBaru
            );

        if (!$hasil['success']) {
            // Hapus foto baru jika update gagal.
            $this->bersihkanFoto($fotoBaru);

            $_SESSION['peralatan_error'] =
                $hasil['message'];

            $_SESSION['peralatan_errors'] =
                $hasil['errors'];

            $_SESSION['peralatan_old'] = array_merge(
                ['id_peralatan' => $idPeralatan],
                $data
            );

            $this->redirect(
                'index.php?page=peralatan-edit&id='
                . $idPeralatan
            );
        }

        // Hapus foto lama setelah update berhasil.
        if (
            $fotoBaru !== null
            && $fotoLama !== $fotoBaru
        ) {
            $this->bersihkanFoto($fotoLama);
        }

        unset(
            $_SESSION['peralatan_error'],
            $_SESSION['peralatan_errors'],
            $_SESSION['peralatan_old']
        );

        $_SESSION['peralatan_success'] =
            $hasil['message'];

        $this->redirect(
            'index.php?page=peralatan-detail&id='
            . $idPeralatan
        );
    }

    /**
     * Mengaktifkan atau menonaktifkan peralatan.
     */
    public function updateStatus(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $this->validateRequest();

        $idPeralatan = $this->parseId(
            $_POST['id_peralatan'] ?? null
        );

        $status = $this->getInput('status_aktif');

        if (
            !in_array($status, ['0', '1'], true)
        ) {
            $_SESSION['peralatan_error'] =
                'Status peralatan tidak valid.';

            $this->redirect(
                'index.php?page=peralatan'
            );
        }

        $peralatan = $this->peralatanService
            ->getDetailPeralatan($idPeralatan);

        if ($peralatan === null) {
            $_SESSION['peralatan_error'] =
                'Peralatan tidak ditemukan.';

            $this->redirect(
                'index.php?page=peralatan'
            );
        }

        $hasil = $this->peralatanService
            ->ubahStatusPeralatan(
                $idPeralatan,
                (int) $status
            );

        unset(
            $_SESSION['peralatan_success'],
            $_SESSION['peralatan_error']
        );

        if ($hasil['success']) {
            $_SESSION['peralatan_success'] =
                $hasil['message'];
        } else {
            $_SESSION['peralatan_error'] =
                $hasil['message'];
        }

        $this->redirect(
            'index.php?page=peralatan-detail&id='
            . $idPeralatan
        );
    }
    
    /**
     * Menghapus peralatan dan membersihkan foto terkait.
     */
    public function delete(): void
    {
        AuthMiddleware::requireRole(['Admin']);

        $this->validateRequest();

        $idPeralatan = $this->parseId(
            $_POST['id_peralatan'] ?? null
        );

        $hasil = $this->peralatanService
            ->hapusPeralatan($idPeralatan);

        unset(
            $_SESSION['peralatan_success'],
            $_SESSION['peralatan_error']
        );

        if ($hasil['success']) {
            // Membersihkan foto setelah DELETE berhasil.
            $this->bersihkanFoto(
                $hasil['lokasi_foto'] ?? null
            );

            $_SESSION['peralatan_success'] =
                $hasil['message'];

        } else {
            $_SESSION['peralatan_error'] =
                $hasil['message'];
        }

        $this->redirect(
            'index.php?page=peralatan'
        );
    }

        /**
     * Memproses file foto dari formulir.
     */
    private function uploadFoto(): array
    {
        $file = $_FILES['foto_peralatan'] ?? null;

        if ($file !== null && !is_array($file)) {
            return [
                'success' => false,
                'message' => 'Data upload foto tidak valid.',
                'lokasi_foto' => null
            ];
        }

        return $this->photoUploadService->upload(
            $file
        );
    }

        /**
     * Membersihkan file foto yang tidak lagi diperlukan.
     */
    private function bersihkanFoto(
        ?string $lokasiFoto
    ): void {
        if (
            $lokasiFoto === null
            || $lokasiFoto === ''
        ) {
            return;
        }

        $hasil = $this->photoUploadService
            ->delete($lokasiFoto);

        if (!$hasil) {
            error_log(
                'PeralatanController: '
                . 'Pembersihan foto gagal.'
            );
        }
    }

    /**
     * Mengambil seluruh input formulir peralatan.
     */
    private function getFormData(): array
    {
        return [
            'id_kategori' => $this->parseId(
                $_POST['id_kategori'] ?? null
            ),

            'nama_peralatan' => trim(
                $this->getInput('nama_peralatan')
            ),

            'merek' => trim(
                $this->getInput('merek')
            ),

            'deskripsi' => trim(
                $this->getInput('deskripsi')
            ),

            'spesifikasi' => trim(
                $this->getInput('spesifikasi')
            ),

            'harga_sewa_per_hari' => trim(
                $this->getInput('harga_sewa_per_hari')
            ),

            'denda_per_hari' => trim(
                $this->getInput('denda_per_hari')
            )
        ];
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
