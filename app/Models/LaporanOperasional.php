<?php

declare(strict_types=1);

class LaporanOperasional
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Ringkasan jumlah penyewaan berdasarkan status
     * dalam rentang tanggal pengajuan.
     */
    public function getRingkasanPenyewaan(
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $sql = "SELECT
                    COUNT(*) AS total_transaksi,
                    COALESCE(SUM(CASE WHEN status_penyewaan = 'Menunggu' THEN 1 ELSE 0 END), 0) AS total_menunggu,
                    COALESCE(SUM(CASE WHEN status_penyewaan = 'Dikonfirmasi' THEN 1 ELSE 0 END), 0) AS total_dikonfirmasi,
                    COALESCE(SUM(CASE WHEN status_penyewaan = 'Aktif' THEN 1 ELSE 0 END), 0) AS total_aktif,
                    COALESCE(SUM(CASE WHEN status_penyewaan = 'Dikembalikan' THEN 1 ELSE 0 END), 0) AS total_dikembalikan,
                    COALESCE(SUM(CASE WHEN status_penyewaan = 'Selesai' THEN 1 ELSE 0 END), 0) AS total_selesai,
                    COALESCE(SUM(CASE WHEN status_penyewaan = 'Ditolak' THEN 1 ELSE 0 END), 0) AS total_ditolak,
                    COALESCE(SUM(CASE WHEN status_penyewaan = 'Dibatalkan' THEN 1 ELSE 0 END), 0) AS total_dibatalkan
                FROM penyewaan
                WHERE 1 = 1";

        $params = [];

        if ($tanggalMulai !== null) {
            $sql .= " AND DATE(tanggal_pengajuan) >= :tanggal_mulai";
            $params['tanggal_mulai'] = $tanggalMulai;
        }

        if ($tanggalSelesai !== null) {
            $sql .= " AND DATE(tanggal_pengajuan) <= :tanggal_selesai";
            $params['tanggal_selesai'] = $tanggalSelesai;
        }

        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_transaksi' => (int) ($row['total_transaksi'] ?? 0),
            'total_menunggu' => (int) ($row['total_menunggu'] ?? 0),
            'total_dikonfirmasi' => (int) ($row['total_dikonfirmasi'] ?? 0),
            'total_aktif' => (int) ($row['total_aktif'] ?? 0),
            'total_dikembalikan' => (int) ($row['total_dikembalikan'] ?? 0),
            'total_selesai' => (int) ($row['total_selesai'] ?? 0),
            'total_ditolak' => (int) ($row['total_ditolak'] ?? 0),
            'total_dibatalkan' => (int) ($row['total_dibatalkan'] ?? 0)
        ];
    }

    /**
     * Ringkasan pendapatan pembayaran Terverifikasi.
     * Sewa dan Denda dipisahkan, tanpa join ke tabel lain
     * agar tidak terjadi duplikasi agregasi.
     */
    public function getRingkasanPendapatan(
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $sql = "SELECT
                    COALESCE(
                        SUM(
                            CASE
                                WHEN jenis_pembayaran = 'Sewa'
                                THEN jumlah_pembayaran
                                ELSE 0
                            END
                        ),
                        0
                    ) AS total_pendapatan_sewa,
                    COALESCE(
                        SUM(
                            CASE
                                WHEN jenis_pembayaran = 'Denda'
                                THEN jumlah_pembayaran
                                ELSE 0
                            END
                        ),
                        0
                    ) AS total_pendapatan_denda,
                    COALESCE(
                        SUM(
                            CASE
                                WHEN jenis_pembayaran = 'Sewa'
                                THEN 1
                                ELSE 0
                            END
                        ),
                        0
                    ) AS jumlah_pembayaran_sewa,
                    COALESCE(
                        SUM(
                            CASE
                                WHEN jenis_pembayaran = 'Denda'
                                THEN 1
                                ELSE 0
                            END
                        ),
                        0
                    ) AS jumlah_pembayaran_denda
                FROM pembayaran
                WHERE status_pembayaran = 'Terverifikasi'";

        $params = [];

        if ($tanggalMulai !== null) {
            $sql .= " AND DATE(tanggal_verifikasi) >= :tanggal_mulai";
            $params['tanggal_mulai'] = $tanggalMulai;
        }

        if ($tanggalSelesai !== null) {
            $sql .= " AND DATE(tanggal_verifikasi) <= :tanggal_selesai";
            $params['tanggal_selesai'] = $tanggalSelesai;
        }

        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $sewa = (float) ($row['total_pendapatan_sewa'] ?? 0);
        $denda = (float) ($row['total_pendapatan_denda'] ?? 0);

        return [
            'total_pendapatan_sewa' => $sewa,
            'total_pendapatan_denda' => $denda,
            'total_pendapatan' => $sewa + $denda,
            'jumlah_pembayaran_sewa' => (int) ($row['jumlah_pembayaran_sewa'] ?? 0),
            'jumlah_pembayaran_denda' => (int) ($row['jumlah_pembayaran_denda'] ?? 0)
        ];
    }

    /**
     * Daftar transaksi penyewaan untuk laporan operasional.
     * Agregasi pembayaran dilakukan via subquery terpisah
     * agar tidak menduplikasi nilai nominal.
     */
    public function getDaftarPenyewaan(
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null,
        ?string $status = null
    ): array {
        $sql = "SELECT
                    p.id_penyewaan,
                    p.kode_penyewaan,
                    u.nama_lengkap AS nama_pelanggan,
                    p.tanggal_pengajuan,
                    p.tanggal_mulai,
                    p.tanggal_selesai,
                    p.status_penyewaan,
                    (
                        SELECT COALESCE(SUM(pb.jumlah_pembayaran), 0)
                        FROM pembayaran pb
                        WHERE pb.id_penyewaan = p.id_penyewaan
                            AND pb.jenis_pembayaran = 'Sewa'
                            AND pb.status_pembayaran = 'Terverifikasi'
                    ) AS sewa_terverifikasi,
                    (
                        SELECT COALESCE(SUM(pb.jumlah_pembayaran), 0)
                        FROM pembayaran pb
                        WHERE pb.id_penyewaan = p.id_penyewaan
                            AND pb.jenis_pembayaran = 'Denda'
                            AND pb.status_pembayaran = 'Terverifikasi'
                    ) AS denda_terverifikasi
                FROM penyewaan p
                INNER JOIN pengguna u
                    ON p.id_pelanggan = u.id_pengguna
                WHERE 1 = 1";

        $params = [];

        if ($tanggalMulai !== null) {
            $sql .= " AND DATE(p.tanggal_pengajuan) >= :tanggal_mulai";
            $params['tanggal_mulai'] = $tanggalMulai;
        }

        if ($tanggalSelesai !== null) {
            $sql .= " AND DATE(p.tanggal_pengajuan) <= :tanggal_selesai";
            $params['tanggal_selesai'] = $tanggalSelesai;
        }

        if ($status !== null) {
            $sql .= " AND p.status_penyewaan = :status";
            $params['status'] = $status;
        }

        $sql .= " ORDER BY p.tanggal_pengajuan DESC, p.id_penyewaan DESC";

        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ringkasan kondisi & status operasional unit inventaris.
     */
    public function getRingkasanInventaris(): array
    {
        $sql = "SELECT
                    COUNT(*) AS total_unit,
                    COALESCE(SUM(CASE WHEN status_operasional = 'Siap' THEN 1 ELSE 0 END), 0) AS unit_siap,
                    COALESCE(SUM(CASE WHEN status_operasional = 'Perawatan' THEN 1 ELSE 0 END), 0) AS unit_perawatan,
                    COALESCE(SUM(CASE WHEN status_operasional = 'Hilang' THEN 1 ELSE 0 END), 0) AS unit_hilang,
                    COALESCE(SUM(CASE WHEN kondisi_unit = 'Baik' THEN 1 ELSE 0 END), 0) AS kondisi_baik,
                    COALESCE(SUM(CASE WHEN kondisi_unit = 'Rusak Ringan' THEN 1 ELSE 0 END), 0) AS kondisi_rusak_ringan,
                    COALESCE(SUM(CASE WHEN kondisi_unit = 'Rusak Berat' THEN 1 ELSE 0 END), 0) AS kondisi_rusak_berat
                FROM unit_inventaris";

        $stmt = $this->connection->query($sql);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_unit' => (int) ($row['total_unit'] ?? 0),
            'unit_siap' => (int) ($row['unit_siap'] ?? 0),
            'unit_perawatan' => (int) ($row['unit_perawatan'] ?? 0),
            'unit_hilang' => (int) ($row['unit_hilang'] ?? 0),
            'kondisi_baik' => (int) ($row['kondisi_baik'] ?? 0),
            'kondisi_rusak_ringan' => (int) ($row['kondisi_rusak_ringan'] ?? 0),
            'kondisi_rusak_berat' => (int) ($row['kondisi_rusak_berat'] ?? 0)
        ];
    }
}