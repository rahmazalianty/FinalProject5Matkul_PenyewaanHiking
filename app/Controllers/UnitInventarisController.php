<?php

declare(strict_types=1);

require_once __DIR__ . '/../Services/UnitInventarisService.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';

class UnitInventarisController
{
    private UnitInventarisService $unitService;

    public function __construct(PDO $connection)
    {
        $this->unitService =
            new UnitInventarisService($connection);
    }

    /**
     * Menampilkan daftar unit inventaris.
     */
    public function index(): void
    {
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        $pageTitle = 'Unit Inventaris - Hiking Rental';

        $dashboardTitle = 'Pengelolaan Unit Inventaris';

        $user = Session::user();

        // Mengambil kata kunci pencarian.
        $keyword = mb_substr(
            trim($this->getQuery('keyword')),
            0,
            150
        );

        // Mengambil filter master peralatan.
        $idPeralatan = $this->parseId(
            $_GET['id_peralatan'] ?? null
        );

        if ($idPeralatan === 0) {
            $idPeralatan = null;
        }

        // Mengambil filter kondisi dan status.
        $kondisi = $this->getQuery('kondisi_unit');

        $status = $this->getQuery(
            'status_operasional'
        );

        $daftarKondisi =
            $this->unitService->getDaftarKondisi();

        $daftarStatus =
            $this->unitService->getDaftarStatus();

        if (!in_array(
            $kondisi,
            $daftarKondisi,
            true
        )) {
            $kondisi = null;
        }

        if (!in_array(
            $status,
            $daftarStatus,
            true
        )) {
            $status = null;
        }

        // Mengambil pilihan master peralatan.
        $daftarPeralatan =
            $this->unitService->getDaftarPeralatan();

        // Mengambil statistik inventaris.
        $statistik =
            $this->unitService->getStatistik();

        // Mengambil daftar unit sesuai filter.
        $daftarUnit =
            $this->unitService->getDaftarUnit(
                $keyword,
                $idPeralatan,
                $kondisi,
                $status
            );

        // Mengambil pesan sementara.
        $success = $_SESSION['unit_success'] ?? '';

        $error = $_SESSION['unit_error'] ?? '';

        unset(
            $_SESSION['unit_success'],
            $_SESSION['unit_error']
        );

        require __DIR__
            . '/../Views/unit_inventaris/index.php';
    }

    /**
     * Menampilkan formulir tambah unit inventaris.
     */
    public function create(): void
    {
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        $pageTitle = 'Tambah Unit - Hiking Rental';

        $dashboardTitle = 'Tambah Unit Inventaris';

        $user = Session::user();

        // Hanya menampilkan master peralatan aktif
        // yang berada pada kategori aktif.
        $daftarPeralatan =
            $this->unitService->getDaftarPeralatan(
                true
            );

        $daftarKondisi =
            $this->unitService->getDaftarKondisi();

        $daftarStatus =
            $this->unitService->getDaftarStatus();

        $error = $_SESSION['unit_error'] ?? '';

        $errors = $_SESSION['unit_errors'] ?? [];

        $old = $_SESSION['unit_old'] ?? [];

        unset(
            $_SESSION['unit_error'],
            $_SESSION['unit_errors'],
            $_SESSION['unit_old']
        );

        // Mencegah data edit muncul pada form tambah.
        if (isset($old['id_unit'])) {

            $old = [];

            $errors = [];
        }

        require __DIR__
            . '/../Views/unit_inventaris/create.php';
    }

    /**
     * Memproses penambahan unit inventaris.
     */
    public function store(): void
    {
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        $this->validateRequest();

        $data = $this->getFormData();

        $hasil = $this->unitService->tambahUnit(
            $data['id_peralatan'],
            $data['kode_unit'],
            $data['kondisi_unit'],
            $data['status_operasional'],
            $data['tanggal_pengadaan'],
            $data['catatan']
        );

        if (!$hasil['success']) {

            $_SESSION['unit_error'] =
                $hasil['message'];

            $_SESSION['unit_errors'] =
                $hasil['errors'];

            $_SESSION['unit_old'] = $data;

            $this->redirect(
                'index.php?page=unit-inventaris-create'
            );
        }

        unset(
            $_SESSION['unit_error'],
            $_SESSION['unit_errors'],
            $_SESSION['unit_old']
        );

        $_SESSION['unit_success'] =
            $hasil['message'];

        $this->redirect(
            'index.php?page=unit-inventaris'
        );
    }

    /**
     * Menampilkan detail unit inventaris.
     */
    public function detail(): void
    {
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        $idUnit = $this->parseId(
            $_GET['id'] ?? null
        );

        $unit = $this->unitService
            ->getDetailUnit($idUnit);

        if ($unit === null) {

            $_SESSION['unit_error'] =
                'Unit inventaris tidak ditemukan.';

            $this->redirect(
                'index.php?page=unit-inventaris'
            );
        }

        $pageTitle = 'Detail Unit - Hiking Rental';

        $dashboardTitle = 'Detail Unit Inventaris';

        $user = Session::user();

        $daftarKondisi =
            $this->unitService->getDaftarKondisi();

        $daftarStatus =
            $this->unitService->getDaftarStatus();

        $success = $_SESSION['unit_success'] ?? '';

        $error = $_SESSION['unit_error'] ?? '';

        $errors = $_SESSION['unit_errors'] ?? [];

        $old = $_SESSION['unit_old'] ?? [];

        unset(
            $_SESSION['unit_success'],
            $_SESSION['unit_error'],
            $_SESSION['unit_errors'],
            $_SESSION['unit_old']
        );

        // Memastikan data lama berasal dari
        // formulir kondisi dan status unit ini.
        if (
            (int) ($old['id_unit'] ?? 0) !== $idUnit
            || !isset(
                $old['kondisi_unit'],
                $old['status_operasional']
            )
        ) {

            $old = [];

            $errors = [];
        }

        require __DIR__
            . '/../Views/unit_inventaris/detail.php';
    }

    /**
     * Menampilkan formulir edit informasi unit.
     */
    public function edit(): void
    {
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        $idUnit = $this->parseId(
            $_GET['id'] ?? null
        );

        $unit = $this->unitService
            ->getDetailUnit($idUnit);

        if ($unit === null) {

            $_SESSION['unit_error'] =
                'Unit inventaris tidak ditemukan.';

            $this->redirect(
                'index.php?page=unit-inventaris'
            );
        }

        $pageTitle = 'Edit Unit - Hiking Rental';

        $dashboardTitle = 'Edit Unit Inventaris';

        $user = Session::user();

        $error = $_SESSION['unit_error'] ?? '';

        $errors = $_SESSION['unit_errors'] ?? [];

        $old = $_SESSION['unit_old'] ?? [];

        unset(
            $_SESSION['unit_error'],
            $_SESSION['unit_errors'],
            $_SESSION['unit_old']
        );

        // Mencegah data formulir lain muncul
        // pada halaman edit unit.
        if (
            (int) ($old['id_unit'] ?? 0) !== $idUnit
            || !isset($old['kode_unit'])
        ) {

            $old = [];

            $errors = [];
        }

        require __DIR__
            . '/../Views/unit_inventaris/edit.php';
    }

    /**
     * Memproses perubahan informasi administratif.
     */
    public function update(): void
    {
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        $this->validateRequest();

        $idUnit = $this->parseId(
            $_POST['id_unit'] ?? null
        );

        $unit = $this->unitService
            ->getDetailUnit($idUnit);

        if ($unit === null) {

            $_SESSION['unit_error'] =
                'Unit inventaris tidak ditemukan.';

            $this->redirect(
                'index.php?page=unit-inventaris'
            );
        }

        // Master peralatan, kondisi, dan status
        // tidak diubah melalui proses edit ini.
        $data = [
            'id_unit' => $idUnit,

            'kode_unit' => trim(
                $this->getInput('kode_unit')
            ),

            'tanggal_pengadaan' => trim(
                $this->getInput('tanggal_pengadaan')
            ),

            'catatan' => trim(
                $this->getInput('catatan')
            )
        ];

        $hasil = $this->unitService->editUnit(
            $idUnit,
            $data['kode_unit'],
            $data['tanggal_pengadaan'],
            $data['catatan']
        );

        if (!$hasil['success']) {

            $_SESSION['unit_error'] =
                $hasil['message'];

            $_SESSION['unit_errors'] =
                $hasil['errors'];

            $_SESSION['unit_old'] = $data;

            $this->redirect(
                'index.php?page=unit-inventaris-edit&id='
                . $idUnit
            );
        }

        unset(
            $_SESSION['unit_error'],
            $_SESSION['unit_errors'],
            $_SESSION['unit_old']
        );

        $_SESSION['unit_success'] =
            $hasil['message'];

        $this->redirect(
            'index.php?page=unit-inventaris-detail&id='
            . $idUnit
        );
    }

    /**
     * Memproses perubahan kondisi fisik
     * dan status operasional unit.
     */
    public function updateKondisiStatus(): void
    {
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        $this->validateRequest();

        $idUnit = $this->parseId(
            $_POST['id_unit'] ?? null
        );

        $unit = $this->unitService
            ->getDetailUnit($idUnit);

        if ($unit === null) {

            $_SESSION['unit_error'] =
                'Unit inventaris tidak ditemukan.';

            $this->redirect(
                'index.php?page=unit-inventaris'
            );
        }

        $kondisi = trim(
            $this->getInput('kondisi_unit')
        );

        $status = trim(
            $this->getInput('status_operasional')
        );

        $hasil = $this->unitService
            ->ubahKondisiStatus(
                $idUnit,
                $kondisi,
                $status
            );

        unset(
            $_SESSION['unit_success'],
            $_SESSION['unit_error'],
            $_SESSION['unit_errors'],
            $_SESSION['unit_old']
        );

        if ($hasil['success']) {

            $_SESSION['unit_success'] =
                $hasil['message'];

        } else {

            $_SESSION['unit_error'] =
                $hasil['message'];

            $_SESSION['unit_errors'] =
                $hasil['errors'];

            $_SESSION['unit_old'] = [
                'id_unit' => $idUnit,
                'kondisi_unit' => $kondisi,
                'status_operasional' => $status
            ];
        }

        $this->redirect(
            'index.php?page=unit-inventaris-detail&id='
            . $idUnit
        );
    }

    /**
     * Memproses penghapusan unit inventaris.
     */
    public function delete(): void
    {
        AuthMiddleware::requireRole([
            'Petugas Gudang'
        ]);

        $this->validateRequest();

        $idUnit = $this->parseId(
            $_POST['id_unit'] ?? null
        );

        $hasil = $this->unitService
            ->hapusUnit($idUnit);

        unset(
            $_SESSION['unit_success'],
            $_SESSION['unit_error'],
            $_SESSION['unit_errors'],
            $_SESSION['unit_old']
        );

        if ($hasil['success']) {

            $_SESSION['unit_success'] =
                $hasil['message'];

        } else {

            $_SESSION['unit_error'] =
                $hasil['message'];
        }

        $this->redirect(
            'index.php?page=unit-inventaris'
        );
    }

    /**
     * Mengambil input formulir tambah unit.
     */
    private function getFormData(): array
    {
        return [

            'id_peralatan' => $this->parseId(
                $_POST['id_peralatan'] ?? null
            ),

            'kode_unit' => trim(
                $this->getInput('kode_unit')
            ),

            'kondisi_unit' => trim(
                $this->getInput('kondisi_unit')
            ),

            'status_operasional' => trim(
                $this->getInput('status_operasional')
            ),

            'tanggal_pengadaan' => trim(
                $this->getInput('tanggal_pengadaan')
            ),

            'catatan' => trim(
                $this->getInput('catatan')
            )
        ];
    }

    /**
     * Mengambil input POST yang bertipe string.
     */
    private function getInput(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value)
            ? $value
            : '';
    }

    /**
     * Mengambil parameter GET bertipe string.
     */
    private function getQuery(string $key): string
    {
        $value = $_GET[$key] ?? '';

        return is_string($value)
            ? $value
            : '';
    }

    /**
     * Memvalidasi ID dari parameter permintaan.
     */
    private function parseId(mixed $value): int
    {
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

        return $id !== false ? $id : 0;
    }

    /**
     * Memvalidasi metode HTTP dan CSRF token.
     */
    private function validateRequest(): void
    {
        if (
            ($_SERVER['REQUEST_METHOD'] ?? '')
            !== 'POST'
        ) {

            header('Allow: POST');

            http_response_code(405);

            exit('405 - Method Not Allowed');
        }

        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token)
            || $token === ''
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