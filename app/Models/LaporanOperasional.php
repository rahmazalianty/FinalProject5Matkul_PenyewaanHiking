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
     * Menambahkan filter rentang tanggal.
     */
    private function tambahFilterTanggal(
        string &$sql,
        array &$params,
        string $kolom,
        ?string $tanggalMulai,
        ?string $tanggalSelesai
    ): void {
        if ($tanggalMulai !== null) {
            $sql .= " AND DATE($kolom) >= :tanggal_mulai";
            $params['tanggal_mulai'] = $tanggalMulai;
        }

        if ($tanggalSelesai !== null) {
            $sql .= " AND DATE($kolom) <= :tanggal_selesai";
            $params['tanggal_selesai'] = $tanggalSelesai;
        }
    }

    /**
     * Mengambil ringkasan penyewaan berdasarkan status.
     */
    public function getRingkasanPenyewaan(
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $sql = "SELECT
                    COUNT(*) AS total_transaksi,

                    COALESCE(SUM(CASE
                        WHEN status_penyewaan = 'Menunggu'
                        THEN 1 ELSE 0
                    END), 0) AS total_menunggu,

                    COALESCE(SUM(CASE
                        WHEN status_penyewaan = 'Dikonfirmasi'
                        THEN 1 ELSE 0
                    END), 0) AS total_dikonfirmasi,

                    COALESCE(SUM(CASE
                        WHEN status_penyewaan = 'Aktif'
                        THEN 1 ELSE 0
                    END), 0) AS total_aktif,

                    COALESCE(SUM(CASE
                        WHEN status_penyewaan = 'Dikembalikan'
                        THEN 1 ELSE 0
                    END), 0) AS total_dikembalikan,

                    COALESCE(SUM(CASE
                        WHEN status_penyewaan = 'Selesai'
                        THEN 1 ELSE 0
                    END), 0) AS total_selesai,

                    COALESCE(SUM(CASE
                        WHEN status_penyewaan = 'Ditolak'
                        THEN 1 ELSE 0
                    END), 0) AS total_ditolak,

                    COALESCE(SUM(CASE
                        WHEN status_penyewaan = 'Dibatalkan'
                        THEN 1 ELSE 0
                    END), 0) AS total_dibatalkan

                FROM penyewaan
                WHERE 1 = 1";

        $params = [];

        $this->tambahFilterTanggal(
            $sql,
            $params,
            'tanggal_pengajuan',
            $tanggalMulai,
            $tanggalSelesai
        );

        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_transaksi' =>
                (int) ($row['total_transaksi'] ?? 0),

            'total_menunggu' =>
                (int) ($row['total_menunggu'] ?? 0),

            'total_dikonfirmasi' =>
                (int) ($row['total_dikonfirmasi'] ?? 0),

            'total_aktif' =>
                (int) ($row['total_aktif'] ?? 0),

            'total_dikembalikan' =>
                (int) ($row['total_dikembalikan'] ?? 0),

            'total_selesai' =>
                (int) ($row['total_selesai'] ?? 0),

            'total_ditolak' =>
                (int) ($row['total_ditolak'] ?? 0),

            'total_dibatalkan' =>
                (int) ($row['total_dibatalkan'] ?? 0)
        ];
    }

    /**
     * Menghitung pendapatan pembayaran terverifikasi.
     */
    public function getRingkasanPendapatan(
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $sql = "SELECT
                    COALESCE(SUM(CASE
                        WHEN jenis_pembayaran = 'Sewa'
                        THEN jumlah_pembayaran ELSE 0
                    END), 0) AS total_pendapatan_sewa,

                    COALESCE(SUM(CASE
                        WHEN jenis_pembayaran = 'Denda'
                        THEN jumlah_pembayaran ELSE 0
                    END), 0) AS total_pendapatan_denda,

                    COALESCE(SUM(CASE
                        WHEN jenis_pembayaran = 'Sewa'
                        THEN 1 ELSE 0
                    END), 0) AS jumlah_pembayaran_sewa,

                    COALESCE(SUM(CASE
                        WHEN jenis_pembayaran = 'Denda'
                        THEN 1 ELSE 0
                    END), 0) AS jumlah_pembayaran_denda

                FROM pembayaran

                WHERE status_pembayaran = 'Terverifikasi'";

        $params = [];

        $this->tambahFilterTanggal(
            $sql,
            $params,
            'tanggal_verifikasi',
            $tanggalMulai,
            $tanggalSelesai
        );

        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $sewa = (float) (
            $row['total_pendapatan_sewa'] ?? 0
        );

        $denda = (float) (
            $row['total_pendapatan_denda'] ?? 0
        );

        return [
            'total_pendapatan_sewa' => $sewa,

            'total_pendapatan_denda' => $denda,

            'total_pendapatan' => $sewa + $denda,

            'jumlah_pembayaran_sewa' =>
                (int) ($row['jumlah_pembayaran_sewa'] ?? 0),

            'jumlah_pembayaran_denda' =>
                (int) ($row['jumlah_pembayaran_denda'] ?? 0)
        ];
    }

    /**
     * Mengambil rincian transaksi penyewaan.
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
                        SELECT COALESCE(SUM(
                            dp.jumlah
                            * dp.harga_sewa_per_hari
                            * (
                                DATEDIFF(
                                    p.tanggal_selesai,
                                    p.tanggal_mulai
                                ) + 1
                            )
                        ), 0)

                        FROM detail_penyewaan dp

                        WHERE dp.id_penyewaan =
                            p.id_penyewaan

                    ) AS total_biaya_sewa,

                    (
                        SELECT COALESCE(
                            SUM(pb.jumlah_pembayaran),
                            0
                        )

                        FROM pembayaran pb

                        WHERE pb.id_penyewaan =
                            p.id_penyewaan

                        AND pb.jenis_pembayaran = 'Sewa'

                        AND pb.status_pembayaran =
                            'Terverifikasi'

                    ) AS sewa_terverifikasi,

                    (
                        SELECT COALESCE(
                            SUM(pb.jumlah_pembayaran),
                            0
                        )

                        FROM pembayaran pb

                        WHERE pb.id_penyewaan =
                            p.id_penyewaan

                        AND pb.jenis_pembayaran = 'Denda'

                        AND pb.status_pembayaran =
                            'Terverifikasi'

                    ) AS denda_terverifikasi

                FROM penyewaan p

                INNER JOIN pengguna u
                    ON p.id_pelanggan = u.id_pengguna

                WHERE 1 = 1";

        $params = [];

        $this->tambahFilterTanggal(
            $sql,
            $params,
            'p.tanggal_pengajuan',
            $tanggalMulai,
            $tanggalSelesai
        );

        if ($status !== null) {
            $sql .= " AND p.status_penyewaan = :status";

            $params['status'] = $status;
        }

        $sql .= " ORDER BY
                    p.tanggal_pengajuan DESC,
                    p.id_penyewaan DESC";

        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil ringkasan kondisi dan status inventaris.
     */
    public function getRingkasanInventaris(): array
    {
        $sql = "SELECT
                    COUNT(*) AS total_unit,

                    COALESCE(SUM(CASE
                        WHEN status_operasional = 'Siap'
                        THEN 1 ELSE 0
                    END), 0) AS unit_siap,

                    COALESCE(SUM(CASE
                        WHEN status_operasional = 'Perawatan'
                        THEN 1 ELSE 0
                    END), 0) AS unit_perawatan,

                    COALESCE(SUM(CASE
                        WHEN status_operasional = 'Hilang'
                        THEN 1 ELSE 0
                    END), 0) AS unit_hilang,

                    COALESCE(SUM(CASE
                        WHEN status_operasional = 'Tidak Aktif'
                        THEN 1 ELSE 0
                    END), 0) AS unit_tidak_aktif,

                    COALESCE(SUM(CASE
                        WHEN kondisi_unit = 'Baik'
                        THEN 1 ELSE 0
                    END), 0) AS kondisi_baik,

                    COALESCE(SUM(CASE
                        WHEN kondisi_unit = 'Rusak Ringan'
                        THEN 1 ELSE 0
                    END), 0) AS kondisi_rusak_ringan,

                    COALESCE(SUM(CASE
                        WHEN kondisi_unit = 'Rusak Berat'
                        THEN 1 ELSE 0
                    END), 0) AS kondisi_rusak_berat

                FROM unit_inventaris";

        $stmt = $this->connection->query($sql);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_unit' =>
                (int) ($row['total_unit'] ?? 0),

            'unit_siap' =>
                (int) ($row['unit_siap'] ?? 0),

            'unit_perawatan' =>
                (int) ($row['unit_perawatan'] ?? 0),

            'unit_hilang' =>
                (int) ($row['unit_hilang'] ?? 0),

            'unit_tidak_aktif' =>
                (int) ($row['unit_tidak_aktif'] ?? 0),

            'kondisi_baik' =>
                (int) ($row['kondisi_baik'] ?? 0),

            'kondisi_rusak_ringan' =>
                (int) ($row['kondisi_rusak_ringan'] ?? 0),

            'kondisi_rusak_berat' =>
                (int) ($row['kondisi_rusak_berat'] ?? 0)
        ];
    }

    /**
     * Mengambil kategori untuk filter inventaris.
     */
    public function getDaftarKategori(): array
    {
        $sql = "SELECT
                    id_kategori,
                    nama_kategori

                FROM kategori

                ORDER BY nama_kategori ASC";

        $stmt = $this->connection->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil laporan inventaris per peralatan
     * beserta kategori, jumlah, kondisi, dan status.
     */
    public function getDaftarInventaris(
        ?int $idKategori = null
    ): array {
        $sql = "SELECT
                    pr.id_peralatan,
                    pr.nama_peralatan,

                    k.id_kategori,
                    k.nama_kategori,

                    COUNT(ui.id_unit) AS total_unit,

                    COALESCE(SUM(CASE
                        WHEN ui.kondisi_unit = 'Baik'
                        THEN 1 ELSE 0
                    END), 0) AS kondisi_baik,

                    COALESCE(SUM(CASE
                        WHEN ui.kondisi_unit = 'Rusak Ringan'
                        THEN 1 ELSE 0
                    END), 0) AS kondisi_rusak_ringan,

                    COALESCE(SUM(CASE
                        WHEN ui.kondisi_unit = 'Rusak Berat'
                        THEN 1 ELSE 0
                    END), 0) AS kondisi_rusak_berat,

                    COALESCE(SUM(CASE
                        WHEN ui.status_operasional = 'Siap'
                        THEN 1 ELSE 0
                    END), 0) AS unit_siap,

                    COALESCE(SUM(CASE
                        WHEN ui.status_operasional = 'Perawatan'
                        THEN 1 ELSE 0
                    END), 0) AS unit_perawatan,

                    COALESCE(SUM(CASE
                        WHEN ui.status_operasional = 'Hilang'
                        THEN 1 ELSE 0
                    END), 0) AS unit_hilang,

                    COALESCE(SUM(CASE
                        WHEN ui.status_operasional = 'Tidak Aktif'
                        THEN 1 ELSE 0
                    END), 0) AS unit_tidak_aktif

                FROM peralatan pr

                INNER JOIN kategori k
                    ON pr.id_kategori = k.id_kategori

                LEFT JOIN unit_inventaris ui
                    ON pr.id_peralatan = ui.id_peralatan

                WHERE 1 = 1";

        $params = [];

        if ($idKategori !== null) {
            $sql .= " AND k.id_kategori = :id_kategori";

            $params['id_kategori'] = $idKategori;
        }

        $sql .= " GROUP BY
                    pr.id_peralatan,
                    pr.nama_peralatan,
                    k.id_kategori,
                    k.nama_kategori

                ORDER BY
                    k.nama_kategori ASC,
                    pr.nama_peralatan ASC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil rincian pembayaran sewa dan denda
     * untuk seluruh status pembayaran.
     */
    public function getDaftarPembayaran(
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null,
        ?string $jenisPembayaran = null,
        ?string $statusPembayaran = null
    ): array {
        $sql = "SELECT
                    pb.id_pembayaran,
                    pb.id_penyewaan,

                    p.kode_penyewaan,

                    u.nama_lengkap AS nama_pelanggan,

                    pb.jenis_pembayaran,
                    pb.jumlah_pembayaran,
                    pb.status_pembayaran,
                    pb.tanggal_transfer,
                    pb.tanggal_pengunggahan,
                    pb.tanggal_verifikasi

                FROM pembayaran pb

                INNER JOIN penyewaan p
                    ON pb.id_penyewaan = p.id_penyewaan

                INNER JOIN pengguna u
                    ON p.id_pelanggan = u.id_pengguna

                WHERE 1 = 1";

        $params = [];

        $this->tambahFilterTanggal(
            $sql,
            $params,
            'pb.tanggal_transfer',
            $tanggalMulai,
            $tanggalSelesai
        );

        if ($jenisPembayaran !== null) {
            $sql .= " AND pb.jenis_pembayaran =
                        :jenis_pembayaran";

            $params['jenis_pembayaran'] =
                $jenisPembayaran;
        }

        if ($statusPembayaran !== null) {
            $sql .= " AND pb.status_pembayaran =
                        :status_pembayaran";

            $params['status_pembayaran'] =
                $statusPembayaran;
        }

        $sql .= " ORDER BY
                    pb.tanggal_transfer DESC,
                    pb.id_pembayaran DESC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}