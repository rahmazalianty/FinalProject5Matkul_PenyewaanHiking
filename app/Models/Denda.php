<?php

declare(strict_types=1);

class Denda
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
     * Mengambil informasi dasar pengajuan denda
     * berdasarkan detail pengembalian per unit.
     */
    public function getDasarDenda(
        int $idDetailPengembalian
    ): ?array {
        $sql = "SELECT
                    dpg.id_detail_pengembalian,
                    dpg.id_pengembalian,
                    dpg.id_alokasi,
                    dpg.status_pengembalian,
                    dpg.catatan AS catatan_pengembalian,

                    pg.kode_pengembalian,
                    pg.tanggal_pengembalian,

                    p.id_penyewaan,
                    p.kode_penyewaan,
                    p.id_pelanggan,
                    p.tanggal_mulai,
                    p.tanggal_selesai,
                    p.status_penyewaan,

                    pelanggan.nama_lengkap
                        AS nama_pelanggan,

                    ui.id_unit,
                    ui.kode_unit,

                    pr.id_peralatan,
                    pr.nama_peralatan,

                    dp.harga_sewa_per_hari,
                    dp.denda_per_hari,

                    GREATEST(
                        DATEDIFF(
                            DATE(pg.tanggal_pengembalian),
                            p.tanggal_selesai
                        ),
                        0
                    ) AS jumlah_hari_terlambat,

                    lk.id_laporan
                        AS id_laporan_kerusakan,

                    lk.status_laporan
                        AS status_laporan_kerusakan,

                    lh.id_laporan
                        AS id_laporan_kehilangan,

                    lh.status_laporan
                        AS status_laporan_kehilangan

                FROM detail_pengembalian dpg

                INNER JOIN pengembalian pg
                    ON dpg.id_pengembalian =
                        pg.id_pengembalian

                INNER JOIN penyewaan p
                    ON pg.id_penyewaan =
                        p.id_penyewaan

                INNER JOIN pengguna pelanggan
                    ON p.id_pelanggan =
                        pelanggan.id_pengguna

                INNER JOIN alokasi_unit au
                    ON dpg.id_alokasi =
                        au.id_alokasi

                INNER JOIN unit_inventaris ui
                    ON au.id_unit =
                        ui.id_unit

                INNER JOIN detail_penyewaan dp
                    ON au.id_detail_penyewaan =
                        dp.id_detail_penyewaan

                INNER JOIN peralatan pr
                    ON dp.id_peralatan =
                        pr.id_peralatan

                LEFT JOIN laporan_kerusakan_kehilangan lk
                    ON dpg.id_detail_pengembalian =
                        lk.id_detail_pengembalian
                    AND lk.jenis_laporan = 'Kerusakan'

                LEFT JOIN laporan_kerusakan_kehilangan lh
                    ON dpg.id_detail_pengembalian =
                        lh.id_detail_pengembalian
                    AND lh.jenis_laporan = 'Kehilangan'

                WHERE dpg.id_detail_pengembalian =
                    :id_detail_pengembalian";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_detail_pengembalian',
            $idDetailPengembalian,
            PDO::PARAM_INT
        );

        $stmt->execute();

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        return $data !== false
            ? $data
            : null;
    }
    /**
     * Mengambil daftar kandidat pengajuan denda
     * berdasarkan hasil pengembalian per unit.
     */
    public function getKandidatDenda(): array
    {
        $sql = "SELECT
                    dpg.id_detail_pengembalian,
                    dpg.status_pengembalian,

                    p.id_penyewaan,
                    p.kode_penyewaan,
                    p.tanggal_mulai,
                    p.tanggal_selesai,

                    pg.tanggal_pengembalian,

                    pelanggan.nama_lengkap
                        AS nama_pelanggan,

                    ui.kode_unit,
                    pr.nama_peralatan,

                    dp.denda_per_hari,

                    GREATEST(
                        DATEDIFF(
                            DATE(pg.tanggal_pengembalian),
                            p.tanggal_selesai
                        ),
                        0
                    ) AS jumlah_hari_terlambat,

                    CASE
                        WHEN DATE(pg.tanggal_pengembalian)
                            > p.tanggal_selesai
                            AND dp.denda_per_hari > 0
                            AND dk.id_denda IS NULL
                        THEN 1
                        ELSE 0
                    END AS boleh_denda_keterlambatan,

                    CASE
                        WHEN lk.id_laporan IS NOT NULL
                            AND lk.status_laporan IN (
                                'Menunggu Verifikasi',
                                'Terverifikasi'
                            )
                            AND dr.id_denda IS NULL
                        THEN 1
                        ELSE 0
                    END AS boleh_denda_kerusakan,

                    CASE
                        WHEN dpg.status_pengembalian = 'Hilang'
                            AND lh.id_laporan IS NOT NULL
                            AND lh.status_laporan IN (
                                'Menunggu Verifikasi',
                                'Terverifikasi'
                            )
                            AND dh.id_denda IS NULL
                        THEN 1
                        ELSE 0
                    END AS boleh_denda_kehilangan

                FROM detail_pengembalian dpg

                INNER JOIN pengembalian pg
                    ON dpg.id_pengembalian =
                        pg.id_pengembalian

                INNER JOIN penyewaan p
                    ON pg.id_penyewaan =
                        p.id_penyewaan

                INNER JOIN pengguna pelanggan
                    ON p.id_pelanggan =
                        pelanggan.id_pengguna

                INNER JOIN alokasi_unit au
                    ON dpg.id_alokasi =
                        au.id_alokasi

                INNER JOIN unit_inventaris ui
                    ON au.id_unit =
                        ui.id_unit

                INNER JOIN detail_penyewaan dp
                    ON au.id_detail_penyewaan =
                        dp.id_detail_penyewaan

                INNER JOIN peralatan pr
                    ON dp.id_peralatan =
                        pr.id_peralatan

                LEFT JOIN laporan_kerusakan_kehilangan lk
                    ON dpg.id_detail_pengembalian =
                        lk.id_detail_pengembalian
                    AND lk.jenis_laporan = 'Kerusakan'

                LEFT JOIN laporan_kerusakan_kehilangan lh
                    ON dpg.id_detail_pengembalian =
                        lh.id_detail_pengembalian
                    AND lh.jenis_laporan = 'Kehilangan'

                LEFT JOIN denda dk
                    ON dpg.id_detail_pengembalian =
                        dk.id_detail_pengembalian
                    AND dk.jenis_denda = 'Keterlambatan'

                LEFT JOIN denda dr
                    ON dpg.id_detail_pengembalian =
                        dr.id_detail_pengembalian
                    AND dr.jenis_denda = 'Kerusakan'

                LEFT JOIN denda dh
                    ON dpg.id_detail_pengembalian =
                        dh.id_detail_pengembalian
                    AND dh.jenis_denda = 'Kehilangan'

                WHERE p.status_penyewaan IN (
                    'Aktif',
                    'Dikembalikan'
                )

                HAVING
                    boleh_denda_keterlambatan = 1
                    OR boleh_denda_kerusakan = 1
                    OR boleh_denda_kehilangan = 1

                ORDER BY
                    pg.tanggal_pengembalian DESC,
                    dpg.id_detail_pengembalian DESC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    /**
     * Mengambil daftar denda berdasarkan pencarian,
     * status, jenis denda, dan petugas pengusul.
     */
    public function getDaftarDenda(
        string $keyword = '',
        ?string $status = null,
        ?string $jenisDenda = null,
        ?int $idPengusul = null
    ): array {
        $sql = "SELECT
                    d.id_denda,
                    d.id_detail_pengembalian,
                    d.id_pengusul,
                    d.jenis_denda,
                    d.jumlah_hari_terlambat,
                    d.tarif_denda_per_hari,
                    d.nominal_usulan,
                    d.nominal_disetujui,
                    d.status_denda,
                    d.tanggal_pengajuan,
                    d.tanggal_persetujuan,

                    p.id_penyewaan,
                    p.kode_penyewaan,

                    pelanggan.nama_lengkap
                        AS nama_pelanggan,

                    pengusul.nama_lengkap
                        AS nama_pengusul,

                    ui.kode_unit,
                    pr.nama_peralatan

                FROM denda d

                INNER JOIN detail_pengembalian dpg
                    ON d.id_detail_pengembalian =
                        dpg.id_detail_pengembalian

                INNER JOIN pengembalian pg
                    ON dpg.id_pengembalian =
                        pg.id_pengembalian

                INNER JOIN penyewaan p
                    ON pg.id_penyewaan =
                        p.id_penyewaan

                INNER JOIN pengguna pelanggan
                    ON p.id_pelanggan =
                        pelanggan.id_pengguna

                INNER JOIN pengguna pengusul
                    ON d.id_pengusul =
                        pengusul.id_pengguna

                INNER JOIN alokasi_unit au
                    ON dpg.id_alokasi =
                        au.id_alokasi

                INNER JOIN unit_inventaris ui
                    ON au.id_unit =
                        ui.id_unit

                INNER JOIN detail_penyewaan dp
                    ON au.id_detail_penyewaan =
                        dp.id_detail_penyewaan

                INNER JOIN peralatan pr
                    ON dp.id_peralatan =
                        pr.id_peralatan

                WHERE 1 = 1";

        $params = [];

        // Pencarian berdasarkan informasi transaksi.
        if ($keyword !== '') {
            $sql .= " AND (
                p.kode_penyewaan LIKE :kode_penyewaan
                OR pelanggan.nama_lengkap LIKE :pelanggan
                OR ui.kode_unit LIKE :kode_unit
                OR pr.nama_peralatan LIKE :peralatan
            )";

            $params['kode_penyewaan'] =
                '%' . $keyword . '%';

            $params['pelanggan'] =
                '%' . $keyword . '%';

            $params['kode_unit'] =
                '%' . $keyword . '%';

            $params['peralatan'] =
                '%' . $keyword . '%';
        }

        // Filter status denda.
        if ($status !== null) {
            $sql .= " AND d.status_denda = :status";

            $params['status'] = $status;
        }

        // Filter jenis denda.
        if ($jenisDenda !== null) {
            $sql .= " AND d.jenis_denda = :jenis_denda";

            $params['jenis_denda'] = $jenisDenda;
        }

        // Membatasi daftar berdasarkan petugas pengusul.
        if ($idPengusul !== null) {
            $sql .= " AND d.id_pengusul = :id_pengusul";

            $params['id_pengusul'] = $idPengusul;
        }

        $sql .= " ORDER BY
                    d.tanggal_pengajuan DESC,
                    d.id_denda DESC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    /**
     * Mengambil detail lengkap denda berdasarkan ID.
     */
    public function getDetailById(
        int $idDenda,
        ?int $idPengusul = null
    ): ?array {
        $sql = "SELECT
                    d.*,

                    pengusul.nama_lengkap
                        AS nama_pengusul,

                    admin.nama_lengkap
                        AS nama_admin_persetujuan

                FROM denda d

                INNER JOIN pengguna pengusul
                    ON d.id_pengusul =
                        pengusul.id_pengguna

                LEFT JOIN pengguna admin
                    ON d.id_admin_persetujuan =
                        admin.id_pengguna

                WHERE d.id_denda = :id_denda";

        $params = [
            'id_denda' => $idDenda
        ];

        // Membatasi akses berdasarkan petugas pengusul.
        if ($idPengusul !== null) {
            $sql .= " AND d.id_pengusul = :id_pengusul";

            $params['id_pengusul'] = $idPengusul;
        }

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        return $data !== false
            ? $data
            : null;
    }
    /**
     * Memeriksa apakah denda dengan jenis yang sama
     * sudah tercatat pada detail pengembalian.
     */
    public function dendaExists(
        int $idDetailPengembalian,
        string $jenisDenda
    ): bool {
        $sql = "SELECT COUNT(*)
                FROM denda
                WHERE id_detail_pengembalian =
                    :id_detail_pengembalian
                AND jenis_denda = :jenis_denda";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_detail_pengembalian' =>
                $idDetailPengembalian,

            'jenis_denda' => $jenisDenda
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }
    /**
     * Menyimpan usulan denda yang diajukan
     * oleh Petugas Gudang.
     */
    public function createDenda(
        int $idDetailPengembalian,
        int $idPengusul,
        string $jenisDenda,
        ?int $jumlahHariTerlambat,
        ?string $tarifDendaPerHari,
        string $nominalUsulan,
        ?string $deskripsi = null
    ): int {
        $sql = "INSERT INTO denda (
                    id_detail_pengembalian,
                    id_pengusul,
                    jenis_denda,
                    jumlah_hari_terlambat,
                    tarif_denda_per_hari,
                    nominal_usulan,
                    status_denda,
                    deskripsi,
                    tanggal_pengajuan
                ) VALUES (
                    :id_detail_pengembalian,
                    :id_pengusul,
                    :jenis_denda,
                    :jumlah_hari_terlambat,
                    :tarif_denda_per_hari,
                    :nominal_usulan,
                    'Diusulkan',
                    :deskripsi,
                    CURRENT_TIMESTAMP
                )";

        $stmt = $this->connection->prepare($sql);

        $berhasil = $stmt->execute([
            'id_detail_pengembalian' =>
                $idDetailPengembalian,

            'id_pengusul' => $idPengusul,

            'jenis_denda' => $jenisDenda,

            'jumlah_hari_terlambat' =>
                $jumlahHariTerlambat,

            'tarif_denda_per_hari' =>
                $tarifDendaPerHari,

            'nominal_usulan' => $nominalUsulan,

            'deskripsi' => $deskripsi
        ]);

        if (!$berhasil) {
            throw new RuntimeException(
                'Usulan denda gagal disimpan.'
            );
        }

        return (int) $this->connection->lastInsertId();
    }
    /**
     * Mengunci transaksi penyewaan selama
     * proses pengajuan atau persetujuan denda.
     */
    public function lockPenyewaan(
        int $idPenyewaan
    ): ?array {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penguncian memerlukan transaksi database.'
            );
        }

        $sql = "SELECT *
                FROM penyewaan
                WHERE id_penyewaan = :id_penyewaan
                FOR UPDATE";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_penyewaan' => $idPenyewaan
        ]);

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        return $data !== false
            ? $data
            : null;
    }
    /**
     * Mengunci detail pengembalian yang menjadi
     * dasar pengajuan denda.
     */
    public function lockDetailPengembalian(
        int $idDetailPengembalian
    ): ?array {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penguncian memerlukan transaksi database.'
            );
        }

        $sql = "SELECT *
                FROM detail_pengembalian
                WHERE id_detail_pengembalian =
                    :id_detail_pengembalian
                FOR UPDATE";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_detail_pengembalian' =>
                $idDetailPengembalian
        ]);

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        return $data !== false
            ? $data
            : null;
    }
    /**
     * Mengunci data denda sebelum Admin
     * memberikan keputusan.
     */
    public function lockDenda(
        int $idDenda
    ): ?array {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penguncian memerlukan transaksi database.'
            );
        }

        $sql = "SELECT *
                FROM denda
                WHERE id_denda = :id_denda
                FOR UPDATE";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_denda' => $idDenda
        ]);

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        return $data !== false
            ? $data
            : null;
    }
        /**
     * Menyimpan keputusan Admin terhadap
     * usulan denda dari Petugas Gudang.
     */
    public function persetujuanDenda(
        int $idDenda,
        int $idAdmin,
        string $statusDenda,
        string $nominalDisetujui,
        ?string $catatanPersetujuan = null
    ): bool {
        $sql = "UPDATE denda
                SET
                    id_admin_persetujuan =
                        :id_admin,

                    nominal_disetujui =
                        :nominal_disetujui,

                    status_denda =
                        :status_denda,

                    catatan_persetujuan =
                        :catatan_persetujuan,

                    tanggal_persetujuan =
                        CURRENT_TIMESTAMP

                WHERE id_denda = :id_denda
                    AND status_denda = 'Diusulkan'";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_admin' => $idAdmin,

            'nominal_disetujui' =>
                $nominalDisetujui,

            'status_denda' => $statusDenda,

            'catatan_persetujuan' =>
                $catatanPersetujuan,

            'id_denda' => $idDenda
        ]);

        return $stmt->rowCount() === 1;
    }
    /**
     * Mengambil statistik pengajuan
     * dan persetujuan denda.
     */
    public function getStatistik(
        ?int $idPengusul = null
    ): array {
        $sql = "SELECT
                    COUNT(*) AS total_denda,

                    COALESCE(SUM(
                        CASE
                            WHEN status_denda = 'Diusulkan'
                            THEN 1 ELSE 0
                        END
                    ), 0) AS total_diusulkan,

                    COALESCE(SUM(
                        CASE
                            WHEN status_denda = 'Disetujui'
                            THEN 1 ELSE 0
                        END
                    ), 0) AS total_disetujui,

                    COALESCE(SUM(
                        CASE
                            WHEN status_denda = 'Dibebaskan'
                            THEN 1 ELSE 0
                        END
                    ), 0) AS total_dibebaskan

                FROM denda";

        $params = [];

        // Membatasi statistik berdasarkan petugas.
        if ($idPengusul !== null) {
            $sql .= " WHERE id_pengusul = :id_pengusul";

            $params['id_pengusul'] = $idPengusul;
        }

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        $statistik = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_denda' =>
                (int) ($statistik['total_denda'] ?? 0),

            'total_diusulkan' =>
                (int) ($statistik['total_diusulkan'] ?? 0),

            'total_disetujui' =>
                (int) ($statistik['total_disetujui'] ?? 0),

            'total_dibebaskan' =>
                (int) ($statistik['total_dibebaskan'] ?? 0)
        ];
    }
    /**
     * Menghitung total nominal denda yang telah
     * disetujui Admin berdasarkan ID penyewaan.
     */
    public function getTotalTagihanDenda(
        int $idPenyewaan
    ): string {
        $sql = "SELECT
                    COALESCE(
                        SUM(d.nominal_disetujui),
                        0.00
                    ) AS total_tagihan_denda

                FROM denda d

                INNER JOIN detail_pengembalian dpg
                    ON d.id_detail_pengembalian =
                        dpg.id_detail_pengembalian

                INNER JOIN pengembalian pg
                    ON dpg.id_pengembalian =
                        pg.id_pengembalian

                WHERE pg.id_penyewaan = :id_penyewaan
                    AND d.status_denda = 'Disetujui'";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_penyewaan',
            $idPenyewaan,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return (string) $stmt->fetchColumn();
    }
    /**
     * Mengambil daftar transaksi pelanggan
     * yang telah memiliki keputusan denda.
     */
    public function getDaftarDendaPelanggan(
        int $idPelanggan
    ): array {
        $sql = "SELECT
                    p.id_penyewaan,
                    p.kode_penyewaan,
                    p.tanggal_mulai,
                    p.tanggal_selesai,
                    p.status_penyewaan,

                    COUNT(d.id_denda) AS jumlah_denda,

                    SUM(
                        CASE
                            WHEN d.status_denda = 'Disetujui'
                            THEN d.nominal_disetujui
                            ELSE 0.00
                        END
                    ) AS total_tagihan_denda,

                    MAX(
                        d.tanggal_persetujuan
                    ) AS tanggal_keputusan_terakhir

                FROM denda d

                INNER JOIN detail_pengembalian dpg
                    ON d.id_detail_pengembalian =
                        dpg.id_detail_pengembalian

                INNER JOIN pengembalian pg
                    ON dpg.id_pengembalian =
                        pg.id_pengembalian

                INNER JOIN penyewaan p
                    ON pg.id_penyewaan =
                        p.id_penyewaan

                WHERE p.id_pelanggan = :id_pelanggan

                    AND d.status_denda IN (
                        'Disetujui',
                        'Dibebaskan'
                    )

                GROUP BY
                    p.id_penyewaan,
                    p.kode_penyewaan,
                    p.tanggal_mulai,
                    p.tanggal_selesai,
                    p.status_penyewaan

                ORDER BY
                    tanggal_keputusan_terakhir DESC,
                    p.id_penyewaan DESC";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_pelanggan',
            $idPelanggan,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    /**
     * Mengambil rincian denda berdasarkan
     * transaksi dan kepemilikan pelanggan.
     */
    public function getDendaByPenyewaan(
        int $idPenyewaan,
        int $idPelanggan
    ): array {
        $sql = "SELECT
                    d.id_denda,
                    d.jenis_denda,
                    d.jumlah_hari_terlambat,
                    d.tarif_denda_per_hari,
                    d.nominal_usulan,
                    d.nominal_disetujui,
                    d.status_denda,
                    d.deskripsi,
                    d.catatan_persetujuan,
                    d.tanggal_persetujuan,

                    pg.tanggal_pengembalian,

                    ui.kode_unit,
                    pr.nama_peralatan

                FROM denda d

                INNER JOIN detail_pengembalian dpg
                    ON d.id_detail_pengembalian =
                        dpg.id_detail_pengembalian

                INNER JOIN pengembalian pg
                    ON dpg.id_pengembalian =
                        pg.id_pengembalian

                INNER JOIN penyewaan p
                    ON pg.id_penyewaan =
                        p.id_penyewaan

                INNER JOIN alokasi_unit au
                    ON dpg.id_alokasi =
                        au.id_alokasi

                INNER JOIN unit_inventaris ui
                    ON au.id_unit =
                        ui.id_unit

                INNER JOIN detail_penyewaan dp
                    ON au.id_detail_penyewaan =
                        dp.id_detail_penyewaan

                INNER JOIN peralatan pr
                    ON dp.id_peralatan =
                        pr.id_peralatan

                WHERE p.id_penyewaan = :id_penyewaan

                    AND p.id_pelanggan = :id_pelanggan

                    AND d.status_denda IN (
                        'Disetujui',
                        'Dibebaskan'
                    )

                ORDER BY
                    d.tanggal_persetujuan DESC,
                    d.id_denda DESC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_penyewaan' => $idPenyewaan,

            'id_pelanggan' => $idPelanggan
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    /**
     * Memeriksa apakah masih terdapat denda
     * berstatus Diusulkan pada transaksi penyewaan.
     */
    public function hasDendaDiusulkanByPenyewaan(
        int $idPenyewaan
    ): bool {
        $sql = "SELECT 1
                FROM denda d
                INNER JOIN detail_pengembalian dpg
                    ON d.id_detail_pengembalian =
                        dpg.id_detail_pengembalian
                INNER JOIN pengembalian pg
                    ON dpg.id_pengembalian =
                        pg.id_pengembalian
                WHERE pg.id_penyewaan = :id_penyewaan
                    AND d.status_denda = 'Diusulkan'
                LIMIT 1";

        $stmt = $this->connection->prepare($sql);
        $stmt->bindValue(
            ':id_penyewaan',
            $idPenyewaan,
            PDO::PARAM_INT
        );
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }
}