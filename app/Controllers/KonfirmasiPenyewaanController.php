<?php

declare(strict_types=1);

require_once __DIR__
    . '/../Services/KonfirmasiPenyewaanService.php';

require_once __DIR__
    . '/../Middleware/AuthMiddleware.php';

class KonfirmasiPenyewaanController
{
    private KonfirmasiPenyewaanService $konfirmasiService;

    /**
     * Inisialisasi Service Konfirmasi Penyewaan.
     */
    public function __construct(PDO $connection)
    {
        $this->konfirmasiService =
            new KonfirmasiPenyewaanService(
                $connection
            );
    }
        /**
     * Menampilkan daftar pengajuan penyewaan
     * untuk Petugas Administrasi.
     */
    public function index(): void
    {
        // Membatasi akses Petugas Administrasi.
        AuthMiddleware::requireRole([
            'Petugas Administrasi'
        ]);

        $pageTitle =
            'Pengajuan Penyewaan - Hiking Rental';

        $dashboardTitle =
            'Pengajuan Penyewaan';

        $user = Session::user();

        // Mengambil parameter pencarian.
        $keyword = $_GET['keyword'] ?? '';

        $keyword = is_string($keyword)
            ? trim($keyword)
            : '';

        $keyword = mb_substr($keyword, 0, 150);

        // Mengambil filter status.
        $filterStatus = $_GET['status'] ?? '';

        $daftarStatus = [
            'Menunggu',
            'Dikonfirmasi',
            'Aktif',
            'Dikembalikan',
            'Selesai',
            'Ditolak',
            'Dibatalkan'
        ];

        $status = null;

        if (
            is_string($filterStatus)
            && in_array(
                $filterStatus,
                $daftarStatus,
                true
            )
        ) {
            $status = $filterStatus;
        }

        // Mengambil statistik pengajuan.
        $statistik = $this->konfirmasiService
            ->getStatistik();

        // Mengambil daftar pengajuan.
        $daftarPengajuan = $this->konfirmasiService
            ->getDaftarPengajuan(
                $keyword,
                $status
            );

        // Mengambil pesan notifikasi.
        $success = $_SESSION['konfirmasi_success'] ?? null;

        $error = $_SESSION['konfirmasi_error'] ?? null;

        // Menghapus flash message.
        unset(
            $_SESSION['konfirmasi_success'],
            $_SESSION['konfirmasi_error']
        );

        // Menampilkan halaman pengajuan penyewaan.
        require __DIR__
            . '/../Views/konfirmasi_penyewaan/index.php';
    }
        /**
     * Menampilkan detail pengajuan penyewaan
     * untuk Petugas Administrasi.
     */
    public function detail(): void
    {
        // Membatasi akses Petugas Administrasi.
        AuthMiddleware::requireRole([
            'Petugas Administrasi'
        ]);

        // Mengambil ID penyewaan dari URL.
        $inputId = $_GET['id'] ?? '';

        $idPenyewaan = (
            is_string($inputId)
            && ctype_digit($inputId)
        ) ? (int) $inputId : 0;

        // Mengambil detail pengajuan.
        $hasil = $this->konfirmasiService
            ->getDetailPengajuan(
                $idPenyewaan
            );

        // Memeriksa keberadaan pengajuan.
        if ($hasil === null) {
            $_SESSION['konfirmasi_error'] =
                'Pengajuan penyewaan tidak ditemukan.';

            $this->redirect(
                'index.php?page=konfirmasi-penyewaan'
            );

            return;
        }

        // Menyiapkan informasi halaman.
        $pageTitle =
            'Detail Pengajuan - Hiking Rental';

        $dashboardTitle =
            'Detail Pengajuan Penyewaan';

        $user = Session::user();

        // Menyiapkan data pengajuan.
        $penyewaan = $hasil['penyewaan'];

        $detailPeralatan = $hasil['detail_peralatan'];

        $riwayatStatus = $hasil['riwayat_status'];

        $kelayakanPenyelesaian = $hasil['kelayakan_penyelesaian'];

        // Mengambil pesan notifikasi.
        $success = $_SESSION['konfirmasi_success'] ?? null;

        $error = $_SESSION['konfirmasi_error'] ?? null;

        $errors = $_SESSION['konfirmasi_errors'] ?? [];

        $old = $_SESSION['konfirmasi_old'] ?? [];

        // Memastikan input lama sesuai dengan transaksi.
        if (
            (int) ($old['id_penyewaan'] ?? 0)
            !== $idPenyewaan
        ) {
            $old = [];
            $errors = [];
        }

        // Menghapus flash message.
        unset(
            $_SESSION['konfirmasi_success'],
            $_SESSION['konfirmasi_error'],
            $_SESSION['konfirmasi_errors'],
            $_SESSION['konfirmasi_old']
        );

        // Menampilkan halaman detail pengajuan.
        require __DIR__
            . '/../Views/konfirmasi_penyewaan/detail.php';
    }
        /**
     * Memproses konfirmasi pengajuan
     * oleh Petugas Administrasi.
     */
    public function konfirmasi(): void
    {
        // Membatasi akses Petugas Administrasi.
        AuthMiddleware::requireRole([
            'Petugas Administrasi'
        ]);

        // Memvalidasi request POST dan CSRF token.
        $this->validateRequest();

        // Mengambil identitas petugas dari session.
        $user = Session::user();

        $idPetugas = (int) (
            $user['id_pengguna'] ?? 0
        );

        // Mengambil ID penyewaan dari formulir.
        $inputId = $this->getInput('id_penyewaan');

        $idPenyewaan = ctype_digit($inputId)
            ? (int) $inputId
            : 0;

        // Memeriksa ID penyewaan.
        if ($idPenyewaan <= 0) {
            $_SESSION['konfirmasi_error'] =
                'ID penyewaan tidak valid.';

            $this->redirect(
                'index.php?page=konfirmasi-penyewaan'
            );

            return;
        }

        // Memanggil Service Konfirmasi.
        $hasil = $this->konfirmasiService
            ->konfirmasiPengajuan(
                $idPenyewaan,
                $idPetugas
            );

        // Menangani hasil proses konfirmasi.
        if (!$hasil['success']) {
            $_SESSION['konfirmasi_error'] =
                $hasil['message'];
        } else {
            unset(
                $_SESSION['konfirmasi_error'],
                $_SESSION['konfirmasi_errors'],
                $_SESSION['konfirmasi_old']
            );

            $_SESSION['konfirmasi_success'] =
                $hasil['message'];
        }

        // Kembali ke halaman detail pengajuan.
        $this->redirect(
            'index.php?page=konfirmasi-penyewaan-detail&id='
            . $idPenyewaan
        );
    }
        /**
     * Memproses penolakan pengajuan
     * oleh Petugas Administrasi.
     */
    public function tolak(): void
    {
        // Membatasi akses Petugas Administrasi.
        AuthMiddleware::requireRole([
            'Petugas Administrasi'
        ]);

        // Memvalidasi request POST dan CSRF token.
        $this->validateRequest();

        // Mengambil identitas petugas dari session.
        $user = Session::user();

        $idPetugas = (int) (
            $user['id_pengguna'] ?? 0
        );

        // Mengambil ID penyewaan.
        $inputId = $this->getInput('id_penyewaan');

        $idPenyewaan = ctype_digit($inputId)
            ? (int) $inputId
            : 0;

        // Memeriksa ID penyewaan.
        if ($idPenyewaan <= 0) {
            $_SESSION['konfirmasi_error'] =
                'ID penyewaan tidak valid.';

            $this->redirect(
                'index.php?page=konfirmasi-penyewaan'
            );

            return;
        }

        // Mengambil alasan penolakan.
        $alasan = trim(
            $this->getInput('alasan')
        );

        // Memanggil Service penolakan.
        $hasil = $this->konfirmasiService
            ->tolakPengajuan(
                $idPenyewaan,
                $idPetugas,
                $alasan
            );

        // Menangani kegagalan penolakan.
        if (!$hasil['success']) {
            $_SESSION['konfirmasi_error'] =
                $hasil['message'];

            $_SESSION['konfirmasi_errors'] =
                $hasil['errors'];

            $_SESSION['konfirmasi_old'] = [
                'id_penyewaan' => $idPenyewaan,
                'alasan' => $alasan
            ];

        } else {
            // Menghapus data sebelumnya.
            unset(
                $_SESSION['konfirmasi_error'],
                $_SESSION['konfirmasi_errors'],
                $_SESSION['konfirmasi_old']
            );

            // Menyimpan pesan keberhasilan.
            $_SESSION['konfirmasi_success'] =
                $hasil['message'];
        }

        // Kembali ke halaman detail pengajuan.
        $this->redirect(
            'index.php?page=konfirmasi-penyewaan-detail&id='
            . $idPenyewaan
        );
    }
    /**
     * Memproses penyelesaian transaksi penyewaan
     * oleh Petugas Administrasi.
     */
    public function selesaikan(): void
    {
        AuthMiddleware::requireRole([
            'Petugas Administrasi'
        ]);

        $this->validateRequest();

        $user = Session::user();

        $idPetugas = (int) (
            $user['id_pengguna'] ?? 0
        );

        $inputId = $this->getInput('id_penyewaan');

        $idPenyewaan = ctype_digit($inputId)
            ? (int) $inputId
            : 0;

        if ($idPenyewaan <= 0) {
            $_SESSION['konfirmasi_error'] =
                'ID penyewaan tidak valid.';

            $this->redirect(
                'index.php?page=konfirmasi-penyewaan'
            );

            return;
        }

        $hasil = $this->konfirmasiService
            ->selesaikanPenyewaan(
                $idPenyewaan,
                $idPetugas
            );

        if (!$hasil['success']) {
            $_SESSION['konfirmasi_error'] =
                $hasil['message'];
        } else {
            unset(
                $_SESSION['konfirmasi_error'],
                $_SESSION['konfirmasi_errors'],
                $_SESSION['konfirmasi_old']
            );

            $_SESSION['konfirmasi_success'] =
                $hasil['message'];
        }

        $this->redirect(
            'index.php?page=konfirmasi-penyewaan-detail&id='
            . $idPenyewaan
        );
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