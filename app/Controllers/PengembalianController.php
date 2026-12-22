<?php

declare(strict_types=1);

require_once __DIR__
    . '/../Services/PengembalianService.php';

require_once __DIR__
    . '/../Middleware/AuthMiddleware.php';

class PengembalianController
{
    private PengembalianService $pengembalianService;

    /**
     * Inisialisasi Service Pengembalian.
     */
    public function __construct(PDO $connection)
    {
        $this->pengembalianService =
            new PengembalianService(
                $connection
            );
    }

    /**
     * Menampilkan daftar penyewaan aktif
     * untuk proses pengembalian.
     */
    public function index(): void
    {
        // Membatasi akses hanya Petugas Gudang.
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        $pageTitle =
            'Pengembalian Peralatan - Hiking Rental';

        $dashboardTitle =
            'Pengembalian Peralatan';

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

        // Mengambil daftar penyewaan aktif.
        $daftarPenyewaan =
            $this->pengembalianService
                ->getDaftarPengembalian(
                    $keyword
                );

        // Mengambil pesan notifikasi.
        $success = $_SESSION['pengembalian_success']
            ?? null;

        $error = $_SESSION['pengembalian_error']
            ?? null;

        // Menghapus flash message.
        unset(
            $_SESSION['pengembalian_success'],
            $_SESSION['pengembalian_error']
        );

        // Menampilkan halaman pengembalian.
        require __DIR__
            . '/../Views/pengembalian/index.php';
    }

    /**
     * Menampilkan detail penyewaan dan
     * formulir pengembalian peralatan.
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

        // Mengambil detail pengembalian.
        $hasil = $this->pengembalianService
            ->getDetailPengembalian(
                $idPenyewaan
            );

        // Memeriksa keberadaan transaksi.
        if ($hasil === null) {

            $_SESSION['pengembalian_error'] =
                'Penyewaan tidak ditemukan atau '
                . 'belum memenuhi syarat pengembalian.';

            $this->redirect(
                'index.php?page=pengembalian'
            );

            return;
        }

        // Menyiapkan informasi halaman.
        $pageTitle =
            'Detail Pengembalian - Hiking Rental';

        $dashboardTitle =
            'Detail Pengembalian Peralatan';

        $user = Session::user();

        // Menyiapkan informasi transaksi.
        $penyewaan = $hasil['penyewaan'];

        $detailPeralatan =
            $hasil['detail_peralatan'];

        $daftarAlokasi =
            $hasil['daftar_alokasi'];

        $pemeriksaanSebelum =
            $hasil['pemeriksaan_sebelum'];

        $riwayatPengembalian =
            $hasil['riwayat_pengembalian'];

        $detailPengembalian =
            $hasil['detail_pengembalian'];

        // Menyiapkan informasi jumlah unit.
        $totalUnit =
            $hasil['total_unit'];

        $totalDiserahkan =
            $hasil['total_diserahkan'];

        $totalDikembalikan =
            $hasil['total_dikembalikan'];

        $totalHilang =
            $hasil['total_hilang'];

        // Menyiapkan informasi tanggal dan keterlambatan.
        $tanggalPengembalian =
            $hasil['tanggal_pengembalian'];

        $jumlahHariTerlambat =
            $hasil['jumlah_hari_terlambat'];

        // Menyiapkan informasi kelayakan pengembalian.
        $bolehPengembalian =
            $hasil['boleh_pengembalian'];

        $pesan = $hasil['pesan'];

        // Mengambil pesan notifikasi.
        $success = $_SESSION['pengembalian_success']
            ?? null;

        $error = $_SESSION['pengembalian_error']
            ?? null;

        $errors = $_SESSION['pengembalian_errors']
            ?? [];

        $old = $_SESSION['pengembalian_old']
            ?? [];

        // Memastikan input sebelumnya berasal
        // dari transaksi yang sedang dibuka.
        if (
            (int) ($old['id_penyewaan'] ?? 0)
            !== $idPenyewaan
        ) {
            $old = [];

            $errors = [];
        }

        // Menghapus flash message.
        unset(
            $_SESSION['pengembalian_success'],
            $_SESSION['pengembalian_error'],
            $_SESSION['pengembalian_errors'],
            $_SESSION['pengembalian_old']
        );

        // Menampilkan halaman detail pengembalian.
        require __DIR__
            . '/../Views/pengembalian/detail.php';
    }
        /**
     * Memproses penyimpanan pengembalian
     * peralatan oleh Petugas Gudang.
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

            $_SESSION['pengembalian_error'] =
                'ID penyewaan tidak valid.';

            $this->redirect(
                'index.php?page=pengembalian'
            );

            return;
        }

        // Mengambil catatan umum pengembalian.
        $catatan = trim(
            $this->getInput('catatan')
        );

        // Mengambil data pengembalian setiap unit.
        $dataPengembalian =
            $_POST['pengembalian'] ?? [];

        if (!is_array($dataPengembalian)) {
            $dataPengembalian = [];
        }

        // Mengolah unggahan foto setiap unit.
        $daftarFoto = $this->normalisasiFoto();

        // Memeriksa struktur unggahan foto.
        if ($daftarFoto === null) {

            $hasil = [
                'success' => false,

                'message' =>
                    'Format unggahan foto tidak valid.',

                'errors' => []
            ];

        } else {

            // Memanggil Service Pengembalian.
            $hasil = $this->pengembalianService
                ->prosesPengembalian(
                    $idPenyewaan,
                    $idPetugas,
                    $dataPengembalian,
                    $daftarFoto,
                    $catatan === '' ? null : $catatan
                );
        }

        // Menangani kegagalan pengembalian.
        if (!$hasil['success']) {

            $_SESSION['pengembalian_error'] =
                $hasil['message'];

            $_SESSION['pengembalian_errors'] =
                $hasil['errors'];

            // Menyiapkan input pengembalian sebelumnya.
            $pengembalianLama = [];

            foreach (
                $dataPengembalian as $idAlokasi => $item
            ) {

                if (
                    !ctype_digit((string) $idAlokasi)
                    || (int) $idAlokasi <= 0
                    || !is_array($item)
                ) {
                    continue;
                }

                $statusPengembalian =
                    $item['status_pengembalian'] ?? '';

                $hasilKondisi =
                    $item['hasil_kondisi'] ?? '';

                $catatanUnit =
                    $item['catatan'] ?? '';

                // Menyimpan input bertipe string.
                $pengembalianLama[$idAlokasi] = [

                    'status_pengembalian' =>
                        is_string($statusPengembalian)
                            ? mb_substr(
                                $statusPengembalian,
                                0,
                                30
                            )
                            : '',

                    'hasil_kondisi' =>
                        is_string($hasilKondisi)
                            ? mb_substr(
                                $hasilKondisi,
                                0,
                                30
                            )
                            : '',

                    'catatan' =>
                        is_string($catatanUnit)
                            ? mb_substr(
                                $catatanUnit,
                                0,
                                1000
                            )
                            : ''
                ];
            }

            // Menyimpan data formulir sebelumnya.
            $_SESSION['pengembalian_old'] = [
                'id_penyewaan' => $idPenyewaan,

                'catatan' => mb_substr(
                    $catatan,
                    0,
                    1000
                ),

                'pengembalian' =>
                    $pengembalianLama
            ];

        } else {

            // Menghapus data formulir sebelumnya.
            unset(
                $_SESSION['pengembalian_error'],
                $_SESSION['pengembalian_errors'],
                $_SESSION['pengembalian_old']
            );

            // Menyimpan pesan keberhasilan.
            $_SESSION['pengembalian_success'] =
                $hasil['message'];
        }

        // Kembali ke halaman detail pengembalian.
        $this->redirect(
            'index.php?page=pengembalian-detail&id='
            . $idPenyewaan
        );
    }
        /**
     * Menampilkan foto bukti pemeriksaan
     * sebelum penyerahan dan setelah pengembalian.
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

        // Mengambil foto melalui Service.
        $hasil = $this->pengembalianService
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

        // Menampilkan gambar pada browser.
        header(
            'Content-Disposition: inline; filename="'
            . $hasil['nama_file']
            . '"'
        );

        // Mencegah interpretasi tipe file berbeda.
        header(
            'X-Content-Type-Options: nosniff'
        );

        // Mencegah penyimpanan cache foto.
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

        // Memastikan setiap file mempunyai
        // pasangan error dan lokasi sementara.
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

            // Memvalidasi struktur setiap file.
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
        // Memastikan request menggunakan POST.
        if (
            ($_SERVER['REQUEST_METHOD'] ?? '')
            !== 'POST'
        ) {
            header('Allow: POST');

            http_response_code(405);

            exit('Metode request tidak diizinkan.');
        }

        // Mengambil CSRF token.
        $token = $this->getInput('csrf_token');

        // Memastikan token valid.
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