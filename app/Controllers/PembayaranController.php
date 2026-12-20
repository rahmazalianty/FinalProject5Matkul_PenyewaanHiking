<?php

declare(strict_types=1);

require_once __DIR__
    . '/../Services/PembayaranService.php';

require_once __DIR__
    . '/../Middleware/AuthMiddleware.php';

class PembayaranController
{
    private PembayaranService $pembayaranService;

    /**
     * Inisialisasi Service Pembayaran.
     */
    public function __construct(PDO $connection)
    {
        $this->pembayaranService =
            new PembayaranService(
                $connection
            );
    }
    /**
     * Menampilkan informasi tagihan
     * dan formulir pembayaran pelanggan.
     */
    public function index(): void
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

        // Mengambil informasi pembayaran.
        $hasil = $this->pembayaranService
            ->getInformasiPembayaran(
                $idPenyewaan,
                $idPelanggan
            );

        // Memeriksa keberadaan dan kepemilikan transaksi.
        if ($hasil === null) {
            $_SESSION['penyewaan_error'] =
                'Penyewaan tidak ditemukan.';

            $this->redirect(
                'index.php?page=penyewaan'
            );

            return;
        }

        // Menyiapkan informasi halaman.
        $pageTitle = 'Pembayaran Penyewaan - Hiking Rental';

        $dashboardTitle = 'Pembayaran Penyewaan';

        // Menyiapkan data pembayaran.
        $penyewaan = $hasil['penyewaan'];

        $totalTagihan = $hasil['total_tagihan'];

        $pembayaranAktif = $hasil['pembayaran_aktif'];

        $riwayatPembayaran = $hasil['riwayat_pembayaran'];

        $bolehUnggah = $hasil['boleh_unggah'];

        $pesan = $hasil['pesan'];

        // Mengambil pesan notifikasi.
        $success = $_SESSION['pembayaran_success'] ?? null;

        $error = $_SESSION['pembayaran_error'] ?? null;

        $errors = $_SESSION['pembayaran_errors'] ?? [];

        $old = $_SESSION['pembayaran_old'] ?? [];

        // Memastikan input lama sesuai transaksi.
        if (
            (int) ($old['id_penyewaan'] ?? 0)
            !== $idPenyewaan
        ) {
            $old = [];
            $errors = [];
        }

        // Menghapus flash message.
        unset(
            $_SESSION['pembayaran_success'],
            $_SESSION['pembayaran_error'],
            $_SESSION['pembayaran_errors'],
            $_SESSION['pembayaran_old']
        );

        // Menampilkan halaman pembayaran.
        require __DIR__
            . '/../Views/pembayaran/index.php';
    }
    /**
     * Memproses pembayaran dan unggahan
     * bukti transfer pelanggan.
     */
    public function store(): void
    {
        // Membatasi akses hanya untuk pelanggan.
        AuthMiddleware::requireRole(['Pelanggan']);

        // Memvalidasi request POST dan CSRF.
        $this->validateRequest();

        // Mengambil identitas pelanggan dari session.
        $user = Session::user();

        $idPelanggan = (int) (
            $user['id_pengguna'] ?? 0
        );

        // Mengambil ID penyewaan.
        $inputId = $this->getInput('id_penyewaan');

        $idPenyewaan = ctype_digit($inputId)
            ? (int) $inputId
            : 0;

        if ($idPenyewaan <= 0) {
            $_SESSION['penyewaan_error'] =
                'ID penyewaan tidak valid.';

            $this->redirect(
                'index.php?page=penyewaan'
            );

            return;
        }

        // Mengambil informasi pembayaran.
        $namaPengirim = trim(
            $this->getInput('nama_pengirim')
        );

        $bankPengirim = trim(
            $this->getInput('bank_pengirim')
        );

        $jumlahPembayaran = trim(
            $this->getInput('jumlah_pembayaran')
        );

        $tanggalTransfer = trim(
            $this->getInput('tanggal_transfer')
        );

        // Mengambil file bukti transfer.
        $file = $_FILES['bukti_transfer'] ?? [];

        if (!is_array($file)) {
            $file = [];
        }

        // Memanggil Service Pembayaran.
        $hasil = $this->pembayaranService
            ->unggahBuktiPembayaran(
                $idPenyewaan,
                $idPelanggan,
                $namaPengirim,
                $bankPengirim === ''
                    ? null
                    : $bankPengirim,
                $jumlahPembayaran,
                $tanggalTransfer,
                $file
            );

        // Menangani kegagalan pembayaran.
        if (!$hasil['success']) {
            $_SESSION['pembayaran_error'] =
                $hasil['message'];

            $_SESSION['pembayaran_errors'] =
                $hasil['errors'];

            // Menyimpan input sebelumnya.
            $_SESSION['pembayaran_old'] = [
                'id_penyewaan' => $idPenyewaan,
                'nama_pengirim' => $namaPengirim,
                'bank_pengirim' => $bankPengirim,
                'jumlah_pembayaran' => $jumlahPembayaran,
                'tanggal_transfer' => $tanggalTransfer
            ];

        } else {
            // Menghapus data formulir sebelumnya.
            unset(
                $_SESSION['pembayaran_error'],
                $_SESSION['pembayaran_errors'],
                $_SESSION['pembayaran_old']
            );

            // Menyimpan pesan keberhasilan.
            $_SESSION['pembayaran_success'] =
                $hasil['message'];
        }

        // Kembali ke halaman pembayaran.
        $this->redirect(
            'index.php?page=pembayaran&id='
            . $idPenyewaan
        );
    }
        /**
     * Menampilkan bukti transfer secara aman
     * kepada pelanggan pemilik pembayaran.
     */
    public function bukti(): void
    {
        // Membatasi akses hanya untuk pelanggan.
        AuthMiddleware::requireRole(['Pelanggan']);

        // Mengambil identitas pelanggan.
        $user = Session::user();

        $idPelanggan = (int) (
            $user['id_pengguna'] ?? 0
        );

        // Mengambil ID pembayaran dari URL.
        $inputId = $_GET['id'] ?? '';

        $idPembayaran = (
            is_string($inputId)
            && ctype_digit($inputId)
        ) ? (int) $inputId : 0;

        // Mengambil file milik pelanggan.
        $hasil = $this->pembayaranService
            ->getBuktiTransfer(
                $idPembayaran,
                $idPelanggan
            );

        // Menangani file yang tidak ditemukan
        // atau bukan milik pelanggan.
        if ($hasil === null) {
            http_response_code(404);

            exit('Bukti transfer tidak ditemukan.');
        }

        // Menentukan tipe gambar.
        header(
            'Content-Type: ' . $hasil['mime']
        );

        // Menampilkan gambar pada browser.
        header(
            'Content-Disposition: inline; filename="'
            . $hasil['nama_file']
            . '"'
        );

        // Mencegah interpretasi tipe file yang berbeda.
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