<?php

declare(strict_types=1);

require_once __DIR__
    . '/../Services/PenyerahanService.php';

require_once __DIR__
    . '/../Middleware/AuthMiddleware.php';

class PenyerahanController
{
    private PenyerahanService $penyerahanService;

    /**
     * Inisialisasi Service Penyerahan.
     */
    public function __construct(PDO $connection)
    {
        $this->penyerahanService =
            new PenyerahanService(
                $connection
            );
    }

    /**
     * Menampilkan daftar penyewaan yang dapat
     * diproses untuk pemeriksaan dan penyerahan.
     */
    public function index(): void
    {
        // Membatasi akses hanya Petugas Gudang.
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        // Menyiapkan informasi halaman.
        $pageTitle =
            'Penyerahan Peralatan - Hiking Rental';

        $dashboardTitle =
            'Penyerahan Peralatan';

        $user = Session::user();

        // Mengambil parameter pencarian.
        $keyword = $_GET['keyword'] ?? '';

        $keyword = is_string($keyword)
            ? trim($keyword)
            : '';

        $keyword = mb_substr(
            $keyword,
            0,
            150
        );

        // Mengambil daftar penyewaan melalui Service.
        $daftarPenyewaan = $this->penyerahanService
            ->getDaftarPenyerahan(
                $keyword
            );

        // Mengambil pesan notifikasi.
        $success = $_SESSION['penyerahan_success']
            ?? null;

        $error = $_SESSION['penyerahan_error']
            ?? null;

        // Menghapus flash message.
        unset(
            $_SESSION['penyerahan_success'],
            $_SESSION['penyerahan_error']
        );

        // Menampilkan halaman daftar penyerahan.
        require __DIR__
            . '/../Views/penyerahan/index.php';
    }

    /**
     * Menampilkan detail penyewaan dan
     * formulir pemeriksaan sebelum penyerahan.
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

        // Mengambil detail penyerahan.
        $hasil = $this->penyerahanService
            ->getDetailPenyerahan(
                $idPenyewaan
            );

        // Memeriksa keberadaan transaksi.
        if ($hasil === null) {

            $_SESSION['penyerahan_error'] =
                'Penyewaan tidak ditemukan atau '
                . 'belum memenuhi syarat penyerahan.';

            $this->redirect(
                'index.php?page=penyerahan'
            );

            return;
        }

        // Menyiapkan informasi halaman.
        $pageTitle =
            'Detail Penyerahan - Hiking Rental';

        $dashboardTitle =
            'Detail Penyerahan Peralatan';

        $user = Session::user();

        // Menyiapkan data penyewaan.
        $penyewaan = $hasil['penyewaan'];

        $pembayaran = $hasil['pembayaran'];

        $detailPeralatan = $hasil['detail_peralatan'];

        $daftarAlokasi = $hasil['daftar_alokasi'];

        $daftarPemeriksaan = $hasil['daftar_pemeriksaan'];

        // Menyiapkan informasi jumlah unit.
        $totalUnit = $hasil['total_unit'];

        $totalDialokasikan =
            $hasil['total_dialokasikan'];

        $totalDiserahkan =
            $hasil['total_diserahkan'];

        // Menyiapkan informasi kelayakan penyerahan.
        $bolehPenyerahan =
            $hasil['boleh_penyerahan'];

        $pesan = $hasil['pesan'];

        // Mengambil pesan notifikasi.
        $success = $_SESSION['penyerahan_success']
            ?? null;

        $error = $_SESSION['penyerahan_error']
            ?? null;

        $errors = $_SESSION['penyerahan_errors']
            ?? [];

        $old = $_SESSION['penyerahan_old']
            ?? [];

        // Memastikan input sebelumnya
        // berasal dari transaksi yang sama.
        if (
            (int) ($old['id_penyewaan'] ?? 0)
            !== $idPenyewaan
        ) {
            $old = [];

            $errors = [];
        }

        // Menghapus flash message.
        unset(
            $_SESSION['penyerahan_success'],
            $_SESSION['penyerahan_error'],
            $_SESSION['penyerahan_errors'],
            $_SESSION['penyerahan_old']
        );

        // Menampilkan halaman detail penyerahan.
        require __DIR__
            . '/../Views/penyerahan/detail.php';
    }
        /**
     * Memproses penyimpanan hasil pemeriksaan
     * dan penyerahan peralatan.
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
        $inputId = $this->getInput(
            'id_penyewaan'
        );

        $idPenyewaan = ctype_digit($inputId)
            ? (int) $inputId
            : 0;

        // Memastikan ID penyewaan valid.
        if ($idPenyewaan <= 0) {

            $_SESSION['penyerahan_error'] =
                'ID penyewaan tidak valid.';

            $this->redirect(
                'index.php?page=penyerahan'
            );

            return;
        }

        // Mengambil data pemeriksaan setiap unit.
        $dataPemeriksaan = $_POST['pemeriksaan'] ?? [];

        if (!is_array($dataPemeriksaan)) {
            $dataPemeriksaan = [];
        }

        // Mengolah file foto pemeriksaan.
        $daftarFoto = $this->normalisasiFoto();

        // Menyiapkan respons apabila struktur
        // unggahan foto tidak valid.
        if ($daftarFoto === null) {

            $hasil = [
                'success' => false,

                'message' =>
                    'Format unggahan foto pemeriksaan tidak valid.',

                'errors' => []
            ];

        } else {

            // Memanggil Service Penyerahan.
            $hasil = $this->penyerahanService
                ->prosesPenyerahan(
                    $idPenyewaan,
                    $idPetugas,
                    $dataPemeriksaan,
                    $daftarFoto
                );
        }

        // Menangani kegagalan penyimpanan.
        if (!$hasil['success']) {

            $_SESSION['penyerahan_error'] =
                $hasil['message'];

            $_SESSION['penyerahan_errors'] =
                $hasil['errors'];

            // Menyiapkan input pemeriksaan sebelumnya.
            $pemeriksaanLama = [];

            foreach (
                $dataPemeriksaan as $idAlokasi => $item
            ) {

                if (
                    !ctype_digit((string) $idAlokasi)
                    || (int) $idAlokasi <= 0
                    || !is_array($item)
                ) {
                    continue;
                }

                $hasilKondisi =
                    $item['hasil_kondisi'] ?? '';

                $catatan =
                    $item['catatan_pemeriksaan'] ?? '';

                // Menyimpan input bertipe string.
                $pemeriksaanLama[$idAlokasi] = [
                    'hasil_kondisi' =>
                        is_string($hasilKondisi)
                            ? mb_substr(
                                $hasilKondisi,
                                0,
                                30
                            )
                            : '',

                    'catatan_pemeriksaan' =>
                        is_string($catatan)
                            ? mb_substr(
                                $catatan,
                                0,
                                1000
                            )
                            : ''
                ];
            }

            // Menyimpan input sebelumnya dalam session.
            $_SESSION['penyerahan_old'] = [
                'id_penyewaan' => $idPenyewaan,

                'pemeriksaan' => $pemeriksaanLama
            ];

        } else {

            // Menghapus data formulir sebelumnya.
            unset(
                $_SESSION['penyerahan_error'],
                $_SESSION['penyerahan_errors'],
                $_SESSION['penyerahan_old']
            );

            // Menyimpan pesan keberhasilan.
            $_SESSION['penyerahan_success'] =
                $hasil['message'];
        }

        // Kembali ke halaman detail penyerahan.
        $this->redirect(
            'index.php?page=penyerahan-detail&id='
            . $idPenyewaan
        );
    }
        /**
     * Menampilkan foto bukti pemeriksaan
     * kepada Petugas Gudang.
     */
    public function foto(): void
    {
        // Membatasi akses hanya Petugas Gudang.
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        // Mengambil identitas petugas dari session.
        $user = Session::user();

        $idPetugas = (int) (
            $user['id_pengguna'] ?? 0
        );

        // Mengambil ID pemeriksaan dari URL.
        $inputId = $_GET['id'] ?? '';

        $idPemeriksaan = (
            is_string($inputId)
            && ctype_digit($inputId)
        ) ? (int) $inputId : 0;

        // Mengambil foto bukti pemeriksaan.
        $hasil = $this->penyerahanService
            ->getFotoPemeriksaan(
                $idPemeriksaan,
                $idPetugas
            );

        // Memeriksa keberadaan dan hak akses foto.
        if ($hasil === null) {

            http_response_code(404);

            exit('Foto pemeriksaan tidak ditemukan.');
        }

        // Menentukan tipe gambar.
        header(
            'Content-Type: ' . $hasil['mime']
        );

        // Menampilkan gambar langsung pada browser.
        header(
            'Content-Disposition: inline; filename="'
            . $hasil['nama_file']
            . '"'
        );

        // Mencegah interpretasi tipe file yang berbeda.
        header(
            'X-Content-Type-Options: nosniff'
        );

        // Mencegah penyimpanan cache foto pemeriksaan.
        header(
            'Cache-Control: private, no-store'
        );

        // Membaca foto dari penyimpanan privat.
        readfile($hasil['path']);

        exit;
    }

    /**
     * Mengubah struktur multiple file upload
     * menjadi daftar foto berdasarkan ID alokasi.
     */
    private function normalisasiFoto(): ?array
    {
        // Foto pemeriksaan bersifat opsional.
        if (!isset($_FILES['foto'])) {
            return [];
        }

        $files = $_FILES['foto'];

        // Memvalidasi struktur file upload.
        if (
            !is_array($files)
            || !isset(
                $files['error'],
                $files['tmp_name']
            )
            || !is_array($files['error'])
            || !is_array($files['tmp_name'])
        ) {
            return null;
        }

        // Memastikan setiap file memiliki
        // pasangan data error dan lokasi sementara.
        if (
            !empty(
                array_diff_key(
                    $files['error'],
                    $files['tmp_name']
                )
            )
            || !empty(
                array_diff_key(
                    $files['tmp_name'],
                    $files['error']
                )
            )
        ) {
            return null;
        }

        $daftarFoto = [];

        // Mengelompokkan foto berdasarkan ID alokasi.
        foreach (
            $files['error'] as $idAlokasi => $error
        ) {

            // Memastikan ID alokasi valid.
            if (
                !ctype_digit((string) $idAlokasi)
                || (int) $idAlokasi <= 0
            ) {
                return null;
            }

            $tmpName =
                $files['tmp_name'][$idAlokasi];

            // Memastikan struktur setiap file valid.
            if (
                !is_int($error)
                || !is_string($tmpName)
            ) {
                return null;
            }

            $daftarFoto[$idAlokasi] = [
                'error' => $error,

                'tmp_name' => $tmpName
            ];
        }

        return $daftarFoto;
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