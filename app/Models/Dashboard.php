<?php

declare(strict_types=1);

class Dashboard
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    // Menghitung jumlah data dari database
    private function countData(
        string $sql,
        array $params = []
    ): int {

        $statement = $this->connection->prepare($sql);

        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    // ==========================================
    // STATISTIK DASHBOARD ADMIN
    // ==========================================

    public function getAdminStats(): array
    {
        return [

            'total_pengguna' => $this->countData(
                "SELECT COUNT(*)
                 FROM pengguna
                 WHERE status_aktif = 1"
            ),

            'total_peralatan' => $this->countData(
                "SELECT COUNT(*)
                 FROM peralatan
                 WHERE status_aktif = 1"
            ),

            'total_unit' => $this->countData(
                "SELECT COUNT(*)
                 FROM unit_inventaris"
            ),

            'total_penyewaan' => $this->countData(
                "SELECT COUNT(*)
                 FROM penyewaan"
            )

        ];
    }

    // ==========================================
    // STATISTIK PETUGAS ADMINISTRASI
    // ==========================================

    public function getAdministrasiStats(): array
    {
        return [

            'total_penyewaan' => $this->countData(
                "SELECT COUNT(*)
                 FROM penyewaan"
            ),

            'menunggu_konfirmasi' => $this->countData(
                "SELECT COUNT(*)
                 FROM penyewaan
                 WHERE status_penyewaan = 'Menunggu'"
            ),

            'penyewaan_aktif' => $this->countData(
                "SELECT COUNT(*)
                 FROM penyewaan
                 WHERE status_penyewaan = 'Aktif'"
            ),

            'pembayaran_menunggu' => $this->countData(
                "SELECT COUNT(*)
                 FROM pembayaran
                 WHERE status_pembayaran =
                     'Menunggu Verifikasi'"
            )

        ];
    }

    // ==========================================
    // STATISTIK PETUGAS GUDANG
    // ==========================================

    public function getGudangStats(): array
    {
        return [

            'total_unit' => $this->countData(
                "SELECT COUNT(*)
                 FROM unit_inventaris"
            ),

            'unit_siap' => $this->countData(
                "SELECT COUNT(*)
                 FROM unit_inventaris
                 WHERE status_operasional = 'Siap'"
            ),

            'unit_perawatan' => $this->countData(
                "SELECT COUNT(*)
                 FROM unit_inventaris
                 WHERE status_operasional =
                     'Perawatan'"
            ),

            'unit_disewakan' => $this->countData(
                "SELECT COUNT(DISTINCT id_unit)
                 FROM alokasi_unit
                 WHERE status_alokasi = 'Diserahkan'"
            )

        ];
    }

    // ==========================================
    // STATISTIK DASHBOARD PELANGGAN
    // ==========================================

    public function getPelangganStats(
        int $idPelanggan
    ): array {

        $params = [
            'id_pelanggan' => $idPelanggan
        ];

        return [

            'total_penyewaan' => $this->countData(
                "SELECT COUNT(*)
                 FROM penyewaan
                 WHERE id_pelanggan = :id_pelanggan",
                $params
            ),

            'menunggu_konfirmasi' => $this->countData(
                "SELECT COUNT(*)
                 FROM penyewaan
                 WHERE id_pelanggan = :id_pelanggan
                 AND status_penyewaan = 'Menunggu'",
                $params
            ),

            'penyewaan_aktif' => $this->countData(
                "SELECT COUNT(*)
                 FROM penyewaan
                 WHERE id_pelanggan = :id_pelanggan
                 AND status_penyewaan = 'Aktif'",
                $params
            ),

            'penyewaan_selesai' => $this->countData(
                "SELECT COUNT(*)
                 FROM penyewaan
                 WHERE id_pelanggan = :id_pelanggan
                 AND status_penyewaan = 'Selesai'",
                $params
            )

        ];
    }

    // ==========================================
    // DATA PENYEWAAN TERBARU
    // ==========================================

    public function getPenyewaanTerbaru(): array
    {
        $sql = "SELECT
                    s.id_penyewaan,
                    s.kode_penyewaan,
                    p.nama_lengkap,
                    s.tanggal_pengajuan,
                    s.tanggal_mulai,
                    s.tanggal_selesai,
                    s.status_penyewaan
                FROM penyewaan s
                INNER JOIN pengguna p
                    ON s.id_pelanggan = p.id_pengguna
                ORDER BY
                    s.tanggal_pengajuan DESC,
                    s.id_penyewaan DESC
                LIMIT 5";

        $statement = $this->connection->prepare($sql);

        $statement->execute();

        return $statement->fetchAll();
    }

    // ==========================================
    // RIWAYAT PENYEWAAN TERBARU PELANGGAN
    // ==========================================

    public function getPenyewaanPelanggan(
        int $idPelanggan
    ): array {

        $sql = "SELECT
                    id_penyewaan,
                    kode_penyewaan,
                    tanggal_pengajuan,
                    tanggal_mulai,
                    tanggal_selesai,
                    status_penyewaan
                FROM penyewaan
                WHERE id_pelanggan = :id_pelanggan
                ORDER BY
                    tanggal_pengajuan DESC,
                    id_penyewaan DESC
                LIMIT 5";

        $statement = $this->connection->prepare($sql);

        $statement->bindValue(
            ':id_pelanggan',
            $idPelanggan,
            PDO::PARAM_INT
        );

        $statement->execute();

        return $statement->fetchAll();
    }
}
