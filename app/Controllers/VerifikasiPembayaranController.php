<?php

declare(strict_types=1);

require_once __DIR__
    . '/../Services/VerifikasiPembayaranService.php';

require_once __DIR__
    . '/../Middleware/AuthMiddleware.php';

class VerifikasiPembayaranController
{
    private VerifikasiPembayaranService $verifikasiService;

    /**
     * Inisialisasi Service Verifikasi Pembayaran.
     */
    public function __construct(PDO $connection)
    {
        $this->verifikasiService =
            new VerifikasiPembayaranService(
                $connection
            );
    }

    /**
     * Menampilkan daftar pembayaran pelanggan
     * untuk Petugas Administrasi.
     */
    public function index(): void
    {
        // Membatasi akses Petugas Administrasi.
        AuthMiddleware::requireRole([
            'Petugas Administrasi'
        ]);

        // Menyiapkan informasi halaman.
        $pageTitle =
            'Verifikasi Pembayaran - Hiking Rental';

        $dashboardTitle =
            'Verifikasi Pembayaran';

        $user = Session::user();

        // Mengambil parameter pencarian.
        $keyword = $_GET['keyword'] ?? '';

        $keyword = is_string($keyword)
            ? trim($keyword)
            : '';

        $keyword = mb_substr($keyword, 0, 150);

        // Mengambil parameter filter status.
        $filterStatus = $_GET['status'] ?? '';

        $daftarStatus = [
            'Menunggu Verifikasi',
            'Terverifikasi',
            'Ditolak'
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

        // Mengambil statistik pembayaran.
        $statistik = $this->verifikasiService
            ->getStatistik();

        // Mengambil daftar pembayaran pelanggan.
        $daftarPembayaran = $this->verifikasiService
            ->getDaftarVerifikasi(
                $keyword,
                $status
            );

        // Mengambil pesan notifikasi.
        $success = $_SESSION['verifikasi_success']
            ?? null;

        $error = $_SESSION['verifikasi_error']
            ?? null;

        // Menghapus flash message.
        unset(
            $_SESSION['verifikasi_success'],
            $_SESSION['verifikasi_error']
        );

        // Menampilkan halaman verifikasi pembayaran.
        require __DIR__
            . '/../Views/verifikasi_pembayaran/index.php';
    }
        /**
     * Menampilkan detail pembayaran pelanggan
     * untuk diperiksa oleh Petugas Administrasi.
     */
    public function detail(): void
    {
        // Membatasi akses Petugas Administrasi.
        AuthMiddleware::requireRole([
            'Petugas Administrasi'
        ]);

        // Mengambil ID pembayaran dari URL.
        $inputId = $_GET['id'] ?? '';

        $idPembayaran = (
            is_string($inputId)
            && ctype_digit($inputId)
        ) ? (int) $inputId : 0;

        // Mengambil detail pembayaran.
        $hasil = $this->verifikasiService
            ->getDetailPembayaran(
                $idPembayaran
            );

        // Memastikan pembayaran ditemukan.
        if ($hasil === null) {
            $_SESSION['verifikasi_error'] =
                'Pembayaran tidak ditemukan.';

            $this->redirect(
                'index.php?page=verifikasi-pembayaran'
            );

            return;
        }

        // Menyiapkan informasi halaman.
        $pageTitle =
            'Detail Pembayaran - Hiking Rental';

        $dashboardTitle =
            'Detail Verifikasi Pembayaran';

        $user = Session::user();

        // Menyiapkan data pembayaran.
        $pembayaran = $hasil['pembayaran'];

        $penyewaan = $hasil['penyewaan'];

        $totalTagihan = $hasil['total_tagihan'];

        $totalDibayar = $hasil['total_dibayar'];

        $nominalSesuai = $hasil['nominal_sesuai'];

        $buktiTersedia = $hasil['bukti_tersedia'];

        $bolehVerifikasi = $hasil['boleh_verifikasi'];

        // Mengambil pesan notifikasi.
        $success = $_SESSION['verifikasi_success']
            ?? null;

        $error = $_SESSION['verifikasi_error']
            ?? null;

        $errors = $_SESSION['verifikasi_errors']
            ?? [];

        $old = $_SESSION['verifikasi_old']
            ?? [];

        // Memastikan input lama sesuai pembayaran.
        if (
            (int) ($old['id_pembayaran'] ?? 0)
            !== $idPembayaran
        ) {
            $old = [];
            $errors = [];
        }

        // Menghapus flash message.
        unset(
            $_SESSION['verifikasi_success'],
            $_SESSION['verifikasi_error'],
            $_SESSION['verifikasi_errors'],
            $_SESSION['verifikasi_old']
        );

        // Menampilkan halaman detail pembayaran.
        require __DIR__
            . '/../Views/verifikasi_pembayaran/detail.php';
    }
        /**
     * Memproses persetujuan pembayaran
     * oleh Petugas Administrasi.
     */
    public function verifikasi(): void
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

        // Mengambil ID pembayaran dari formulir.
        $inputId = $this->getInput('id_pembayaran');

        $idPembayaran = ctype_digit($inputId)
            ? (int) $inputId
            : 0;

        // Memeriksa ID pembayaran.
        if ($idPembayaran <= 0) {
            $_SESSION['verifikasi_error'] =
                'ID pembayaran tidak valid.';

            $this->redirect(
                'index.php?page=verifikasi-pembayaran'
            );

            return;
        }

        // Mengambil catatan verifikasi.
        $catatan = trim(
            $this->getInput('catatan_verifikasi')
        );

        // Memanggil Service verifikasi pembayaran.
        $hasil = $this->verifikasiService
            ->verifikasiPembayaran(
                $idPembayaran,
                $idPetugas,
                $catatan === '' ? null : $catatan
            );

        // Menangani kegagalan verifikasi.
        if (!$hasil['success']) {
            $_SESSION['verifikasi_error'] =
                $hasil['message'];

            $_SESSION['verifikasi_errors'] =
                $hasil['errors'];

            $_SESSION['verifikasi_old'] = [
                'id_pembayaran' => $idPembayaran,
                'catatan_verifikasi' => $catatan,
                'aksi' => 'verifikasi'
            ];

        } else {
            // Menghapus data formulir sebelumnya.
            unset(
                $_SESSION['verifikasi_error'],
                $_SESSION['verifikasi_errors'],
                $_SESSION['verifikasi_old']
            );

            // Menyimpan pesan keberhasilan.
            $_SESSION['verifikasi_success'] =
                $hasil['message'];
        }

        // Kembali ke halaman detail pembayaran.
        $this->redirect(
            'index.php?page=verifikasi-pembayaran-detail&id='
            . $idPembayaran
        );
    }
        /**
     * Memproses penolakan pembayaran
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

        // Mengambil ID pembayaran dari formulir.
        $inputId = $this->getInput('id_pembayaran');

        $idPembayaran = ctype_digit($inputId)
            ? (int) $inputId
            : 0;

        // Memeriksa ID pembayaran.
        if ($idPembayaran <= 0) {
            $_SESSION['verifikasi_error'] =
                'ID pembayaran tidak valid.';

            $this->redirect(
                'index.php?page=verifikasi-pembayaran'
            );

            return;
        }

        // Mengambil alasan penolakan pembayaran.
        $alasan = trim(
            $this->getInput('catatan_verifikasi')
        );

        // Memanggil Service penolakan pembayaran.
        $hasil = $this->verifikasiService
            ->tolakPembayaran(
                $idPembayaran,
                $idPetugas,
                $alasan
            );

        // Menangani kegagalan penolakan.
        if (!$hasil['success']) {
            $_SESSION['verifikasi_error'] =
                $hasil['message'];

            $_SESSION['verifikasi_errors'] =
                $hasil['errors'];

            $_SESSION['verifikasi_old'] = [
                'id_pembayaran' => $idPembayaran,
                'catatan_verifikasi' => $alasan,
                'aksi' => 'tolak'
            ];

        } else {
            // Menghapus data formulir sebelumnya.
            unset(
                $_SESSION['verifikasi_error'],
                $_SESSION['verifikasi_errors'],
                $_SESSION['verifikasi_old']
            );

            // Menyimpan pesan keberhasilan.
            $_SESSION['verifikasi_success'] =
                $hasil['message'];
        }

        // Kembali ke halaman detail pembayaran.
        $this->redirect(
            'index.php?page=verifikasi-pembayaran-detail&id='
            . $idPembayaran
        );
    }
        /**
     * Menampilkan bukti transfer pelanggan
     * secara aman kepada Petugas Administrasi.
     */
    public function bukti(): void
    {
        // Membatasi akses Petugas Administrasi.
        AuthMiddleware::requireRole([
            'Petugas Administrasi'
        ]);

        // Mengambil identitas petugas dari session.
        $user = Session::user();

        $idPetugas = (int) (
            $user['id_pengguna'] ?? 0
        );

        // Mengambil ID pembayaran dari URL.
        $inputId = $_GET['id'] ?? '';

        $idPembayaran = (
            is_string($inputId)
            && ctype_digit($inputId)
        ) ? (int) $inputId : 0;

        // Mengambil informasi bukti transfer.
        $hasil = $this->verifikasiService
            ->getBuktiTransfer(
                $idPembayaran,
                $idPetugas
            );

        // Menangani file yang tidak ditemukan.
        if ($hasil === null) {
            http_response_code(404);

            exit('Bukti transfer tidak ditemukan.');
        }

        // Menentukan tipe gambar.
        header(
            'Content-Type: ' . $hasil['mime']
        );

        // Menampilkan gambar melalui browser.
        header(
            'Content-Disposition: inline; filename="'
            . $hasil['nama_file']
            . '"'
        );

        // Mencegah interpretasi tipe file berbeda.
        header(
            'X-Content-Type-Options: nosniff'
        );

        // Mencegah penyimpanan cache bukti transfer.
        header(
            'Cache-Control: private, no-store'
        );

        // Membaca file dari penyimpanan privat.
        readfile($hasil['path']);

        exit;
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
        // Memastikan request menggunakan metode POST.
        if (
            ($_SERVER['REQUEST_METHOD'] ?? '')
            !== 'POST'
        ) {
            header('Allow: POST');

            http_response_code(405);

            exit('Metode request tidak diizinkan.');
        }

        // Mengambil CSRF token dari formulir.
        $token = $this->getInput('csrf_token');

        // Memastikan CSRF token valid.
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