<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Peralatan.php';
require_once __DIR__ . '/../Models/Kategori.php';

class KatalogService
{
    private Peralatan $peralatanModel;
    private Kategori $kategoriModel;

    private const DAFTAR_PENGURUTAN = [
        'nama_asc' => 'Nama A-Z',
        'nama_desc' => 'Nama Z-A',
        'harga_asc' => 'Harga Terendah',
        'harga_desc' => 'Harga Tertinggi'
    ];

    public function __construct(PDO $connection)
    {
        $this->peralatanModel = new Peralatan(
            $connection
        );

        $this->kategoriModel = new Kategori(
            $connection
        );
    }

    /**
     * Mengambil pilihan pengurutan katalog.
     */
    public function getDaftarPengurutan(): array
    {
        return self::DAFTAR_PENGURUTAN;
    }

    /**
     * Mengambil seluruh kategori aktif.
     */
    public function getDaftarKategori(): array
    {
        return $this->kategoriModel->getAllAktif();
    }

    /**
     * Mengambil data katalog dan menerapkan
     * pencarian, filter, serta pengurutan.
     */
    public function getKatalog(
        string $keyword = '',
        ?int $idKategori = null,
        string $pengurutan = 'nama_asc'
    ): array {
        $keyword = trim($keyword);

        if (!array_key_exists(
            $pengurutan,
            self::DAFTAR_PENGURUTAN
        )) {
            $pengurutan = 'nama_asc';
        }

        /*
         * Mengambil peralatan yang aktif
         * dan memiliki kategori aktif.
         */
        $peralatan =
            $this->peralatanModel->getAllAktif();

        /*
         * Menerapkan filter kategori.
         */
        if ($idKategori !== null && $idKategori > 0) {
            $peralatan = $this->filterKategori(
                $peralatan,
                $idKategori
            );
        }

        /*
         * Menerapkan algoritma Linear Search.
         */
        $peralatan = $this->linearSearch(
            $peralatan,
            $keyword
        );

        /*
         * Menerapkan algoritma Merge Sort.
         */
        return $this->mergeSort(
            $peralatan,
            $pengurutan
        );
    }

    /**
     * Mengambil detail peralatan aktif
     * untuk ditampilkan pada katalog publik.
     */
    public function getDetailPeralatan(
        int $idPeralatan
    ): ?array {
        if ($idPeralatan <= 0) {
            return null;
        }

        return $this->peralatanModel->getById(
            $idPeralatan
        );
    }

    /**
     * Algoritma Linear Search.
     *
     * Memeriksa setiap peralatan berdasarkan
     * nama, merek, dan kategori.
     */
    public function linearSearch(
        array $data,
        string $keyword
    ): array {
        $keyword = trim($keyword);

        if ($keyword === '') {
            return array_values($data);
        }

        $keyword = mb_strtolower(
            $keyword,
            'UTF-8'
        );

        $hasil = [];

        foreach ($data as $item) {
            $nama = mb_strtolower(
                (string) ($item['nama_peralatan'] ?? ''),
                'UTF-8'
            );

            $merek = mb_strtolower(
                (string) ($item['merek'] ?? ''),
                'UTF-8'
            );

            $kategori = mb_strtolower(
                (string) ($item['nama_kategori'] ?? ''),
                'UTF-8'
            );

            if (
                mb_strpos(
                    $nama,
                    $keyword,
                    0,
                    'UTF-8'
                ) !== false
                ||
                mb_strpos(
                    $merek,
                    $keyword,
                    0,
                    'UTF-8'
                ) !== false
                ||
                mb_strpos(
                    $kategori,
                    $keyword,
                    0,
                    'UTF-8'
                ) !== false
            ) {
                $hasil[] = $item;
            }
        }

        return $hasil;
    }

    /**
     * Melakukan filter berdasarkan kategori.
     */
    public function filterKategori(
        array $data,
        int $idKategori
    ): array {
        $hasil = [];

        foreach ($data as $item) {
            if (
                (int) ($item['id_kategori'] ?? 0)
                    === $idKategori
            ) {
                $hasil[] = $item;
            }
        }

        return $hasil;
    }

    /**
     * Algoritma Merge Sort.
     *
     * Membagi data secara rekursif menjadi
     * dua bagian, mengurutkan setiap bagian,
     * lalu menggabungkannya kembali.
     */
    public function mergeSort(
        array $data,
        string $pengurutan = 'nama_asc'
    ): array {
        if (!array_key_exists(
            $pengurutan,
            self::DAFTAR_PENGURUTAN
        )) {
            $pengurutan = 'nama_asc';
        }

        $data = array_values($data);

        $jumlahData = count($data);

        /*
         * Base case:
         * Data kosong atau satu elemen
         * sudah dianggap terurut.
         */
        if ($jumlahData <= 1) {
            return $data;
        }

        /*
         * Divide:
         * Membagi data menjadi dua bagian.
         */
        $tengah = intdiv($jumlahData, 2);

        $kiri = array_slice(
            $data,
            0,
            $tengah
        );

        $kanan = array_slice(
            $data,
            $tengah
        );

        /*
         * Conquer:
         * Mengurutkan masing-masing bagian.
         */
        $kiri = $this->mergeSort(
            $kiri,
            $pengurutan
        );

        $kanan = $this->mergeSort(
            $kanan,
            $pengurutan
        );

        /*
         * Combine:
         * Menggabungkan data yang terurut.
         */
        return $this->merge(
            $kiri,
            $kanan,
            $pengurutan
        );
    }

    /**
     * Menggabungkan dua array terurut.
     */
    private function merge(
        array $kiri,
        array $kanan,
        string $pengurutan
    ): array {
        $hasil = [];

        $i = 0;
        $j = 0;

        $jumlahKiri = count($kiri);
        $jumlahKanan = count($kanan);

        while (
            $i < $jumlahKiri
            &&
            $j < $jumlahKanan
        ) {
            $perbandingan =
                $this->bandingkanPeralatan(
                    $kiri[$i],
                    $kanan[$j],
                    $pengurutan
                );

            if ($perbandingan <= 0) {
                $hasil[] = $kiri[$i];
                $i++;
            } else {
                $hasil[] = $kanan[$j];
                $j++;
            }
        }

        /*
         * Memasukkan sisa data bagian kiri.
         */
        while ($i < $jumlahKiri) {
            $hasil[] = $kiri[$i];
            $i++;
        }

        /*
         * Memasukkan sisa data bagian kanan.
         */
        while ($j < $jumlahKanan) {
            $hasil[] = $kanan[$j];
            $j++;
        }

        return $hasil;
    }

    /**
     * Membandingkan dua peralatan berdasarkan
     * kriteria pengurutan yang dipilih.
     */
    private function bandingkanPeralatan(
        array $a,
        array $b,
        string $pengurutan
    ): int {
        $namaA = mb_strtolower(
            (string) ($a['nama_peralatan'] ?? ''),
            'UTF-8'
        );

        $namaB = mb_strtolower(
            (string) ($b['nama_peralatan'] ?? ''),
            'UTF-8'
        );

        $hargaA = (float)
            ($a['harga_sewa_per_hari'] ?? 0);

        $hargaB = (float)
            ($b['harga_sewa_per_hari'] ?? 0);

        switch ($pengurutan) {
            case 'nama_desc':
                return strcmp(
                    $namaB,
                    $namaA
                );

            case 'harga_asc':
                $hasil = $hargaA <=> $hargaB;

                if ($hasil !== 0) {
                    return $hasil;
                }

                return strcmp(
                    $namaA,
                    $namaB
                );

            case 'harga_desc':
                $hasil = $hargaB <=> $hargaA;

                if ($hasil !== 0) {
                    return $hasil;
                }

                return strcmp(
                    $namaA,
                    $namaB
                );

            case 'nama_asc':
            default:
                return strcmp(
                    $namaA,
                    $namaB
                );
        }
    }
}