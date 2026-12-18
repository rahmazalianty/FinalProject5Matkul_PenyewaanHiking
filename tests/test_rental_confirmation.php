<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../app/Services/PenyewaanService.php';
require_once __DIR__ . '/../app/Services/KonfirmasiPenyewaanService.php';
require_once __DIR__ . '/../app/Services/KatalogService.php';
require_once __DIR__ . '/../app/Services/KetersediaanService.php';

$lulus = 0;
$gagal = 0;

function uji(bool $kondisi, string $pesan): void
{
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
echo " PENGUJIAN KONFIRMASI PENYEWAAN\n";
echo "========================================\n";

$connection = null;
$idA = null;
$idB = null;

try {
    $database = new Database();

    $connection = $database->getConnection();

    $penyewaanService = new PenyewaanService(
        $connection
    );

    $konfirmasiService = new KonfirmasiPenyewaanService(
        $connection
    );

    $katalogService = new KatalogService(
        $connection
    );

    $ketersediaanService = new KetersediaanService(
        $connection
    );

    // Mengambil akun pelanggan dan petugas aktif.
    $sql = "SELECT u.id_pengguna
            FROM pengguna u
            INNER JOIN peran p
                ON u.id_peran = p.id_peran
            WHERE p.nama_peran = :nama_peran
                AND u.status_aktif = 1
            ORDER BY u.id_pengguna
            LIMIT 1";

    $stmt = $connection->prepare($sql);

    $stmt->execute([
        'nama_peran' => 'Pelanggan'
    ]);

    $idPelanggan = (int) $stmt->fetchColumn();

    $stmt->execute([
        'nama_peran' => 'Petugas Administrasi'
    ]);

    $idPetugas = (int) $stmt->fetchColumn();

    if ($idPelanggan <= 0 || $idPetugas <= 0) {
        throw new RuntimeException(
            'Akun pelanggan atau petugas aktif belum tersedia.'
        );
    }

    // Menentukan periode pengujian di masa depan.
    $tanggalMulai = date(
        'Y-m-d',
        strtotime('+7 days')
    );

    $tanggalSelesai = date(
        'Y-m-d',
        strtotime('+9 days')
    );

    // Mencari peralatan yang tersedia.
    $idPeralatan = 0;
    $kapasitas = 0;

    foreach ($katalogService->getKatalog() as $alat) {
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
            && (int) $hasil['jumlah_tersedia'] > 0
        ) {
            $idPeralatan = (int) $alat['id_peralatan'];

            $kapasitas = (int) $hasil['jumlah_tersedia'];

            break;
        }
    }

    if ($idPeralatan <= 0 || $kapasitas <= 0) {
        throw new RuntimeException(
            'Tidak ada peralatan tersedia untuk pengujian.'
        );
    }

    // Memulai transaksi sementara.
    $connection->beginTransaction();

    echo "\nA. MENYIAPKAN DATA PENGUJIAN\n";
    echo "----------------------------------------\n";

    // Pengajuan A meminta seluruh kapasitas tersedia.
    $hasilA = $penyewaanService->ajukanPenyewaan(
        $idPelanggan,
        $tanggalMulai,
        $tanggalSelesai,
        [
            [
                'id_peralatan' => $idPeralatan,
                'jumlah' => $kapasitas
            ]
        ],
        'Pengajuan uji A.'
    );

    uji(
        $hasilA['success'],
        'Pengajuan A berhasil dibuat'
    );

    if (!$hasilA['success']) {
        throw new RuntimeException(
            $hasilA['message']
        );
    }

    $idA = (int) $hasilA['id_penyewaan'];

    // Pengajuan B meminta satu unit pada periode sama.
    $hasilB = $penyewaanService->ajukanPenyewaan(
        $idPelanggan,
        $tanggalMulai,
        $tanggalSelesai,
        [
            [
                'id_peralatan' => $idPeralatan,
                'jumlah' => 1
            ]
        ],
        'Pengajuan uji B.'
    );

    uji(
        $hasilB['success'],
        'Pengajuan B berhasil dibuat pada periode sama'
    );

    if (!$hasilB['success']) {
        throw new RuntimeException(
            $hasilB['message']
        );
    }

    $idB = (int) $hasilB['id_penyewaan'];

    echo "\nB. VALIDASI HAK AKSES DAN INPUT\n";
    echo "----------------------------------------\n";

    $hasil = $konfirmasiService->konfirmasiPengajuan(
        $idA,
        $idPelanggan
    );

    uji(
        !$hasil['success'],
        'Pelanggan tidak dapat mengonfirmasi penyewaan'
    );

    $hasil = $konfirmasiService->konfirmasiPengajuan(
        0,
        $idPetugas
    );

    uji(
        !$hasil['success'],
        'Menolak ID penyewaan tidak valid'
    );

    $hasil = $konfirmasiService->tolakPengajuan(
        $idB,
        $idPetugas,
        ''
    );

    uji(
        !$hasil['success'],
        'Menolak alasan penolakan kosong'
    );

    echo "\nC. PENGUJIAN KONFIRMASI\n";
    echo "----------------------------------------\n";

    $hasil = $konfirmasiService->konfirmasiPengajuan(
        $idA,
        $idPetugas
    );

    uji(
        $hasil['success'],
        'Pengajuan A berhasil dikonfirmasi'
    );

    if (!$hasil['success']) {
        throw new RuntimeException(
            $hasil['message']
        );
    }

    $detail = $konfirmasiService
        ->getDetailPengajuan($idA);

    uji(
        $detail !== null
        && $detail['penyewaan']['status_penyewaan']
            === 'Dikonfirmasi'
        && (int) $detail['penyewaan']['id_petugas_konfirmasi']
            === $idPetugas,
        'Status dan identitas petugas tersimpan'
    );

    uji(
        $detail !== null
        && count($detail['riwayat_status']) === 2
        && $detail['riwayat_status'][1]['status_baru']
            === 'Dikonfirmasi',
        'Riwayat konfirmasi berhasil dicatat'
    );

    $hasil = $konfirmasiService->konfirmasiPengajuan(
        $idA,
        $idPetugas
    );

    uji(
        !$hasil['success'],
        'Mencegah konfirmasi ganda'
    );

    $hasil = $konfirmasiService->tolakPengajuan(
        $idA,
        $idPetugas,
        'Pengujian penolakan ulang.'
    );

    uji(
        !$hasil['success'],
        'Pengajuan terkonfirmasi tidak dapat ditolak'
    );

    echo "\nD. PENGUJIAN PENCEGAHAN OVERBOOKING\n";
    echo "----------------------------------------\n";

    // Kapasitas sudah digunakan oleh pengajuan A.
    $hasil = $konfirmasiService->konfirmasiPengajuan(
        $idB,
        $idPetugas
    );

    uji(
        !$hasil['success'],
        'Konfirmasi pengajuan B ditolak karena kapasitas habis'
    );

    $detailB = $konfirmasiService
        ->getDetailPengajuan($idB);

    uji(
        $detailB !== null
        && $detailB['penyewaan']['status_penyewaan']
            === 'Menunggu',
        'Pengajuan gagal konfirmasi tetap berstatus Menunggu'
    );

    echo "\nE. PENGUJIAN PENOLAKAN\n";
    echo "----------------------------------------\n";

    $alasan = 'Kapasitas peralatan tidak mencukupi.';

    $hasil = $konfirmasiService->tolakPengajuan(
        $idB,
        $idPetugas,
        $alasan
    );

    uji(
        $hasil['success'],
        'Pengajuan B berhasil ditolak'
    );

    $detailB = $konfirmasiService
        ->getDetailPengajuan($idB);

    uji(
        $detailB !== null
        && $detailB['penyewaan']['status_penyewaan']
            === 'Ditolak',
        'Status penolakan berhasil disimpan'
    );

    uji(
        $detailB !== null
        && count($detailB['riwayat_status']) === 2
        && $detailB['riwayat_status'][1]['status_baru']
            === 'Ditolak'
        && $detailB['riwayat_status'][1]['catatan']
            === $alasan
        && (int) $detailB['riwayat_status'][1]['id_pengubah']
            === $idPetugas,
        'Alasan dan identitas petugas penolakan tercatat'
    );

    $hasil = $konfirmasiService->tolakPengajuan(
        $idB,
        $idPetugas,
        $alasan
    );

    uji(
        !$hasil['success'],
        'Mencegah penolakan ganda'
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

        if ($idA !== null && $idB !== null) {
            uji(
                $konfirmasiService->getDetailPengajuan($idA)
                    === null
                && $konfirmasiService->getDetailPengajuan($idB)
                    === null,
                'Seluruh transaksi pengujian berhasil dibersihkan'
            );
        }
    } elseif ($idA !== null || $idB !== null) {
        uji(
            false,
            'Transaksi pengujian tidak dapat di-rollback'
        );
    }
}

echo "\n========================================\n";
echo " HASIL PENGUJIAN KONFIRMASI PENYEWAAN\n";
echo "========================================\n";
echo "Lulus : {$lulus}\n";
echo "Gagal : {$gagal}\n";
echo "Total : " . ($lulus + $gagal) . "\n";
echo "========================================\n";

exit($gagal === 0 ? 0 : 1);