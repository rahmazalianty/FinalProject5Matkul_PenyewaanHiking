<?php

declare(strict_types=1);

require_once __DIR__
    . '/../Services/DendaService.php';

require_once __DIR__
    . '/../Middleware/AuthMiddleware.php';

class DendaController
{
    private DendaService $dendaService;

    /**
     * Inisialisasi Service Denda.
     */
    public function __construct(PDO $connection)
    {
        $this->dendaService = new DendaService(
            $connection
        );
    }

    /**
     * Menampilkan daftar pengajuan denda,
     * statistik, pencarian, dan filter.
     */
    public function index(): void
    {
        // Membatasi hak akses pengguna.
        AuthMiddleware::requireRole([
            'Admin',
            'Petugas Gudang'
        ]);

        $user = Session::user();

        $isAdmin =
            ($user['nama_peran'] ?? '') === 'Admin';

        // Membatasi data milik Petugas Gudang.
        $idPengusul = $isAdmin
            ? null
            : (int) ($user['id_pengguna'] ?? 0);

        // Menyiapkan informasi halaman.
        $dashboardTitle = $isAdmin
            ? 'Persetujuan Denda'
            : 'Pengajuan Denda';

        $pageTitle =
            $dashboardTitle . ' - Hiking Rental';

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

        // Mengambil pilihan status denda.
        $daftarStatus = [
            'Diusulkan',
            'Disetujui',
            'Dibebaskan'
        ];

        $filterStatus = $_GET['status'] ?? '';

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

        // Mengambil pilihan jenis denda.
        $daftarJenisDenda = [
            'Keterlambatan',
            'Kerusakan',
            'Kehilangan'
        ];

        $filterJenis = $_GET['jenis_denda'] ?? '';

        $jenisDenda = null;

        if (
            is_string($filterJenis)
            && in_array(
                $filterJenis,
                $daftarJenisDenda,
                true
            )
        ) {
            $jenisDenda = $filterJenis;
        }

        // Mengambil statistik denda.
        $statistik = $this->dendaService
            ->getStatistik(
                $idPengusul
            );

        // Mengambil daftar pengajuan denda.
        $daftarDenda = $this->dendaService
            ->getDaftarDenda(
                $keyword,
                $status,
                $jenisDenda,
                $idPengusul
            );

        // Mengambil kandidat pengajuan denda
        // khusus untuk Petugas Gudang.
        $daftarKandidat = [];

        if (!$isAdmin) {
            $daftarKandidat = $this->dendaService
                ->getKandidatDenda();
        }

        // Mengambil pesan notifikasi.
        $success = $_SESSION['denda_success']
            ?? null;

        $error = $_SESSION['denda_error']
            ?? null;

        // Menghapus flash message.
        unset(
            $_SESSION['denda_success'],
            $_SESSION['denda_error']
        );

        // Menampilkan halaman pengelolaan denda.
        require __DIR__
            . '/../Views/denda/index.php';
    }

    /**
     * Menampilkan formulir pengajuan denda
     * untuk Petugas Gudang.
     */
    public function create(): void
    {
        // Membatasi akses hanya untuk Petugas Gudang.
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        // Mengambil ID detail pengembalian dari URL.
        $inputId = $_GET['id'] ?? '';

        $idDetailPengembalian = (
            is_string($inputId)
            && ctype_digit($inputId)
        ) ? (int) $inputId : 0;

        // Mengambil dasar pengajuan denda.
        $dasar = $this->dendaService
            ->getDasarDenda(
                $idDetailPengembalian
            );

        // Memeriksa keberadaan detail pengembalian.
        if ($dasar === null) {
            $_SESSION['denda_error'] =
                'Detail pengembalian tidak ditemukan.';

            $this->redirect(
                'index.php?page=denda'
            );

            return;
        }

        // Mengambil jenis denda yang tersedia.
        $jenisDendaTersedia = $this->dendaService
            ->getJenisDendaTersedia(
                $idDetailPengembalian
            );

        // Memastikan terdapat jenis denda
        // yang dapat diajukan.
        if (empty($jenisDendaTersedia)) {
            $_SESSION['denda_error'] =
                'Tidak ada jenis denda yang dapat diajukan.';

            $this->redirect(
                'index.php?page=denda'
            );

            return;
        }

        // Menghitung estimasi denda keterlambatan.
        $estimasiDendaKeterlambatan =
            $this->dendaService
                ->hitungDendaKeterlambatan(
                    (int) $dasar['jumlah_hari_terlambat'],
                    (string) $dasar['denda_per_hari']
                );

        // Menyiapkan informasi halaman.
        $pageTitle =
            'Ajukan Denda - Hiking Rental';

        $dashboardTitle =
            'Ajukan Denda';

        $user = Session::user();

        // Mengambil pesan kesalahan
        // dan input formulir sebelumnya.
        $error = $_SESSION['denda_error']
            ?? null;

        $errors = $_SESSION['denda_errors']
            ?? [];

        $old = $_SESSION['denda_old']
            ?? [];

        // Memastikan input lama berasal
        // dari detail pengembalian yang sama.
        if (
            (int) (
                $old['id_detail_pengembalian']
                ?? 0
            ) !== $idDetailPengembalian
        ) {
            $old = [];
            $errors = [];
        }

        // Menghapus flash message.
        unset(
            $_SESSION['denda_error'],
            $_SESSION['denda_errors'],
            $_SESSION['denda_old']
        );

        // Menampilkan formulir pengajuan denda.
        require __DIR__
            . '/../Views/denda/create.php';
    }

    /**
     * Memproses penyimpanan usulan denda
     * yang diajukan oleh Petugas Gudang.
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
        $inputId = $this->getInput(
            'id_detail_pengembalian'
        );

        $idDetailPengembalian = ctype_digit(
            $inputId
        ) ? (int) $inputId : 0;

        // Memvalidasi ID detail pengembalian.
        if ($idDetailPengembalian <= 0) {
            $_SESSION['denda_error'] =
                'Detail pengembalian tidak valid.';

            $this->redirect(
                'index.php?page=denda'
            );

            return;
        }

        // Mengambil data formulir.
        $jenisDenda = trim(
            $this->getInput('jenis_denda')
        );

        $nominalUsulan = trim(
            $this->getInput('nominal_usulan')
        );

        $deskripsi = trim(
            $this->getInput('deskripsi')
        );

        // Memanggil Service untuk memvalidasi
        // dan menyimpan usulan denda.
        $hasil = $this->dendaService
            ->ajukanDenda(
                $idDetailPengembalian,
                $idPetugas,
                $jenisDenda,
                $nominalUsulan,
                $deskripsi === ''
                    ? null
                    : $deskripsi
            );

        // Menangani kegagalan pengajuan denda.
        if (!$hasil['success']) {
            $_SESSION['denda_error'] =
                $hasil['message'];

            $_SESSION['denda_errors'] =
                $hasil['errors'];

            // Menyimpan input formulir sebelumnya.
            $_SESSION['denda_old'] = [
                'id_detail_pengembalian' =>
                    $idDetailPengembalian,

                'jenis_denda' => $jenisDenda,

                'nominal_usulan' => $nominalUsulan,

                'deskripsi' => $deskripsi
            ];

            // Kembali ke formulir pengajuan denda.
            $this->redirect(
                'index.php?page=denda-create&id='
                . $idDetailPengembalian
            );

            return;
        }

        // Menghapus data formulir sebelumnya.
        unset(
            $_SESSION['denda_error'],
            $_SESSION['denda_errors'],
            $_SESSION['denda_old']
        );

        // Menyimpan pesan keberhasilan.
        $_SESSION['denda_success'] =
            $hasil['message'];

        // Mengarahkan petugas ke halaman detail denda.
        $this->redirect(
            'index.php?page=denda-detail&id='
            . (int) $hasil['id_denda']
        );
    }

    /**
     * Menampilkan informasi lengkap pengajuan denda
     * kepada Admin dan Petugas Gudang.
     */
    public function detail(): void
    {
        // Membatasi hak akses pengguna.
        AuthMiddleware::requireRole([
            'Admin',
            'Petugas Gudang'
        ]);

        // Mengambil identitas pengguna.
        $user = Session::user();

        $isAdmin =
            ($user['nama_peran'] ?? '') === 'Admin';

        // Membatasi akses Petugas Gudang
        // berdasarkan identitas pengusul.
        $idPengusul = $isAdmin
            ? null
            : (int) ($user['id_pengguna'] ?? 0);

        // Mengambil ID denda dari URL.
        $inputId = $_GET['id'] ?? '';

        $idDenda = (
            is_string($inputId)
            && ctype_digit($inputId)
        ) ? (int) $inputId : 0;

        // Mengambil informasi lengkap denda.
        $hasil = $this->dendaService
            ->getDetailDenda(
                $idDenda,
                $idPengusul
            );

        // Memeriksa keberadaan dan hak akses data.
        if ($hasil === null) {
            $_SESSION['denda_error'] =
                'Data denda tidak ditemukan '
                . 'atau tidak dapat diakses.';

            $this->redirect(
                'index.php?page=denda'
            );

            return;
        }

        // Menyiapkan informasi denda.
        $denda = $hasil['denda'];

        $dasar = $hasil['dasar'];

        // Menyiapkan informasi halaman.
        $pageTitle =
            'Detail Denda - Hiking Rental';

        $dashboardTitle =
            'Detail Denda';

        // Mengambil pesan notifikasi.
        $success = $_SESSION['denda_success']
            ?? null;

        $error = $_SESSION['denda_error']
            ?? null;

        $errors = $_SESSION['denda_errors']
            ?? [];

        $old = $_SESSION['denda_old']
            ?? [];

        // Memastikan input sebelumnya
        // berasal dari denda yang sama.
        if (
            (int) ($old['id_denda'] ?? 0)
            !== $idDenda
        ) {
            $old = [];
            $errors = [];
        }

        // Menghapus flash message.
        unset(
            $_SESSION['denda_success'],
            $_SESSION['denda_error'],
            $_SESSION['denda_errors'],
            $_SESSION['denda_old']
        );

        // Menentukan apakah denda dapat diproses Admin.
        $bolehPersetujuan =
            $isAdmin

            && $denda['status_denda']
                === 'Diusulkan'

            && in_array(
                $dasar['status_penyewaan'],
                ['Aktif', 'Dikembalikan'],
                true
            );

        // Menampilkan halaman detail denda.
        require __DIR__
            . '/../Views/denda/detail.php';
    }

    /**
     * Memproses persetujuan, penyesuaian nominal,
     * dan pembebasan denda oleh Admin.
     */
    public function persetujuan(): void
    {
        // Membatasi akses hanya untuk Admin.
        AuthMiddleware::requireRole([
            'Admin'
        ]);

        // Memvalidasi request POST dan CSRF token.
        $this->validateRequest();

        // Mengambil identitas Admin dari session.
        $user = Session::user();

        $idAdmin = (int) (
            $user['id_pengguna'] ?? 0
        );

        // Mengambil ID denda dari formulir.
        $inputId = $this->getInput('id_denda');

        $idDenda = ctype_digit($inputId)
            ? (int) $inputId
            : 0;

        // Memvalidasi ID denda.
        if ($idDenda <= 0) {
            $_SESSION['denda_error'] =
                'ID denda tidak valid.';

            $this->redirect(
                'index.php?page=denda'
            );

            return;
        }

        // Mengambil keputusan Admin.
        $statusDenda = trim(
            $this->getInput('status_denda')
        );

        $nominalDisetujui = trim(
            $this->getInput('nominal_disetujui')
        );

        $catatanPersetujuan = trim(
            $this->getInput('catatan_persetujuan')
        );

        // Memanggil Service untuk memproses
        // keputusan Admin.
        $hasil = $this->dendaService
            ->persetujuanDenda(
                $idDenda,
                $idAdmin,
                $statusDenda,
                $nominalDisetujui,
                $catatanPersetujuan === ''
                    ? null
                    : $catatanPersetujuan
            );

        // Menangani kegagalan persetujuan.
        if (!$hasil['success']) {
            $_SESSION['denda_error'] =
                $hasil['message'];

            $_SESSION['denda_errors'] =
                $hasil['errors'];

            // Menyimpan input sebelumnya.
            $_SESSION['denda_old'] = [
                'id_denda' => $idDenda,

                'status_denda' => $statusDenda,

                'nominal_disetujui' =>
                    $nominalDisetujui,

                'catatan_persetujuan' =>
                    $catatanPersetujuan
            ];

        } else {

            // Menghapus data formulir sebelumnya.
            unset(
                $_SESSION['denda_error'],
                $_SESSION['denda_errors'],
                $_SESSION['denda_old']
            );

            // Menyimpan pesan keberhasilan.
            $_SESSION['denda_success'] =
                $hasil['message'];
        }

        // Kembali ke halaman detail denda.
        $this->redirect(
            'index.php?page=denda-detail&id='
            . $idDenda
        );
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

        // Memvalidasi CSRF token.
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