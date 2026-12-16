<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Pengujian hanya dapat dijalankan melalui CLI.');
}

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../app/Services/KatalogService.php';

$lulus = 0;
$gagal = 0;

function periksa(
    string $nama,
    bool $hasil
): void {
    global $lulus, $gagal;

    if ($hasil) {
        $lulus++;
        echo "[LULUS] {$nama}" . PHP_EOL;
    } else {
        $gagal++;
        echo "[GAGAL] {$nama}" . PHP_EOL;
    }
}

function judul(string $nama): void
{
    echo PHP_EOL;
    echo str_repeat('=', 60) . PHP_EOL;
    echo $nama . PHP_EOL;
    echo str_repeat('=', 60) . PHP_EOL;
}

function ambilId(array $data): array
{
    return array_map(
        static function (array $item): int {
            return (int) $item['id_peralatan'];
        },
        $data
    );
}

try {
    $database = new Database();

    $connection = $database->getConnection();

    $service = new KatalogService(
        $connection
    );

    /*
     * Data simulasi untuk pengujian algoritma.
     * Data ini tidak disimpan ke database.
     */
    $data = [
        [
            'id_peralatan' => 1,
            'id_kategori' => 1,
            'nama_peralatan' => 'Tenda Dome 4P',
            'merek' => 'Eiger',
            'nama_kategori' => 'Tenda',
            'harga_sewa_per_hari' => 50000
        ],
        [
            'id_peralatan' => 2,
            'id_kategori' => 2,
            'nama_peralatan' => 'Carrier 60L',
            'merek' => 'Consina',
            'nama_kategori' => 'Carrier',
            'harga_sewa_per_hari' => 35000
        ],
        [
            'id_peralatan' => 3,
            'id_kategori' => 3,
            'nama_peralatan' => 'Sleeping Bag',
            'merek' => 'Eiger',
            'nama_kategori' => 'Sleeping Bag',
            'harga_sewa_per_hari' => 20000
        ],
        [
            'id_peralatan' => 4,
            'id_kategori' => 1,
            'nama_peralatan' => 'Tenda Dome 2P',
            'merek' => 'Consina',
            'nama_kategori' => 'Tenda',
            'harga_sewa_per_hari' => 35000
        ],
        [
            'id_peralatan' => 5,
            'id_kategori' => 4,
            'nama_peralatan' => 'Matras Lipat',
            'merek' => null,
            'nama_kategori' => 'Matras',
            'harga_sewa_per_hari' => 15000
        ]
    ];

    $dataAsli = $data;

    /*
     * A. LINEAR SEARCH
     */
    judul('A. PENGUJIAN LINEAR SEARCH');

    periksa(
        'Pencarian berdasarkan nama peralatan',
        ambilId(
            $service->linearSearch(
                $data,
                'Dome 4P'
            )
        ) === [1]
    );

    periksa(
        'Pencarian berdasarkan sebagian kata',
        ambilId(
            $service->linearSearch(
                $data,
                'tenda'
            )
        ) === [1, 4]
    );

    periksa(
        'Pencarian berdasarkan merek',
        ambilId(
            $service->linearSearch(
                $data,
                'Eiger'
            )
        ) === [1, 3]
    );

    periksa(
        'Pencarian berdasarkan kategori',
        ambilId(
            $service->linearSearch(
                $data,
                'Carrier'
            )
        ) === [2]
    );

    periksa(
        'Pencarian tidak membedakan huruf besar dan kecil',
        ambilId(
            $service->linearSearch(
                $data,
                'TENDA'
            )
        ) === [1, 4]
    );

    periksa(
        'Spasi tambahan pada kata kunci diabaikan',
        ambilId(
            $service->linearSearch(
                $data,
                '  Eiger  '
            )
        ) === [1, 3]
    );

    periksa(
        'Kata kunci kosong menampilkan seluruh data',
        $service->linearSearch(
            $data,
            ''
        ) === $data
    );

    periksa(
        'Kata kunci tidak ditemukan menghasilkan array kosong',
        $service->linearSearch(
            $data,
            'PeralatanTidakAda123'
        ) === []
    );

    /*
     * B. FILTER KATEGORI
     */
    judul('B. PENGUJIAN FILTER KATEGORI');

    periksa(
        'Filter kategori Tenda',
        ambilId(
            $service->filterKategori(
                $data,
                1
            )
        ) === [1, 4]
    );

    periksa(
        'Filter kategori Sleeping Bag',
        ambilId(
            $service->filterKategori(
                $data,
                3
            )
        ) === [3]
    );

    periksa(
        'Kategori tidak ditemukan menghasilkan array kosong',
        $service->filterKategori(
            $data,
            999
        ) === []
    );

    /*
     * C. MERGE SORT
     */
    judul('C. PENGUJIAN MERGE SORT');

    periksa(
        'Pengurutan nama A-Z',
        ambilId(
            $service->mergeSort(
                $data,
                'nama_asc'
            )
        ) === [2, 5, 3, 4, 1]
    );

    periksa(
        'Pengurutan nama Z-A',
        ambilId(
            $service->mergeSort(
                $data,
                'nama_desc'
            )
        ) === [1, 4, 3, 5, 2]
    );

    periksa(
        'Pengurutan harga terendah',
        ambilId(
            $service->mergeSort(
                $data,
                'harga_asc'
            )
        ) === [5, 3, 2, 4, 1]
    );

    periksa(
        'Pengurutan harga tertinggi',
        ambilId(
            $service->mergeSort(
                $data,
                'harga_desc'
            )
        ) === [1, 2, 4, 3, 5]
    );

    periksa(
        'Merge Sort pada array kosong',
        $service->mergeSort(
            [],
            'nama_asc'
        ) === []
    );

    periksa(
        'Merge Sort pada satu elemen',
        $service->mergeSort(
            [$data[0]],
            'harga_asc'
        ) === [$data[0]]
    );

    periksa(
        'Kriteria pengurutan tidak valid menggunakan nama A-Z',
        ambilId(
            $service->mergeSort(
                $data,
                'sort_tidak_valid'
            )
        ) === [2, 5, 3, 4, 1]
    );

    periksa(
        'Merge Sort tidak mengubah data asli',
        $data === $dataAsli
    );

    /*
     * D. KOMBINASI ALGORITMA
     */
    judul('D. PENGUJIAN KOMBINASI ALGORITMA');

    $hasil = $service->filterKategori(
        $data,
        1
    );

    $hasil = $service->linearSearch(
        $hasil,
        'Dome'
    );

    $hasil = $service->mergeSort(
        $hasil,
        'harga_asc'
    );

    periksa(
        'Kombinasi filter, pencarian, dan sorting',
        ambilId($hasil) === [4, 1]
    );

    $hasil = $service->linearSearch(
        $data,
        'Eiger'
    );

    $hasil = $service->mergeSort(
        $hasil,
        'harga_desc'
    );

    periksa(
        'Kombinasi pencarian merek dan harga tertinggi',
        ambilId($hasil) === [1, 3]
    );

    /*
     * E. INTEGRASI MODEL DAN SERVICE
     */
    judul('E. PENGUJIAN INTEGRASI MODEL DAN SERVICE');

    $pilihan =
        $service->getDaftarPengurutan();

    periksa(
        'Tersedia empat pilihan pengurutan',
        count($pilihan) === 4
            && isset(
                $pilihan['nama_asc'],
                $pilihan['nama_desc'],
                $pilihan['harga_asc'],
                $pilihan['harga_desc']
            )
    );

    $kategori =
        $service->getDaftarKategori();

    periksa(
        'Data kategori berhasil diperoleh',
        is_array($kategori)
    );

    /*
     * Membandingkan katalog dengan data
     * peralatan dan kategori aktif pada database.
     */
    $dataAktif = $connection->query(
        "SELECT p.id_peralatan
         FROM peralatan p
         INNER JOIN kategori k
             ON p.id_kategori = k.id_kategori
         WHERE p.status_aktif = 1
             AND k.status_aktif = 1"
    )->fetchAll(PDO::FETCH_COLUMN);

    $idAktif = array_map(
        'intval',
        $dataAktif
    );

    $katalog = $service->getKatalog();

    $idKatalog = ambilId($katalog);

    sort($idAktif);
    sort($idKatalog);

    periksa(
        'Katalog hanya memuat seluruh peralatan dan kategori aktif',
        $idKatalog === $idAktif
    );

    $detailSesuai = true;

    foreach ($katalog as $item) {
        $idPeralatan =
            (int) $item['id_peralatan'];

        $detail =
            $service->getDetailPeralatan(
                $idPeralatan
            );

        if (
            $detail === null
            ||
            (int) $detail['id_peralatan']
                !== $idPeralatan
        ) {
            $detailSesuai = false;
            break;
        }
    }

    periksa(
        'Detail peralatan aktif dapat diakses',
        !empty($katalog) && $detailSesuai
    );

    periksa(
        'ID peralatan tidak valid menghasilkan null',
        $service->getDetailPeralatan(0)
            === null
    );

} catch (Throwable $e) {
    $gagal++;

    echo PHP_EOL;

    echo '[ERROR] '
        . $e->getMessage()
        . PHP_EOL;
}

judul('HASIL PENGUJIAN ALGORITMA KATALOG');

echo "Lulus : {$lulus}" . PHP_EOL;
echo "Gagal : {$gagal}" . PHP_EOL;
echo "Total : "
    . ($lulus + $gagal)
    . PHP_EOL;

if ($gagal === 0) {
    echo PHP_EOL;

    echo 'SELURUH PENGUJIAN BERHASIL.'
        . PHP_EOL;

    exit(0);
}

echo PHP_EOL;

echo 'TERDAPAT PENGUJIAN YANG BELUM BERHASIL.'
    . PHP_EOL;

exit(1);