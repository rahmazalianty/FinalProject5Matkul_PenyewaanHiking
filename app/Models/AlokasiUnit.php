<?php

declare(strict_types=1);

class AlokasiUnit
{
    private PDO $connection;

    /**
     * Inisialisasi koneksi database.
     */
    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Mengambil daftar penyewaan yang telah
     * dikonfirmasi dan pembayaran terverifikasi.
     */
    public function getDaftarPenyewaan(
        string $keyword = ''
    ): array {
        $sql = "SELECT
                    p.id_penyewaan,
                    p.kode_penyewaan,
                    p.id_pelanggan,
                    p.tanggal_mulai,
                    p.tanggal_selesai,
                    p.status_penyewaan,
                    u.nama_lengkap AS nama_pelanggan,

                    (
                        SELECT COALESCE(SUM(dp.jumlah), 0)
                        FROM detail_penyewaan dp
                        WHERE dp.id_penyewaan =
                            p.id_penyewaan
                    ) AS total_unit,

                    (
                        SELECT COUNT(*)
                        FROM alokasi_unit au
                        INNER JOIN detail_penyewaan dp
                            ON au.id_detail_penyewaan =
                                dp.id_detail_penyewaan
                        WHERE dp.id_penyewaan =
                            p.id_penyewaan
                            AND au.status_alokasi IN (
                                'Dipesan',
                                'Diserahkan'
                            )
                    ) AS total_dialokasikan

                FROM penyewaan p

                INNER JOIN pengguna u
                    ON p.id_pelanggan = u.id_pengguna

                WHERE p.status_penyewaan = 'Dikonfirmasi'

                    AND p.tanggal_selesai >= :tanggal_hari_ini

                    AND EXISTS (
                        SELECT 1
                        FROM pembayaran pb
                        WHERE pb.id_penyewaan =
                            p.id_penyewaan
                            AND pb.jenis_pembayaran = 'Sewa'
                            AND pb.status_pembayaran =
                                'Terverifikasi'
                    )";

        $params = [
            'tanggal_hari_ini' => date('Y-m-d')
        ];

        // Pencarian kode penyewaan atau nama pelanggan.
        if ($keyword !== '') {
            $sql .= " AND (
                        p.kode_penyewaan LIKE :keyword_kode
                        OR u.nama_lengkap LIKE :keyword_nama
                    )";

            $params['keyword_kode'] =
                '%' . $keyword . '%';

            $params['keyword_nama'] =
                '%' . $keyword . '%';
        }

        // Mendahulukan penyewaan
        // dengan tanggal mulai terdekat.
        $sql .= " ORDER BY
                    p.tanggal_mulai ASC,
                    p.id_penyewaan ASC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
        /**
     * Mengambil rincian peralatan yang disewa
     * beserta jumlah unit yang sudah dialokasikan.
     */
    public function getDetailPenyewaan(
        int $idPenyewaan
    ): array {
        $sql = "SELECT
                    dp.id_detail_penyewaan,
                    dp.id_penyewaan,
                    dp.id_peralatan,
                    dp.jumlah,
                    dp.harga_sewa_per_hari,
                    dp.denda_per_hari,

                    p.nama_peralatan,
                    p.merek,
                    p.lokasi_foto,
                    k.nama_kategori,

                    (
                        SELECT COUNT(*)
                        FROM alokasi_unit au
                        WHERE au.id_detail_penyewaan =
                            dp.id_detail_penyewaan
                            AND au.status_alokasi IN (
                                'Dipesan',
                                'Diserahkan'
                            )
                    ) AS jumlah_dialokasikan

                FROM detail_penyewaan dp

                INNER JOIN peralatan p
                    ON dp.id_peralatan = p.id_peralatan

                INNER JOIN kategori k
                    ON p.id_kategori = k.id_kategori

                WHERE dp.id_penyewaan = :id_penyewaan

                ORDER BY
                    dp.id_peralatan ASC,
                    dp.id_detail_penyewaan ASC";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_penyewaan',
            $idPenyewaan,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
        /**
     * Mengambil daftar unit fisik yang telah
     * dialokasikan pada suatu penyewaan.
     */
    public function getAlokasiByPenyewaan(
        int $idPenyewaan
    ): array {
        $sql = "SELECT
                    au.id_alokasi,
                    au.id_detail_penyewaan,
                    au.id_unit,
                    au.id_petugas_alokasi,
                    au.status_alokasi,
                    au.tanggal_alokasi,
                    au.tanggal_penyerahan,
                    au.id_petugas_penyerahan,

                    dp.id_penyewaan,
                    dp.id_peralatan,

                    ui.kode_unit,
                    ui.kondisi_unit,
                    ui.status_operasional,

                    p.nama_peralatan,

                    petugas.nama_lengkap
                        AS nama_petugas_alokasi,

                    penyerah.nama_lengkap
                        AS nama_petugas_penyerahan

                FROM alokasi_unit au

                INNER JOIN detail_penyewaan dp
                    ON au.id_detail_penyewaan =
                        dp.id_detail_penyewaan

                INNER JOIN unit_inventaris ui
                    ON au.id_unit = ui.id_unit

                INNER JOIN peralatan p
                    ON dp.id_peralatan = p.id_peralatan

                INNER JOIN pengguna petugas
                    ON au.id_petugas_alokasi =
                        petugas.id_pengguna

                LEFT JOIN pengguna penyerah
                    ON au.id_petugas_penyerahan =
                        penyerah.id_pengguna

                WHERE dp.id_penyewaan = :id_penyewaan

                ORDER BY
                    p.nama_peralatan ASC,
                    ui.kode_unit ASC,
                    au.id_alokasi ASC";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_penyewaan',
            $idPenyewaan,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
        /**
     * Mengambil kandidat unit inventaris yang layak
     * dan tidak memiliki jadwal alokasi bertabrakan.
     */
    public function getUnitTersedia(
        int $idPeralatan,
        int $idDetailPenyewaan,
        string $tanggalMulai,
        string $tanggalSelesai
    ): array {
        $sql = "SELECT
                    ui.id_unit,
                    ui.id_peralatan,
                    ui.kode_unit,
                    ui.kondisi_unit,
                    ui.status_operasional

                FROM unit_inventaris ui

                INNER JOIN peralatan p
                    ON ui.id_peralatan = p.id_peralatan

                INNER JOIN kategori k
                    ON p.id_kategori = k.id_kategori

                WHERE ui.id_peralatan = :id_peralatan

                    AND p.status_aktif = 1
                    AND k.status_aktif = 1

                    AND ui.status_operasional = 'Siap'

                    AND ui.kondisi_unit IN (
                        'Baik',
                        'Rusak Ringan'
                    )

                    AND NOT EXISTS (
                        SELECT 1
                        FROM alokasi_unit au
                        WHERE au.id_unit = ui.id_unit
                            AND au.id_detail_penyewaan =
                                :id_detail_penyewaan
                    )

                    AND NOT EXISTS (
                        SELECT 1

                        FROM alokasi_unit au

                        INNER JOIN detail_penyewaan dp
                            ON au.id_detail_penyewaan =
                                dp.id_detail_penyewaan

                        INNER JOIN penyewaan sewa
                            ON dp.id_penyewaan =
                                sewa.id_penyewaan

                        WHERE au.id_unit = ui.id_unit

                            AND au.status_alokasi IN (
                                'Dipesan',
                                'Diserahkan'
                            )

                            AND sewa.status_penyewaan IN (
                                'Dikonfirmasi',
                                'Aktif'
                            )

                            AND sewa.tanggal_mulai
                                <= :tanggal_selesai

                            AND sewa.tanggal_selesai
                                >= :tanggal_mulai
                    )

                    AND NOT EXISTS (
                        SELECT 1

                        FROM alokasi_unit au

                        INNER JOIN detail_penyewaan dp
                            ON au.id_detail_penyewaan =
                                dp.id_detail_penyewaan

                        INNER JOIN penyewaan sewa
                            ON dp.id_penyewaan =
                                sewa.id_penyewaan

                        WHERE au.id_unit = ui.id_unit

                            AND au.status_alokasi =
                                'Diserahkan'

                            AND sewa.tanggal_selesai
                                < :tanggal_hari_ini

                            AND NOT EXISTS (
                                SELECT 1
                                FROM detail_pengembalian dpk
                                WHERE dpk.id_alokasi =
                                    au.id_alokasi
                            )
                    )

                ORDER BY
                    CASE
                        WHEN ui.kondisi_unit = 'Baik'
                        THEN 0
                        ELSE 1
                    END ASC,

                    ui.kode_unit ASC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_peralatan' => $idPeralatan,
            'id_detail_penyewaan' => $idDetailPenyewaan,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
            'tanggal_hari_ini' => date('Y-m-d')
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
        /**
     * Menyimpan alokasi unit inventaris
     * dengan status awal Dipesan.
     */
    public function createAlokasi(
        int $idDetailPenyewaan,
        int $idUnit,
        int $idPetugas
    ): bool {
        // Memastikan penyimpanan dilakukan
        // dalam transaksi database.
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penyimpanan alokasi memerlukan transaksi database.'
            );
        }

        $sql = "INSERT INTO alokasi_unit (
                    id_detail_penyewaan,
                    id_unit,
                    id_petugas_alokasi,
                    status_alokasi,
                    tanggal_alokasi
                )

                SELECT
                    dp.id_detail_penyewaan,
                    ui.id_unit,
                    :id_petugas,
                    'Dipesan',
                    CURRENT_TIMESTAMP

                FROM detail_penyewaan dp

                INNER JOIN unit_inventaris ui
                    ON dp.id_peralatan = ui.id_peralatan

                WHERE dp.id_detail_penyewaan =
                    :id_detail_penyewaan

                    AND ui.id_unit = :id_unit

                    AND ui.status_operasional = 'Siap'

                    AND ui.kondisi_unit IN (
                        'Baik',
                        'Rusak Ringan'
                    )";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_detail_penyewaan' => $idDetailPenyewaan,
            'id_unit' => $idUnit,
            'id_petugas' => $idPetugas
        ]);

        return $stmt->rowCount() === 1;
    }
}