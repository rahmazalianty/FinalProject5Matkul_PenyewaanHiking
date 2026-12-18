<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__
    . '/../config/Database.php';

require_once __DIR__
    . '/../app/Services/PenyewaanService.php';

require_once __DIR__
    . '/../app/Services/KatalogService.php';

require_once __DIR__
    . '/../app/Services/KetersediaanService.php';

$lulus = 0;
$gagal = 0;

function uji(
    bool $kondisi,
    string $pesan
): void {
    global $lulus, $gagal;

    if ($kondisi) {
        echo "[LULUS] {$pesan}\n";
        $lulus++;
    } else {
        echo "[GAGAL] {$pesan}\n";
        $gagal++;
    }
}

echo "========================================\n";
echo " PENGUJIAN PENGAJUAN PENYEWAAN\n";
echo "========================================\n\n";

$connection = null;
$idPenyewaan = null;

try {
    // Membuat koneksi database.
    $database = new Database();

    $connection = $database->getConnection();

    $service = new PenyewaanService(
        $connection
    );

    $katalogService = new KatalogService(
        $connection
    );

    $ketersediaanService = new KetersediaanService(
        $connection
    );

    // Mengambil pelanggan aktif.
    $sql = "SELECT u.id_pengguna
            FROM pengguna u
            INNER JOIN peran p
                ON u.id_peran = p.id_peran
            WHERE p.nama_peran = 'Pelanggan'
                AND u.status_aktif = 1
            ORDER BY u.id_pengguna ASC
            LIMIT 1";

    $stmt = $connection->query($sql);

    $pelanggan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pelanggan) {
        throw new RuntimeException(
            'Belum ada pelanggan aktif untuk pengujian.'
        );
    }

    $idPelanggan = (int) $pelanggan['id_pengguna'];

    // Menyiapkan periode pengujian.
    $tanggalMulai = date('Y-m-d', strtotime('+1 day'));

    $tanggalSelesai = date('Y-m-d', strtotime('+3 days'));

    // Mencari peralatan yang tersedia.
    $daftarPeralatan = $katalogService->getKatalog();

    $peralatanUji = null;

    foreach ($daftarPeralatan as $alat) {
        $hasil = $ketersediaanService
            ->cekKetersediaan(
                (int) $alat['id_peralatan'],
                $tanggalMulai,
                $tanggalSelesai,
                1
            );

        if (
            !empty($hasil['success'])
            && !empty($hasil['tersedia'])
        ) {
            $peralatanUji = $alat;

            break;
        }
    }

    if ($peralatanUji === null) {
        throw new RuntimeException(
            'Tidak ada peralatan tersedia untuk periode pengujian.'
        );
    }

    $idPeralatan = (int) $peralatanUji['id_peralatan'];

    $dataValid = [
        [
            'id_peralatan' => $idPeralatan,
            'jumlah' => 1
        ]
    ];

    // Memulai transaksi pengujian.
    $connection->beginTransaction();

    echo "A. VALIDASI PENGAJUAN\n";
    echo "----------------------------------------\n";

    $hasil = $service->ajukanPenyewaan(
        0,
        $tanggalMulai,
        $tanggalSelesai,
        $dataValid
    );

    uji(
        !$hasil['success'],
        'Menolak pelanggan tidak valid'
    );

    $hasil = $service->ajukanPenyewaan(
        $idPelanggan,
        '',
        $tanggalSelesai,
        $dataValid
    );

    uji(
        !$hasil['success'],
        'Menolak tanggal mulai kosong'
    );

    $hasil = $service->ajukanPenyewaan(
        $idPelanggan,
        date('Y-m-d', strtotime('-1 day')),
        $tanggalSelesai,
        $dataValid
    );

    uji(
        !$hasil['success'],
        'Menolak tanggal mulai yang sudah berlalu'
    );

    $hasil = $service->ajukanPenyewaan(
        $idPelanggan,
        $tanggalSelesai,
        $tanggalMulai,
        $dataValid
    );

    uji(
        !$hasil['success'],
        'Menolak periode penyewaan terbalik'
    );

    $hasil = $service->ajukanPenyewaan(
        $idPelanggan,
        $tanggalMulai,
        $tanggalSelesai,
        []
    );

    uji(
        !$hasil['success'],
        'Menolak pengajuan tanpa peralatan'
    );

    $hasil = $service->ajukanPenyewaan(
        $idPelanggan,
        $tanggalMulai,
        $tanggalSelesai,
        [
            [
                'id_peralatan' => $idPeralatan,
                'jumlah' => 0
            ]
        ]
    );

    uji(
        !$hasil['success'],
        'Menolak jumlah unit nol'
    );

    $hasil = $service->ajukanPenyewaan(
        $idPelanggan,
        $tanggalMulai,
        $tanggalSelesai,
        [
            [
                'id_peralatan' => $idPeralatan,
                'jumlah' => -1
            ]
        ]
    );

    uji(
        !$hasil['success'],
        'Menolak jumlah unit negatif'
    );

    $hasil = $service->ajukanPenyewaan(
        $idPelanggan,
        $tanggalMulai,
        $tanggalSelesai,
        array_merge($dataValid, $dataValid)
    );

    uji(
        !$hasil['success'],
        'Menolak peralatan duplikat'
    );

    $hasil = $service->ajukanPenyewaan(
        $idPelanggan,
        $tanggalMulai,
        $tanggalSelesai,
        [
            [
                'id_peralatan' => 0,
                'jumlah' => 1
            ]
        ]
    );

    uji(
        !$hasil['success'],
        'Menolak ID peralatan tidak valid'
    );

    echo "\nB. PENYIMPANAN PENGAJUAN\n";
    echo "----------------------------------------\n";

    $hasil = $service->ajukanPenyewaan(
        $idPelanggan,
        $tanggalMulai,
        $tanggalSelesai,
        $dataValid,
        'Data pengujian sementara.'
    );

    uji(
        $hasil['success'],
        'Pengajuan penyewaan valid berhasil'
    );

    if (!$hasil['success']) {
        throw new RuntimeException(
            $hasil['message']
        );
    }

    $idPenyewaan = (int) $hasil['id_penyewaan'];

    uji(
        $idPenyewaan > 0,
        'ID penyewaan berhasil dihasilkan'
    );

    uji(
        !empty($hasil['kode_penyewaan'])
        && strlen($hasil['kode_penyewaan']) <= 30,
        'Kode penyewaan valid'
    );

    echo "\nC. DETAIL DAN RIWAYAT PENYEWAAN\n";
    echo "----------------------------------------\n";

    $detail = $service->getDetailPenyewaan(
        $idPenyewaan,
        $idPelanggan
    );

    uji(
        $detail !== null,
        'Detail penyewaan berhasil dibaca'
    );

    if ($detail === null) {
        throw new RuntimeException(
            'Detail penyewaan tidak ditemukan.'
        );
    }

    uji(
        $detail['penyewaan']['status_penyewaan']
            === 'Menunggu',
        'Status awal penyewaan adalah Menunggu'
    );

    uji(
        count($detail['detail_peralatan']) === 1,
        'Detail peralatan berhasil disimpan'
    );

    uji(
        (int) $detail['penyewaan']['durasi_hari'] === 3,
        'Durasi penyewaan dihitung secara inklusif'
    );

    uji(
        count($detail['riwayat_status']) === 1
        && $detail['riwayat_status'][0]['status_baru']
            === 'Menunggu',
        'Riwayat status awal berhasil disimpan'
    );

    $riwayat = $service->getRiwayatPenyewaan(
        $idPelanggan
    );

    $idRiwayat = array_map(
        'intval',
        array_column(
            $riwayat,
            'id_penyewaan'
        )
    );

    uji(
        in_array(
            $idPenyewaan,
            $idRiwayat,
            true
        ),
        'Pengajuan muncul pada riwayat pelanggan'
    );

    echo "\nD. KEAMANAN AKSES TRANSAKSI\n";
    echo "----------------------------------------\n";

    $idBukanPemilik = $idPelanggan === 1
        ? 2
        : 1;

    $detailLain = $service->getDetailPenyewaan(
        $idPenyewaan,
        $idBukanPemilik
    );

    uji(
        $detailLain === null,
        'Menolak akses transaksi bukan miliknya'
    );

    echo "\nE. KETERSEDIAAN SETELAH PENGAJUAN\n";
    echo "----------------------------------------\n";

    $hasil = $ketersediaanService->cekKetersediaan(
        $idPeralatan,
        $tanggalMulai,
        $tanggalSelesai,
        1
    );

    uji(
        !empty($hasil['success'])
        && !empty($hasil['tersedia']),
        'Pengajuan Menunggu belum mengunci kapasitas'
    );

} catch (Throwable $e) {
    echo "\n[ERROR] " . $e->getMessage() . "\n";

    $gagal++;

} finally {
    echo "\nF. PEMERIKSAAN ROLLBACK\n";
    echo "----------------------------------------\n";

    if (
        $connection instanceof PDO
        && $connection->inTransaction()
    ) {
        $connection->rollBack();

        echo "ROLLBACK berhasil dilakukan.\n";

        if ($idPenyewaan !== null) {
            $hasil = $service->getDetailPenyewaan(
                $idPenyewaan,
                $idPelanggan
            );

            uji(
                $hasil === null,
                'Data pengujian berhasil dibersihkan'
            );
        }
    }
}

echo "\n========================================\n";
echo " HASIL PENGUJIAN PENGAJUAN PENYEWAAN\n";
echo "========================================\n";
echo "Lulus : {$lulus}\n";
echo "Gagal : {$gagal}\n";
echo "Total : " . ($lulus + $gagal) . "\n";
echo "========================================\n";

exit($gagal === 0 ? 0 : 1);