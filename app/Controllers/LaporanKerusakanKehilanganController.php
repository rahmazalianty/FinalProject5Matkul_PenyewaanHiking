<?php

declare(strict_types=1);

require_once __DIR__
    . '/../Services/LaporanKerusakanKehilanganService.php';

require_once __DIR__
    . '/../Middleware/AuthMiddleware.php';

class LaporanKerusakanKehilanganController
{
    private LaporanKerusakanKehilanganService $laporanService;

    /**
     * Inisialisasi Service laporan kerusakan
     * dan kehilangan.
     */
    public function __construct(PDO $connection)
    {
        $this->laporanService =
            new LaporanKerusakanKehilanganService(
                $connection
            );
    }
    /**
     * Menampilkan daftar laporan, statistik,
     * dan kandidat laporan kerusakan atau kehilangan.
     */
    public function index(): void
    {
        // Membatasi akses Admin dan Petugas Gudang.
        AuthMiddleware::requireRole([
            'Admin',
            'Petugas Gudang'
        ]);

        $user = Session::user();

        $role = $user['nama_peran'] ?? '';

        $idPengguna = (int) (
            $user['id_pengguna'] ?? 0
        );

        $isAdmin = $role === 'Admin';

        // Menyiapkan informasi halaman.
        $pageTitle = $isAdmin
            ? 'Verifikasi Laporan - Hiking Rental'
            : 'Kerusakan dan Kehilangan - Hiking Rental';

        $dashboardTitle = $isAdmin
            ? 'Verifikasi Laporan'
            : 'Kerusakan dan Kehilangan';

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

        // Menyiapkan pilihan jenis laporan.
        $daftarJenis = [
            'Kerusakan',
            'Kehilangan'
        ];

        $filterJenis = $_GET['jenis_laporan'] ?? '';

        $jenisLaporan = (
            is_string($filterJenis)

            && in_array(
                $filterJenis,
                $daftarJenis,
                true
            )
        ) ? $filterJenis : null;

        // Menyiapkan pilihan status laporan.
        $daftarStatus = [
            'Menunggu Verifikasi',
            'Perlu Revisi',
            'Terverifikasi',
            'Ditolak'
        ];

        $filterStatus = $_GET['status_laporan'] ?? '';

        $statusLaporan = (
            is_string($filterStatus)

            && in_array(
                $filterStatus,
                $daftarStatus,
                true
            )
        ) ? $filterStatus : null;

        // Admin dapat melihat seluruh laporan.
        // Petugas Gudang melihat laporan miliknya.
        $idPetugasPelapor = $isAdmin
            ? null
            : $idPengguna;

        // Mengambil statistik laporan.
        $statistik = $this->laporanService
            ->getStatistik(
                $idPetugasPelapor
            );

        // Mengambil daftar laporan.
        $daftarLaporan = $this->laporanService
            ->getDaftarLaporan(
                $keyword,
                $jenisLaporan,
                $statusLaporan,
                $idPetugasPelapor
            );

        // Kandidat laporan hanya tersedia
        // untuk Petugas Gudang.
        $kandidatLaporan = [];

        if (!$isAdmin) {

            $kandidatLaporan =
                $this->laporanService
                    ->getKandidatLaporan(
                        $keyword
                    );
        }

        // Mengambil pesan notifikasi.
        $success = $_SESSION['laporan_success']
            ?? null;

        $error = $_SESSION['laporan_error']
            ?? null;

        // Menghapus flash message.
        unset(
            $_SESSION['laporan_success'],
            $_SESSION['laporan_error']
        );

        // Menampilkan halaman daftar laporan.
        require __DIR__
            . '/../Views/'
            . 'laporan_kerusakan_kehilangan/index.php';
    }

    /**
     * Menampilkan formulir pembuatan laporan
     * kerusakan atau kehilangan.
     */
    public function create(): void
    {
        // Membatasi akses hanya untuk Petugas Gudang.
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        // Mengambil ID detail pengembalian.
        $idDetailPengembalian = $this->getId(
            $_GET['id'] ?? ''
        );

        // Mengambil informasi kandidat laporan.
        $detail = $this->laporanService
            ->getDetailKandidat(
                $idDetailPengembalian
            );

        if ($detail === null) {

            $_SESSION['laporan_error'] =
                'Unit tidak ditemukan atau tidak memenuhi '
                . 'syarat pembuatan laporan.';

            $this->redirect(
                'index.php?page=laporan-kerusakan'
            );

            return;
        }

        // Menyiapkan informasi halaman.
        $pageTitle =
            'Buat Laporan - Hiking Rental';

        $dashboardTitle =
            'Buat Laporan Kerusakan dan Kehilangan';

        $user = Session::user();

        // Mengambil pesan kesalahan.
        $error = $_SESSION['laporan_error']
            ?? null;

        $errors = $_SESSION['laporan_errors']
            ?? [];

        $old = $_SESSION['laporan_old']
            ?? [];

        // Memastikan input lama sesuai formulir.
        if (
            ($old['mode'] ?? '') !== 'create'

            || (int) (
                $old['id_detail_pengembalian'] ?? 0
            ) !== $idDetailPengembalian
        ) {
            $old = [];

            $errors = [];
        }

        // Menghapus flash message.
        unset(
            $_SESSION['laporan_error'],
            $_SESSION['laporan_errors'],
            $_SESSION['laporan_old']
        );

        // Menampilkan formulir laporan baru.
        require __DIR__
            . '/../Views/'
            . 'laporan_kerusakan_kehilangan/create.php';
    }

    /**
     * Memproses penyimpanan laporan baru.
     */
    public function store(): void
    {
        // Membatasi akses hanya untuk Petugas Gudang.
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

        // Mengambil ID detail pengembalian.
        $idDetailPengembalian = $this->getId(
            $this->getInput(
                'id_detail_pengembalian'
            )
        );

        if ($idDetailPengembalian <= 0) {

            $_SESSION['laporan_error'] =
                'Detail pengembalian tidak valid.';

            $this->redirect(
                'index.php?page=laporan-kerusakan'
            );

            return;
        }

        // Mengambil deskripsi kejadian.
        $deskripsi = trim(
            $this->getInput('deskripsi')
        );

        // Mengambil foto bukti laporan.
        $file = $_FILES['bukti'] ?? [];

        if (!is_array($file)) {
            $file = [
                'error' => UPLOAD_ERR_CANT_WRITE
            ];
        }

        // Memanggil Service pembuatan laporan.
        $hasil = $this->laporanService
            ->buatLaporan(
                $idDetailPengembalian,
                $idPetugas,
                $deskripsi,
                $file
            );

        // Menangani kegagalan penyimpanan.
        if (!$hasil['success']) {

            $_SESSION['laporan_error'] =
                $hasil['message'];

            $_SESSION['laporan_errors'] =
                $hasil['errors'];

            // Menyimpan input formulir sebelumnya.
            $_SESSION['laporan_old'] = [

                'mode' => 'create',

                'id_detail_pengembalian' =>
                    $idDetailPengembalian,

                'deskripsi' => mb_substr(
                    $deskripsi,
                    0,
                    2000
                )
            ];

            $this->redirect(
                'index.php?page=laporan-kerusakan-create&id='
                . $idDetailPengembalian
            );

            return;
        }

        // Menghapus data formulir sebelumnya.
        unset(
            $_SESSION['laporan_error'],
            $_SESSION['laporan_errors'],
            $_SESSION['laporan_old']
        );

        // Menyimpan pesan keberhasilan.
        $_SESSION['laporan_success'] =
            $hasil['message'];

        // Mengarahkan petugas ke detail laporan.
        $this->redirect(
            'index.php?page=laporan-kerusakan-detail&id='
            . (int) $hasil['id_laporan']
        );
    }

    /**
     * Menampilkan detail laporan sesuai
     * kewenangan pengguna.
     */
    public function detail(): void
    {
        // Membatasi akses Admin dan Petugas Gudang.
        AuthMiddleware::requireRole([
            'Admin',
            'Petugas Gudang'
        ]);

        $user = Session::user();

        $role = $user['nama_peran'] ?? '';

        $isAdmin = $role === 'Admin';

        $idPengguna = (int) (
            $user['id_pengguna'] ?? 0
        );

        // Mengambil ID laporan.
        $idLaporan = $this->getId(
            $_GET['id'] ?? ''
        );

        // Admin dapat melihat seluruh laporan.
        // Petugas Gudang hanya melihat miliknya.
        $idPetugasPelapor = $isAdmin
            ? null
            : $idPengguna;

        // Mengambil detail laporan.
        $laporan = $this->laporanService
            ->getDetailLaporan(
                $idLaporan,
                $idPetugasPelapor
            );

        if ($laporan === null) {

            $_SESSION['laporan_error'] =
                'Laporan tidak ditemukan.';

            $this->redirect(
                'index.php?page=laporan-kerusakan'
            );

            return;
        }

        // Menyiapkan informasi halaman.
        $pageTitle =
            'Detail Laporan - Hiking Rental';

        $dashboardTitle =
            'Detail Laporan Kerusakan dan Kehilangan';

        // Memastikan transaksi masih dapat
        // ditindaklanjuti.
        $bolehDitindaklanjuti = in_array(
            $laporan['status_penyewaan'],
            ['Aktif', 'Dikembalikan'],
            true
        );

        // Menentukan kelayakan revisi laporan.
        $bolehRevisi =
            !$isAdmin

            && $bolehDitindaklanjuti

            && $laporan['status_laporan']
                === 'Perlu Revisi';

        // Menentukan kelayakan verifikasi laporan.
        $bolehVerifikasi =
            $isAdmin

            && $bolehDitindaklanjuti

            && $laporan['status_laporan']
                === 'Menunggu Verifikasi';

        // Mengambil pesan notifikasi.
        $success = $_SESSION['laporan_success']
            ?? null;

        $error = $_SESSION['laporan_error']
            ?? null;

        $errors = $_SESSION['laporan_errors']
            ?? [];

        $old = $_SESSION['laporan_old']
            ?? [];

        // Memastikan input lama sesuai laporan
        // dan proses verifikasi yang sedang dibuka.
        if (
            !$isAdmin

            || ($old['mode'] ?? '') !== 'verifikasi'

            || (int) ($old['id_laporan'] ?? 0)
                !== $idLaporan
        ) {
            $old = [];

            $errors = [];
        }

        // Menghapus flash message.
        unset(
            $_SESSION['laporan_success'],
            $_SESSION['laporan_error'],
            $_SESSION['laporan_errors'],
            $_SESSION['laporan_old']
        );

        // Menampilkan halaman detail laporan.
        require __DIR__
            . '/../Views/'
            . 'laporan_kerusakan_kehilangan/detail.php';
    }

    /**
     * Menampilkan formulir revisi laporan.
     */
    public function edit(): void
    {
        // Membatasi akses Petugas Gudang.
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        $user = Session::user();

        $idPetugas = (int) (
            $user['id_pengguna'] ?? 0
        );

        // Mengambil ID laporan.
        $idLaporan = $this->getId(
            $_GET['id'] ?? ''
        );

        // Mengambil laporan milik petugas.
        $laporan = $this->laporanService
            ->getDetailLaporan(
                $idLaporan,
                $idPetugas
            );

        if ($laporan === null) {

            $_SESSION['laporan_error'] =
                'Laporan tidak ditemukan.';

            $this->redirect(
                'index.php?page=laporan-kerusakan'
            );

            return;
        }

        // Memastikan laporan dapat direvisi.
        if (
            $laporan['status_laporan']
                !== 'Perlu Revisi'

            || !in_array(
                $laporan['status_penyewaan'],
                ['Aktif', 'Dikembalikan'],
                true
            )
        ) {
            $_SESSION['laporan_error'] =
                'Laporan tidak dapat direvisi.';

            $this->redirect(
                'index.php?page=laporan-kerusakan-detail&id='
                . $idLaporan
            );

            return;
        }

        // Menyiapkan informasi halaman.
        $pageTitle =
            'Revisi Laporan - Hiking Rental';

        $dashboardTitle =
            'Revisi Laporan Kerusakan dan Kehilangan';

        // Mengambil pesan kesalahan.
        $error = $_SESSION['laporan_error']
            ?? null;

        $errors = $_SESSION['laporan_errors']
            ?? [];

        $old = $_SESSION['laporan_old']
            ?? [];

        // Memeriksa kesesuaian input lama.
        if (
            ($old['mode'] ?? '') !== 'edit'

            || (int) ($old['id_laporan'] ?? 0)
                !== $idLaporan
        ) {
            $old = [];

            $errors = [];
        }

        // Menghapus flash message.
        unset(
            $_SESSION['laporan_error'],
            $_SESSION['laporan_errors'],
            $_SESSION['laporan_old']
        );

        // Menampilkan formulir revisi laporan.
        require __DIR__
            . '/../Views/'
            . 'laporan_kerusakan_kehilangan/edit.php';
    }

    /**
     * Memproses penyimpanan revisi laporan.
     */
    public function update(): void
    {
        // Membatasi akses Petugas Gudang.
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        // Memvalidasi request POST dan CSRF.
        $this->validateRequest();

        // Mengambil identitas petugas dari session.
        $user = Session::user();

        $idPetugas = (int) (
            $user['id_pengguna'] ?? 0
        );

        // Mengambil ID laporan.
        $idLaporan = $this->getId(
            $this->getInput('id_laporan')
        );

        if ($idLaporan <= 0) {

            $_SESSION['laporan_error'] =
                'ID laporan tidak valid.';

            $this->redirect(
                'index.php?page=laporan-kerusakan'
            );

            return;
        }

        // Mengambil deskripsi hasil revisi.
        $deskripsi = trim(
            $this->getInput('deskripsi')
        );

        // Mengambil foto bukti pengganti.
        $file = $_FILES['bukti'] ?? [];

        if (!is_array($file)) {
            $file = [
                'error' => UPLOAD_ERR_CANT_WRITE
            ];
        }

        // Memanggil Service revisi laporan.
        $hasil = $this->laporanService
            ->revisiLaporan(
                $idLaporan,
                $idPetugas,
                $deskripsi,
                $file
            );

        // Menangani kegagalan penyimpanan.
        if (!$hasil['success']) {

            $_SESSION['laporan_error'] =
                $hasil['message'];

            $_SESSION['laporan_errors'] =
                $hasil['errors'];

            $_SESSION['laporan_old'] = [

                'mode' => 'edit',

                'id_laporan' =>
                    $idLaporan,

                'deskripsi' => mb_substr(
                    $deskripsi,
                    0,
                    2000
                )
            ];

            $this->redirect(
                'index.php?page=laporan-kerusakan-edit&id='
                . $idLaporan
            );

            return;
        }

        // Menghapus input sebelumnya.
        unset(
            $_SESSION['laporan_error'],
            $_SESSION['laporan_errors'],
            $_SESSION['laporan_old']
        );

        // Menyimpan pesan keberhasilan.
        $_SESSION['laporan_success'] =
            $hasil['message'];

        // Kembali ke detail laporan.
        $this->redirect(
            'index.php?page=laporan-kerusakan-detail&id='
            . $idLaporan
        );
    }

    /**
     * Memproses keputusan Admin terhadap
     * laporan kerusakan atau kehilangan.
     */
    public function verifikasi(): void
    {
        // Membatasi akses hanya untuk Admin.
        AuthMiddleware::requireRole([
            'Admin'
        ]);

        // Memvalidasi request POST dan CSRF.
        $this->validateRequest();

        // Mengambil identitas Admin dari session.
        $user = Session::user();

        $idAdmin = (int) (
            $user['id_pengguna'] ?? 0
        );

        // Mengambil ID laporan.
        $idLaporan = $this->getId(
            $this->getInput('id_laporan')
        );

        if ($idLaporan <= 0) {

            $_SESSION['laporan_error'] =
                'ID laporan tidak valid.';

            $this->redirect(
                'index.php?page=laporan-kerusakan'
            );

            return;
        }

        // Mengambil keputusan verifikasi.
        $statusLaporan = trim(
            $this->getInput('status_laporan')
        );

        $catatanVerifikasi = trim(
            $this->getInput('catatan_verifikasi')
        );

        // Memanggil Service verifikasi laporan.
        $hasil = $this->laporanService
            ->verifikasiLaporan(
                $idLaporan,
                $idAdmin,
                $statusLaporan,
                $catatanVerifikasi === ''
                    ? null
                    : $catatanVerifikasi
            );

        // Menangani kegagalan verifikasi.
        if (!$hasil['success']) {

            $_SESSION['laporan_error'] =
                $hasil['message'];

            $_SESSION['laporan_errors'] =
                $hasil['errors'];

            $_SESSION['laporan_old'] = [

                'mode' => 'verifikasi',

                'id_laporan' =>
                    $idLaporan,

                'status_laporan' => mb_substr(
                    $statusLaporan,
                    0,
                    30
                ),

                'catatan_verifikasi' => mb_substr(
                    $catatanVerifikasi,
                    0,
                    2000
                )
            ];

        } else {

            // Menghapus data formulir sebelumnya.
            unset(
                $_SESSION['laporan_error'],
                $_SESSION['laporan_errors'],
                $_SESSION['laporan_old']
            );

            // Menyimpan pesan keberhasilan.
            $_SESSION['laporan_success'] =
                $hasil['message'];
        }

        // Kembali ke halaman detail laporan.
        $this->redirect(
            'index.php?page=laporan-kerusakan-detail&id='
            . $idLaporan
        );
    }

    /**
     * Menampilkan foto bukti laporan
     * sesuai hak akses pengguna.
     */
    public function foto(): void
    {
        // Membatasi akses Admin dan Petugas Gudang.
        AuthMiddleware::requireRole([
            'Admin',
            'Petugas Gudang'
        ]);

        // Mengambil identitas pengguna.
        $user = Session::user();

        $idPengguna = (int) (
            $user['id_pengguna'] ?? 0
        );

        // Mengambil ID laporan.
        $idLaporan = $this->getId(
            $_GET['id'] ?? ''
        );

        // Mengambil jenis foto.
        $jenisFoto = $_GET['jenis'] ?? 'laporan';

        if (!is_string($jenisFoto)) {

            http_response_code(404);

            exit('Foto bukti tidak ditemukan.');
        }

        // Mengambil foto melalui Service.
        $hasil = $this->laporanService
            ->getFotoBukti(
                $idLaporan,
                $idPengguna,
                $jenisFoto
            );

        if ($hasil === null) {

            http_response_code(404);

            exit('Foto bukti tidak ditemukan.');
        }

        // Menentukan MIME type gambar.
        header(
            'Content-Type: '
            . $hasil['mime']
        );

        // Menampilkan foto pada browser.
        header(
            'Content-Disposition: inline; filename="'
            . $hasil['nama_file']
            . '"'
        );

        // Mencegah interpretasi MIME berbeda.
        header(
            'X-Content-Type-Options: nosniff'
        );

        // Mencegah penyimpanan cache foto privat.
        header(
            'Cache-Control: private, no-store'
        );

        // Membaca file dari penyimpanan privat.
        readfile(
            $hasil['path']
        );

        exit;
    }

    /**
     * Mengambil input POST secara aman.
     */
    private function getInput(
        string $key
    ): string {
        $value = $_POST[$key] ?? '';

        return is_string($value)
            ? $value
            : '';
    }

    /**
     * Mengambil ID dari input pengguna.
     */
    private function getId(
        mixed $value
    ): int {
        if (
            !is_string($value)

            || !ctype_digit($value)

            || (int) $value <= 0

            || (int) $value > 2147483647
        ) {
            return 0;
        }

        return (int) $value;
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

            exit(
                'Metode request tidak diizinkan.'
            );
        }

        $token = $this->getInput(
            'csrf_token'
        );

        if (
            $token === ''

            || !hash_equals(
                Session::csrfToken(),
                $token
            )
        ) {
            http_response_code(403);

            exit(
                'CSRF token tidak valid.'
            );
        }
    }

    /**
     * Mengarahkan pengguna ke halaman tujuan.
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