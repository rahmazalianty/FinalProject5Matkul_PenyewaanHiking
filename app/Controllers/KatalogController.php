<?php

declare(strict_types=1);

require_once __DIR__ . '/../Services/KatalogService.php';
require_once __DIR__ . '/../Services/KetersediaanService.php';

class KatalogController
{
    private KatalogService $katalogService;

    private KetersediaanService $ketersediaanService;

    public function __construct(PDO $connection)
    {
        $this->katalogService = new KatalogService(
            $connection
        );

        $this->ketersediaanService =
            new KetersediaanService(
                $connection
            );
    }

    /**
     * Menampilkan halaman katalog publik
     * dengan pencarian, filter, dan pengurutan.
     */
    public function index(): void
    {
        $pageTitle = 'Katalog Peralatan - Hiking Rental';

        /*
         * Mengambil parameter pencarian.
         */
        $keyword = trim(
            $this->getQuery('keyword')
        );

        $keyword = mb_substr(
            $keyword,
            0,
            150,
            'UTF-8'
        );

        /*
         * Mengambil parameter kategori.
         */
        $idKategori = $this->parseId(
            $this->getQuery('id_kategori')
        );

        $idKategori = $idKategori > 0
            ? $idKategori
            : null;

        /*
         * Mengambil pilihan pengurutan.
         */
        $daftarPengurutan =
            $this->katalogService
                ->getDaftarPengurutan();

        $pengurutan = $this->getQuery(
            'pengurutan',
            'nama_asc'
        );

        if (!array_key_exists(
            $pengurutan,
            $daftarPengurutan
        )) {
            $pengurutan = 'nama_asc';
        }

        /*
         * Mengambil kategori aktif.
         */
        $daftarKategori =
            $this->katalogService
                ->getDaftarKategori();

        /*
         * Memproses filter, Linear Search,
         * dan Merge Sort melalui Service.
         */
        $daftarPeralatan =
            $this->katalogService->getKatalog(
                $keyword,
                $idKategori,
                $pengurutan
            );

        $jumlahHasil = count(
            $daftarPeralatan
        );

        require __DIR__
            . '/../Views/katalog/index.php';
    }

    /**
     * Menampilkan informasi detail peralatan
     * dan hasil pemeriksaan ketersediaan.
     */
    public function detail(): void
    {
        $idPeralatan = $this->parseId(
            $this->getQuery('id')
        );

        if ($idPeralatan <= 0) {
            $this->tampilkanTidakDitemukan();
            return;
        }

        $peralatan =
            $this->katalogService
                ->getDetailPeralatan(
                    $idPeralatan
                );

        /*
         * Peralatan nonaktif atau berada dalam
         * kategori nonaktif tidak dapat diakses
         * melalui detail katalog publik.
         */
        if ($peralatan === null) {
            $this->tampilkanTidakDitemukan();
            return;
        }

        $pageTitle =
            $peralatan['nama_peralatan']
            . ' - Hiking Rental';

        /*
         * Nilai awal formulir ketersediaan.
         */
        $tanggalMulai = date('Y-m-d');

        $tanggalSelesai = date('Y-m-d');

        $jumlah = '1';

        $hasilKetersediaan = null;

        $errors = [];

        /*
         * Pemeriksaan hanya dijalankan apabila
         * pengguna mengirim formulir ketersediaan.
         */
        if ($this->getQuery('cek') === '1') {
            $tanggalMulai = trim(
                $this->getQuery('tanggal_mulai')
            );

            $tanggalSelesai = trim(
                $this->getQuery('tanggal_selesai')
            );

            $jumlah = trim(
                $this->getQuery('jumlah')
            );

            $jumlahValid = $this->parseId(
                $jumlah
            );

            if ($jumlahValid <= 0) {
                $errors['jumlah'] =
                    'Jumlah peralatan harus '
                    . 'berupa bilangan bulat '
                    . 'minimal 1 unit.';
            }

            if (empty($errors)) {
                $hasilKetersediaan =
                    $this->ketersediaanService
                        ->cekKetersediaan(
                            $idPeralatan,
                            $tanggalMulai,
                            $tanggalSelesai,
                            $jumlahValid
                        );

                $errors =
                    $hasilKetersediaan['errors']
                    ?? [];
            }
        }

        require __DIR__
            . '/../Views/katalog/detail.php';
    }

    /**
     * Mengambil parameter GET secara aman.
     */
    private function getQuery(
        string $key,
        string $default = ''
    ): string {
        $value = $_GET[$key] ?? $default;

        return is_string($value)
            ? $value
            : $default;
    }

    /**
     * Memvalidasi ID atau jumlah numerik.
     */
    private function parseId(
        string $value
    ): int {
        if (!ctype_digit($value)) {
            return 0;
        }

        $result = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 2147483647
                ]
            ]
        );

        return $result !== false
            ? (int) $result
            : 0;
    }

    /**
     * Menampilkan respons ketika peralatan
     * tidak ditemukan pada katalog publik.
     */
    private function tampilkanTidakDitemukan(): void
    {
        http_response_code(404);

        $pageTitle =
            'Peralatan Tidak Ditemukan - Hiking Rental';

        require __DIR__
            . '/../Views/layouts/header.php';

        echo '
            <main class="container py-5">
                <div class="text-center py-5">

                    <i class="bi bi-search
                        display-3 text-secondary">
                    </i>

                    <h1 class="h3 mt-4">
                        Peralatan Tidak Ditemukan
                    </h1>

                    <p class="text-muted">
                        Peralatan tidak tersedia
                        atau tidak dapat diakses
                        melalui katalog publik.
                    </p>

                    <a href="index.php?page=katalog"
                       class="btn btn-success">
                        Kembali ke Katalog
                    </a>

                </div>
            </main>
        ';

        require __DIR__
            . '/../Views/layouts/footer.php';
    }
}