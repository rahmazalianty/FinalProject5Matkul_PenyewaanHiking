<?php

declare(strict_types=1);

require_once __DIR__
    . '/../Services/PenyewaanService.php';

require_once __DIR__
    . '/../Services/KatalogService.php';

require_once __DIR__
    . '/../Middleware/AuthMiddleware.php';

class PenyewaanController
{
    private PenyewaanService $penyewaanService;

    private KatalogService $katalogService;

    /**
     * Inisialisasi Service Penyewaan
     * dan Service Katalog.
     */
    public function __construct(PDO $connection)
    {
        $this->penyewaanService = new PenyewaanService(
            $connection
        );

        $this->katalogService = new KatalogService(
            $connection
        );
    }
        /**
     * Menampilkan formulir pengajuan penyewaan.
     */
    public function create(): void
    {
        // Membatasi akses hanya untuk pelanggan.
        AuthMiddleware::requireRole(['Pelanggan']);

        $pageTitle = 'Pengajuan Penyewaan - Hiking Rental';
        $dashboardTitle = 'Pengajuan Penyewaan';

        $user = Session::user();

        // Mengambil peralatan aktif dari katalog.
        $daftarPeralatan = $this->katalogService
            ->getKatalog();

        // Mengambil data dari halaman katalog.
        $inputId = $_GET['id'] ?? '';

        $idPeralatan = (
            is_string($inputId)
            && ctype_digit($inputId)
        ) ? (int) $inputId : 0;

        $tanggalMulai = $_GET['tanggal_mulai']
            ?? date('Y-m-d');

        $tanggalSelesai = $_GET['tanggal_selesai']
            ?? date('Y-m-d');

        $tanggalMulai = is_string($tanggalMulai)
            ? $tanggalMulai
            : date('Y-m-d');

        $tanggalSelesai = is_string($tanggalSelesai)
            ? $tanggalSelesai
            : date('Y-m-d');

        $inputJumlah = $_GET['jumlah'] ?? '1';

        $jumlah = (
            is_string($inputJumlah)
            && ctype_digit($inputJumlah)
            && (int) $inputJumlah > 0
            && (int) $inputJumlah <= 2147483647
        ) ? (int) $inputJumlah : 1;

        // Menyiapkan peralatan yang dipilih.
        $peralatanDipilih = [];

        $idPeralatanValid = array_map(
            'intval',
            array_column(
                $daftarPeralatan,
                'id_peralatan'
            )
        );

        if (
            in_array(
                $idPeralatan,
                $idPeralatanValid,
                true
            )
        ) {
            $peralatanDipilih[] = [
                'id_peralatan' => $idPeralatan,
                'jumlah' => $jumlah
            ];
        }

        // Mengambil pesan kesalahan.
        $error = $_SESSION['penyewaan_error'] ?? null;

        $errors = $_SESSION['penyewaan_errors'] ?? [];

        $old = $_SESSION['penyewaan_old'] ?? [];

        // Menyiapkan data formulir sebelumnya.
        $tanggalMulai = $old['tanggal_mulai']
            ?? $tanggalMulai;

        $tanggalSelesai = $old['tanggal_selesai']
            ?? $tanggalSelesai;

        $peralatanDipilih = $old['peralatan']
            ?? $peralatanDipilih;

        $catatan = $old['catatan'] ?? '';

        // Menghapus flash message.
        unset(
            $_SESSION['penyewaan_error'],
            $_SESSION['penyewaan_errors'],
            $_SESSION['penyewaan_old']
        );

        // Menampilkan formulir pengajuan.
        require __DIR__
            . '/../Views/penyewaan/create.php';
    }
        /**
     * Memproses pengiriman pengajuan penyewaan.
     */
    public function store(): void
    {
        // Membatasi akses hanya untuk pelanggan.
        AuthMiddleware::requireRole(['Pelanggan']);

        // Memvalidasi request POST dan CSRF token.
        $this->validateRequest();

        // Mengambil identitas pelanggan dari session.
        $user = Session::user();

        $idPelanggan = (int) (
            $user['id_pengguna'] ?? 0
        );

        // Mengambil data formulir.
        $tanggalMulai = trim(
            $this->getInput('tanggal_mulai')
        );

        $tanggalSelesai = trim(
            $this->getInput('tanggal_selesai')
        );

        $catatan = trim(
            $this->getInput('catatan')
        );

        $daftarPeralatan = $_POST['peralatan'] ?? [];

        if (!is_array($daftarPeralatan)) {
            $daftarPeralatan = [];
        }

        // Memanggil Service Penyewaan.
        $hasil = $this->penyewaanService
            ->ajukanPenyewaan(
                $idPelanggan,
                $tanggalMulai,
                $tanggalSelesai,
                $daftarPeralatan,
                $catatan === '' ? null : $catatan
            );

        // Menangani kegagalan pengajuan.
        if (!$hasil['success']) {
            $_SESSION['penyewaan_error'] =
                $hasil['message'];

            $_SESSION['penyewaan_errors'] =
                $hasil['errors'];

            // Menyiapkan input peralatan sebelumnya.
            $peralatanLama = [];

            foreach ($daftarPeralatan as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $id = $item['id_peralatan'] ?? '';
                $jumlah = $item['jumlah'] ?? '';

                $peralatanLama[] = [
                    'id_peralatan' =>
                        is_string($id) ? $id : '',
                    'jumlah' =>
                        is_string($jumlah) ? $jumlah : ''
                ];
            }

            // Menyimpan input sebelumnya.
            $_SESSION['penyewaan_old'] = [
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
                'peralatan' => $peralatanLama,
                'catatan' => $catatan
            ];

            $this->redirect(
                'index.php?page=penyewaan-create'
            );

            return;
        }

        // Menghapus data formulir sebelumnya.
        unset(
            $_SESSION['penyewaan_error'],
            $_SESSION['penyewaan_errors'],
            $_SESSION['penyewaan_old']
        );

        // Menyimpan pesan keberhasilan.
        $_SESSION['penyewaan_success'] =
            $hasil['message'];

        // Mengarahkan pelanggan ke detail transaksi.
        $this->redirect(
            'index.php?page=penyewaan-detail&id='
            . (int) $hasil['id_penyewaan']
        );
    }
        /**
     * Menampilkan halaman riwayat
     * penyewaan pelanggan.
     */
    public function index(): void
    {
        // Membatasi akses hanya untuk pelanggan.
        AuthMiddleware::requireRole(['Pelanggan']);

        $pageTitle = 'Riwayat Penyewaan - Hiking Rental';
        $dashboardTitle = 'Riwayat Penyewaan';

        // Mengambil informasi pelanggan.
        $user = Session::user();

        $idPelanggan = (int) (
            $user['id_pengguna'] ?? 0
        );

        // Mengambil daftar penyewaan pelanggan.
        $daftarPenyewaan = $this->penyewaanService
            ->getRiwayatPenyewaan(
                $idPelanggan
            );

        // Mengambil pesan notifikasi.
        $success = $_SESSION['penyewaan_success'] ?? null;

        $error = $_SESSION['penyewaan_error'] ?? null;

        // Menghapus flash message.
        unset(
            $_SESSION['penyewaan_success'],
            $_SESSION['penyewaan_error']
        );

        // Menampilkan halaman riwayat penyewaan.
        require __DIR__
            . '/../Views/penyewaan/index.php';
    }
        /**
     * Menampilkan detail penyewaan
     * milik pelanggan.
     */
    public function detail(): void
    {
        // Membatasi akses hanya untuk pelanggan.
        AuthMiddleware::requireRole(['Pelanggan']);

        // Mengambil informasi pelanggan.
        $user = Session::user();

        $idPelanggan = (int) (
            $user['id_pengguna'] ?? 0
        );

        // Mengambil ID penyewaan dari URL.
        $inputId = $_GET['id'] ?? '';

        $idPenyewaan = (
            is_string($inputId)
            && ctype_digit($inputId)
        ) ? (int) $inputId : 0;

        // Mengambil detail penyewaan.
        $hasil = $this->penyewaanService
            ->getDetailPenyewaan(
                $idPenyewaan,
                $idPelanggan
            );

        // Menangani transaksi tidak ditemukan
        // atau bukan milik pelanggan.
        if ($hasil === null) {
            $_SESSION['penyewaan_error'] =
                'Penyewaan tidak ditemukan.';

            $this->redirect(
                'index.php?page=penyewaan'
            );

            return;
        }

        // Menyiapkan data detail transaksi.
        $penyewaan = $hasil['penyewaan'];

        $detailPeralatan = $hasil['detail_peralatan'];

        $riwayatStatus = $hasil['riwayat_status'];

        // Menyiapkan informasi halaman.
        $pageTitle = 'Detail Penyewaan - Hiking Rental';
        $dashboardTitle = 'Detail Penyewaan';

        // Mengambil pesan notifikasi.
        $success = $_SESSION['penyewaan_success'] ?? null;

        $error = $_SESSION['penyewaan_error'] ?? null;

        // Menghapus flash message.
        unset(
            $_SESSION['penyewaan_success'],
            $_SESSION['penyewaan_error']
        );

        // Menampilkan halaman detail penyewaan.
        require __DIR__
            . '/../Views/penyewaan/detail.php';
    }
        /**
     * Mengambil input POST secara aman.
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
        if (
            ($_SERVER['REQUEST_METHOD'] ?? '')
            !== 'POST'
        ) {
            header('Allow: POST');

            http_response_code(405);

            exit('Metode request tidak diizinkan.');
        }

        $token = $this->getInput('csrf_token');

        if (
            $token === ''
            || !hash_equals(
                Session::csrfToken(),
                $token
            )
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