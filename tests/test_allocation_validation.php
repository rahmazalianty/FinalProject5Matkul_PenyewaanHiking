<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Pengujian hanya melalui CLI.');
}

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../app/Models/AlokasiUnit.php';
require_once __DIR__ . '/../app/Services/AlokasiUnitService.php';

$database = new Database();
$connection = $database->getConnection();

$model = new AlokasiUnit($connection);
$service = new AlokasiUnitService($connection);

// ID transaksi simulasi yang sudah dialokasikan.
$idPenyewaan = 14;

$idPetugas = (int) $connection->query(
    "SELECT p.id_pengguna
     FROM pengguna p
     INNER JOIN peran r
        ON p.id_peran = r.id_peran
     WHERE r.nama_peran = 'Petugas Gudang'
        AND p.status_aktif = 1
     ORDER BY p.id_pengguna
     LIMIT 1"
)->fetchColumn();

$detail = $service->getDetailAlokasi(
    $idPenyewaan
);

if (
    $idPetugas <= 0
    || $detail === null
    || $detail['total_sisa'] !== 0
    || empty($detail['daftar_alokasi'])
) {
    exit(
        "Data pengujian alokasi lengkap belum tersedia."
        . PHP_EOL
    );
}

$alokasi = $detail['daftar_alokasi'][0];

$idDetail = (int) $alokasi['id_detail_penyewaan'];
$idUnit = (int) $alokasi['id_unit'];

$jumlahSebelum = count(
    $model->getAlokasiByPenyewaan(
        $idPenyewaan
    )
);

$lulus = 0;
$gagal = 0;

function periksa(
    string $nama,
    bool $hasil
): void {
    global $lulus, $gagal;

    if ($hasil) {
        $lulus++;
        echo "[LULUS] $nama" . PHP_EOL;
    } else {
        $gagal++;
        echo "[GAGAL] $nama" . PHP_EOL;
    }
}

$hasil = $service->alokasikanUnit(
    0,
    $idPetugas,
    []
);

periksa(
    'Menolak ID penyewaan tidak valid',
    $hasil['success'] === false
);

$hasil = $service->alokasikanUnit(
    $idPenyewaan,
    0,
    []
);

periksa(
    'Menolak petugas tidak valid',
    $hasil['success'] === false
);

$hasil = $service->alokasikanUnit(
    $idPenyewaan,
    $idPetugas,
    []
);

periksa(
    'Menolak pilihan unit kosong',
    $hasil['success'] === false
);

$hasil = $service->alokasikanUnit(
    $idPenyewaan,
    $idPetugas,
    [0 => [$idUnit]]
);

periksa(
    'Menolak detail penyewaan tidak valid',
    $hasil['success'] === false
);

$hasil = $service->alokasikanUnit(
    $idPenyewaan,
    $idPetugas,
    [$idDetail => [$idUnit]]
);

periksa(
    'Menolak alokasi tambahan pada transaksi lengkap',
    $hasil['success'] === false
);

$jumlahSesudah = count(
    $model->getAlokasiByPenyewaan(
        $idPenyewaan
    )
);

periksa(
    'Jumlah data alokasi tetap sama',
    $jumlahSebelum === $jumlahSesudah
);

echo PHP_EOL;
echo "==============================" . PHP_EOL;
echo "HASIL PENGUJIAN VALIDASI ALOKASI" . PHP_EOL;
echo "==============================" . PHP_EOL;
echo "Lulus : $lulus" . PHP_EOL;
echo "Gagal : $gagal" . PHP_EOL;
echo "Total : " . ($lulus + $gagal) . PHP_EOL;

exit($gagal === 0 ? 0 : 1);