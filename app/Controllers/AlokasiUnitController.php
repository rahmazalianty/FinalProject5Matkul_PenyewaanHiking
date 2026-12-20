<?php

declare(strict_types=1);

require_once __DIR__
    . '/../Services/AlokasiUnitService.php';

require_once __DIR__
    . '/../Middleware/AuthMiddleware.php';

class AlokasiUnitController
{
    private AlokasiUnitService $alokasiService;

    /**
     * Inisialisasi Service Alokasi Unit.
     */
    public function __construct(PDO $connection)
    {
        $this->alokasiService =
            new AlokasiUnitService(
                $connection
            );
    }

    /**
     * Menampilkan daftar penyewaan yang
     * dapat diproses untuk alokasi unit.
     */
    public function index(): void
    {
        // Membatasi akses hanya Petugas Gudang.
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        // Menyiapkan informasi halaman.
        $pageTitle =
            'Alokasi Unit - Hiking Rental';

        $dashboardTitle =
            'Alokasi Unit Inventaris';

        $user = Session::user();

        // Mengambil parameter pencarian.
        $keyword = $_GET['keyword'] ?? '';

        $keyword = is_string($keyword)
            ? trim($keyword)
            : '';

        $keyword = mb_substr($keyword, 0, 150);

        // Mengambil daftar penyewaan.
        $daftarPenyewaan = $this->alokasiService
            ->getDaftarPenyewaan(
                $keyword
            );

        // Mengambil pesan notifikasi.
        $success = $_SESSION['alokasi_success']
            ?? null;

        $error = $_SESSION['alokasi_error']
            ?? null;

        // Menghapus flash message.
        unset(
            $_SESSION['alokasi_success'],
            $_SESSION['alokasi_error']
        );

        // Menampilkan halaman daftar alokasi.
        require __DIR__
            . '/../Views/alokasi_unit/index.php';
    }
        /**
     * Menampilkan detail penyewaan dan
     * pilihan unit inventaris yang tersedia.
     */
    public function detail(): void
    {
        // Membatasi akses hanya Petugas Gudang.
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        // Mengambil ID penyewaan dari URL.
        $inputId = $_GET['id'] ?? '';

        $idPenyewaan = (
            is_string($inputId)
            && ctype_digit($inputId)
        ) ? (int) $inputId : 0;

        // Mengambil detail alokasi melalui Service.
        $hasil = $this->alokasiService
            ->getDetailAlokasi(
                $idPenyewaan
            );

        // Memeriksa kelayakan penyewaan.
        if ($hasil === null) {
            $_SESSION['alokasi_error'] =
                'Penyewaan tidak ditemukan '
                . 'atau belum memenuhi syarat alokasi.';

            $this->redirect(
                'index.php?page=alokasi-unit'
            );

            return;
        }

        // Menyiapkan informasi halaman.
        $pageTitle =
            'Detail Alokasi Unit - Hiking Rental';

        $dashboardTitle =
            'Detail Alokasi Unit Inventaris';

        $user = Session::user();

        // Menyiapkan informasi penyewaan.
        $penyewaan = $hasil['penyewaan'];

        $pembayaran = $hasil['pembayaran'];

        $detailPeralatan = $hasil['detail_peralatan'];

        $daftarAlokasi = $hasil['daftar_alokasi'];

        // Menyiapkan informasi jumlah unit.
        $totalUnit = $hasil['total_unit'];

        $totalDialokasikan = $hasil['total_dialokasikan'];

        $totalSisa = $hasil['total_sisa'];

        $bolehAlokasi = $hasil['boleh_alokasi'];

        // Mengambil pesan notifikasi.
        $success = $_SESSION['alokasi_success']
            ?? null;

        $error = $_SESSION['alokasi_error']
            ?? null;

        $errors = $_SESSION['alokasi_errors']
            ?? [];

        $old = $_SESSION['alokasi_old']
            ?? [];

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
            $_SESSION['alokasi_success'],
            $_SESSION['alokasi_error'],
            $_SESSION['alokasi_errors'],
            $_SESSION['alokasi_old']
        );

        // Menampilkan halaman detail alokasi.
        require __DIR__
            . '/../Views/alokasi_unit/detail.php';
    }
        /**
     * Memproses penyimpanan pilihan unit inventaris
     * oleh Petugas Gudang.
     */
    public function store(): void
    {
        // Membatasi akses hanya Petugas Gudang.
        AuthMiddleware::requireRole([
            'Petugas Gudang'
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
            $_SESSION['alokasi_error'] =
                'ID penyewaan tidak valid.';

            $this->redirect(
                'index.php?page=alokasi-unit'
            );

            return;
        }

        // Mengambil pilihan unit dari formulir.
        $pilihanUnit = $_POST['pilihan_unit'] ?? [];

        if (!is_array($pilihanUnit)) {
            $pilihanUnit = [];
        }

        // Memanggil Service untuk memproses alokasi.
        $hasil = $this->alokasiService
            ->alokasikanUnit(
                $idPenyewaan,
                $idPetugas,
                $pilihanUnit
            );

        // Menangani kegagalan penyimpanan.
        if (!$hasil['success']) {
            $_SESSION['alokasi_error'] =
                $hasil['message'];

            $_SESSION['alokasi_errors'] =
                $hasil['errors'];

            // Menyiapkan pilihan unit sebelumnya.
            $pilihanLama = [];

            foreach (
                $pilihanUnit as $idDetail => $daftarUnit
            ) {

                if (!is_array($daftarUnit)) {
                    continue;
                }

                foreach ($daftarUnit as $idUnit) {

                    if (
                        is_string($idUnit)
                        && ctype_digit($idUnit)
                    ) {
                        $pilihanLama[$idDetail][] =
                            $idUnit;
                    }
                }
            }

            // Menyimpan input sebelumnya.
            $_SESSION['alokasi_old'] = [
                'id_penyewaan' => $idPenyewaan,
                'pilihan_unit' => $pilihanLama
            ];

        } else {
            // Menghapus data formulir sebelumnya.
            unset(
                $_SESSION['alokasi_error'],
                $_SESSION['alokasi_errors'],
                $_SESSION['alokasi_old']
            );

            // Menyimpan pesan keberhasilan.
            $_SESSION['alokasi_success'] =
                $hasil['message'];
        }

        // Kembali ke halaman detail alokasi.
        $this->redirect(
            'index.php?page=alokasi-unit-detail&id='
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