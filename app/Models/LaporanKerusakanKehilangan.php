<?php

declare(strict_types=1);

class LaporanKerusakanKehilangan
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
     * Mengambil detail pengembalian sebagai
     * dasar laporan kerusakan atau kehilangan.
     */
    public function getDetailPengembalian(
        int $idDetailPengembalian
    ): ?array {
        $sql = "SELECT
                    dpg.id_detail_pengembalian,
                    dpg.id_pengembalian,
                    dpg.id_alokasi,
                    dpg.status_pengembalian,

                    dpg.catatan
                        AS catatan_pengembalian,

                    pg.id_penyewaan,
                    pg.kode_pengembalian,
                    pg.tanggal_pengembalian,
                    pg.id_petugas_penerima,

                    p.kode_penyewaan,
                    p.id_pelanggan,
                    p.tanggal_mulai,
                    p.tanggal_selesai,
                    p.status_penyewaan,

                    pelanggan.nama_lengkap
                        AS nama_pelanggan,

                    au.id_unit,
                    au.status_alokasi,
                    au.tanggal_penyerahan,

                    ui.kode_unit,

                    dp.id_peralatan,
                    dp.harga_sewa_per_hari,
                    dp.denda_per_hari,

                    pr.nama_peralatan,

                    sebelum.hasil_kondisi
                        AS kondisi_sebelum,

                    sebelum.catatan_pemeriksaan
                        AS catatan_sebelum,

                    setelah.hasil_kondisi
                        AS kondisi_setelah,

                    setelah.catatan_pemeriksaan
                        AS catatan_setelah,

                    setelah.lokasi_foto_bukti
                        AS foto_setelah,

                    setelah.id_pemeriksaan
                        AS id_pemeriksaan_setelah,

                    sebelum.catatan_pemeriksaan
                        AS catatan_sebelum,

                    setelah.catatan_pemeriksaan
                        AS catatan_setelah,

                    setelah.lokasi_foto_bukti
                        AS foto_pemeriksaan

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

                LEFT JOIN pemeriksaan sebelum
                    ON au.id_alokasi =
                        sebelum.id_alokasi
                    AND sebelum.jenis_pemeriksaan =
                        'Sebelum Penyerahan'

                LEFT JOIN pemeriksaan setelah
                    ON au.id_alokasi =
                        setelah.id_alokasi
                    AND setelah.jenis_pemeriksaan =
                        'Setelah Pengembalian'

                WHERE dpg.id_detail_pengembalian =
                    :id_detail_pengembalian";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_detail_pengembalian' =>
                $idDetailPengembalian
        ]);

        $detail = $stmt->fetch(PDO::FETCH_ASSOC);

        return $detail !== false
            ? $detail
            : null;
    }
        /**
     * Mengambil daftar unit yang dapat dibuatkan
     * laporan kerusakan atau kehilangan.
     */
    public function getKandidatLaporan(
        string $keyword = ''
    ): array {
        $sql = "SELECT
                    dpg.id_detail_pengembalian,
                    dpg.id_alokasi,
                    dpg.status_pengembalian,

                    pg.id_penyewaan,
                    pg.kode_pengembalian,
                    pg.tanggal_pengembalian,

                    p.kode_penyewaan,
                    p.status_penyewaan,

                    pelanggan.nama_lengkap
                        AS nama_pelanggan,

                    ui.kode_unit,
                    pr.nama_peralatan,

                    sebelum.hasil_kondisi
                        AS kondisi_sebelum,

                    setelah.hasil_kondisi
                        AS kondisi_setelah,

                    CASE
                        WHEN dpg.status_pengembalian =
                            'Hilang'
                        THEN 'Kehilangan'

                        ELSE 'Kerusakan'
                    END AS jenis_laporan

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

                LEFT JOIN pemeriksaan sebelum
                    ON au.id_alokasi =
                        sebelum.id_alokasi

                    AND sebelum.jenis_pemeriksaan =
                        'Sebelum Penyerahan'

                LEFT JOIN pemeriksaan setelah
                    ON au.id_alokasi =
                        setelah.id_alokasi

                    AND setelah.jenis_pemeriksaan =
                        'Setelah Pengembalian'

                WHERE p.status_penyewaan IN (
                    'Aktif',
                    'Dikembalikan'
                )

                AND (
                    dpg.status_pengembalian = 'Hilang'

                    OR (
                        dpg.status_pengembalian =
                            'Dikembalikan'

                        AND setelah.hasil_kondisi IN (
                            'Rusak Ringan',
                            'Rusak Berat'
                        )
                    )
                )

                AND NOT EXISTS (
                    SELECT 1
                    FROM laporan_kerusakan_kehilangan lkk

                    WHERE lkk.id_detail_pengembalian =
                        dpg.id_detail_pengembalian

                    AND lkk.jenis_laporan =
                        CASE
                            WHEN dpg.status_pengembalian =
                                'Hilang'
                            THEN 'Kehilangan'

                            ELSE 'Kerusakan'
                        END
                )";

        $params = [];

        // Pencarian berdasarkan transaksi,
        // pelanggan, atau kode unit.
        if ($keyword !== '') {

            $sql .= " AND (
                        p.kode_penyewaan LIKE :keyword_kode

                        OR pelanggan.nama_lengkap
                            LIKE :keyword_pelanggan

                        OR ui.kode_unit LIKE :keyword_unit
                    )";

            $params['keyword_kode'] =
                '%' . $keyword . '%';

            $params['keyword_pelanggan'] =
                '%' . $keyword . '%';

            $params['keyword_unit'] =
                '%' . $keyword . '%';
        }

        $sql .= " ORDER BY
                    pg.tanggal_pengembalian DESC,
                    dpg.id_detail_pengembalian DESC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
        /**
     * Mengunci detail pengembalian selama
     * proses penyimpanan laporan.
     */
    public function lockDetailPengembalian(
        int $idDetailPengembalian
    ): bool {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penguncian data memerlukan transaksi database.'
            );
        }

        $sql = "SELECT id_detail_pengembalian
                FROM detail_pengembalian
                WHERE id_detail_pengembalian =
                    :id_detail_pengembalian
                FOR UPDATE";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_detail_pengembalian' =>
                $idDetailPengembalian
        ]);

        return $stmt->fetchColumn() !== false;
    }
        /**
     * Memeriksa apakah laporan dengan jenis
     * yang sama sudah tersedia.
     */
    public function laporanExists(
        int $idDetailPengembalian,
        string $jenisLaporan
    ): bool {
        $sql = "SELECT 1
                FROM laporan_kerusakan_kehilangan

                WHERE id_detail_pengembalian =
                    :id_detail_pengembalian

                AND jenis_laporan =
                    :jenis_laporan

                LIMIT 1";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_detail_pengembalian' =>
                $idDetailPengembalian,

            'jenis_laporan' =>
                $jenisLaporan
        ]);

        return $stmt->fetchColumn() !== false;
    }
        /**
     * Menyimpan laporan kerusakan atau kehilangan
     * dengan status Menunggu Verifikasi.
     */
    public function createLaporan(
        int $idDetailPengembalian,
        int $idPetugasPelapor,
        string $jenisLaporan,
        string $deskripsi,
        ?string $lokasiBukti = null
    ): int {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penyimpanan laporan memerlukan transaksi database.'
            );
        }

        // Memastikan jenis laporan valid.
        if (!in_array(
            $jenisLaporan,
            ['Kerusakan', 'Kehilangan'],
            true
        )) {
            throw new InvalidArgumentException(
                'Jenis laporan tidak valid.'
            );
        }

        $sql = "INSERT INTO laporan_kerusakan_kehilangan (
                    id_detail_pengembalian,
                    id_petugas_pelapor,
                    jenis_laporan,
                    deskripsi,
                    lokasi_bukti,
                    status_laporan
                ) VALUES (
                    :id_detail_pengembalian,
                    :id_petugas_pelapor,
                    :jenis_laporan,
                    :deskripsi,
                    :lokasi_bukti,
                    'Menunggu Verifikasi'
                )";

        $stmt = $this->connection->prepare($sql);

        $berhasil = $stmt->execute([
            'id_detail_pengembalian' =>
                $idDetailPengembalian,

            'id_petugas_pelapor' =>
                $idPetugasPelapor,

            'jenis_laporan' =>
                $jenisLaporan,

            'deskripsi' =>
                $deskripsi,

            'lokasi_bukti' =>
                $lokasiBukti
        ]);

        if (!$berhasil) {
            throw new RuntimeException(
                'Laporan gagal disimpan.'
            );
        }

        return (int) $this->connection->lastInsertId();
    }
        /**
     * Menyiapkan query dasar informasi laporan.
     */
    private function sqlDasarLaporan(): string
    {
        return "SELECT
                    lkk.id_laporan,
                    lkk.id_detail_pengembalian,
                    lkk.id_petugas_pelapor,
                    lkk.id_admin_verifikasi,
                    lkk.jenis_laporan,
                    lkk.deskripsi,
                    lkk.lokasi_bukti,
                    lkk.status_laporan,
                    lkk.catatan_verifikasi,
                    lkk.tanggal_laporan,
                    lkk.tanggal_verifikasi,

                    dpg.status_pengembalian,

                    pg.id_penyewaan,
                    pg.kode_pengembalian,
                    pg.tanggal_pengembalian,

                    p.kode_penyewaan,
                    p.id_pelanggan,
                    p.status_penyewaan,

                    ui.id_unit,
                    ui.kode_unit,

                    pr.id_peralatan,
                    pr.nama_peralatan,

                    pelanggan.nama_lengkap
                        AS nama_pelanggan,

                    pelapor.nama_lengkap
                        AS nama_petugas_pelapor,

                    admin.nama_lengkap
                        AS nama_admin_verifikasi,

                    sebelum.hasil_kondisi
                        AS kondisi_sebelum,

                    setelah.hasil_kondisi
                        AS kondisi_setelah,

                    setelah.id_pemeriksaan
                        AS id_pemeriksaan_setelah

                FROM laporan_kerusakan_kehilangan lkk

                INNER JOIN detail_pengembalian dpg
                    ON lkk.id_detail_pengembalian =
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

                INNER JOIN pengguna pelanggan
                    ON p.id_pelanggan =
                        pelanggan.id_pengguna

                INNER JOIN pengguna pelapor
                    ON lkk.id_petugas_pelapor =
                        pelapor.id_pengguna

                LEFT JOIN pengguna admin
                    ON lkk.id_admin_verifikasi =
                        admin.id_pengguna

                LEFT JOIN pemeriksaan sebelum
                    ON au.id_alokasi =
                        sebelum.id_alokasi

                    AND sebelum.jenis_pemeriksaan =
                        'Sebelum Penyerahan'

                LEFT JOIN pemeriksaan setelah
                    ON au.id_alokasi =
                        setelah.id_alokasi

                    AND setelah.jenis_pemeriksaan =
                        'Setelah Pengembalian'";
    }
        /**
     * Mengambil daftar laporan berdasarkan
     * pencarian, jenis, dan status laporan.
     */
    public function getDaftarLaporan(
        string $keyword = '',
        ?string $jenisLaporan = null,
        ?string $statusLaporan = null,
        ?int $idPetugasPelapor = null
    ): array {
        $sql = $this->sqlDasarLaporan()
            . " WHERE 1 = 1";

        $params = [];

        // Filter pencarian.
        if ($keyword !== '') {

            $sql .= " AND (
                        p.kode_penyewaan LIKE :keyword_kode

                        OR pelanggan.nama_lengkap
                            LIKE :keyword_pelanggan

                        OR ui.kode_unit LIKE :keyword_unit

                        OR pr.nama_peralatan
                            LIKE :keyword_peralatan
                    )";

            $params['keyword_kode'] =
                '%' . $keyword . '%';

            $params['keyword_pelanggan'] =
                '%' . $keyword . '%';

            $params['keyword_unit'] =
                '%' . $keyword . '%';

            $params['keyword_peralatan'] =
                '%' . $keyword . '%';
        }

        // Filter jenis laporan.
        if ($jenisLaporan !== null) {

            $sql .= " AND lkk.jenis_laporan =
                        :jenis_laporan";

            $params['jenis_laporan'] =
                $jenisLaporan;
        }

        // Filter status laporan.
        if ($statusLaporan !== null) {

            $sql .= " AND lkk.status_laporan =
                        :status_laporan";

            $params['status_laporan'] =
                $statusLaporan;
        }

        // Filter berdasarkan petugas pelapor
        // apabila diperlukan.
        if ($idPetugasPelapor !== null) {

            $sql .= " AND lkk.id_petugas_pelapor =
                        :id_petugas_pelapor";

            $params['id_petugas_pelapor'] =
                $idPetugasPelapor;
        }

        $sql .= " ORDER BY
                    lkk.tanggal_laporan DESC,
                    lkk.id_laporan DESC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
        /**
     * Mengambil detail laporan berdasarkan ID.
     */
    public function getDetailById(
        int $idLaporan,
        ?int $idPetugasPelapor = null
    ): ?array {
        $sql = $this->sqlDasarLaporan()
            . " WHERE lkk.id_laporan = :id_laporan";

        $params = [
            'id_laporan' => $idLaporan
        ];

        // Membatasi berdasarkan petugas pelapor
        // apabila diperlukan.
        if ($idPetugasPelapor !== null) {

            $sql .= " AND lkk.id_petugas_pelapor =
                        :id_petugas_pelapor";

            $params['id_petugas_pelapor'] =
                $idPetugasPelapor;
        }

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        $laporan = $stmt->fetch(PDO::FETCH_ASSOC);

        return $laporan !== false
            ? $laporan
            : null;
    }
        /**
     * Mengunci laporan sebelum proses
     * revisi atau verifikasi.
     */
    public function lockLaporan(
        int $idLaporan
    ): ?array {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penguncian laporan memerlukan transaksi database.'
            );
        }

        $sql = "SELECT
                    id_laporan,
                    id_detail_pengembalian,
                    id_petugas_pelapor,
                    id_admin_verifikasi,
                    jenis_laporan,
                    deskripsi,
                    lokasi_bukti,
                    status_laporan,
                    catatan_verifikasi,
                    tanggal_verifikasi

                FROM laporan_kerusakan_kehilangan

                WHERE id_laporan = :id_laporan

                FOR UPDATE";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_laporan' => $idLaporan
        ]);

        $laporan = $stmt->fetch(PDO::FETCH_ASSOC);

        return $laporan !== false
            ? $laporan
            : null;
    }
        /**
     * Memperbarui laporan yang berstatus
     * Perlu Revisi untuk diajukan kembali.
     */
    public function revisiLaporan(
        int $idLaporan,
        int $idPetugasPelapor,
        string $deskripsi,
        ?string $lokasiBukti
    ): bool {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Revisi laporan memerlukan transaksi database.'
            );
        }

        $sql = "UPDATE laporan_kerusakan_kehilangan

                SET
                    deskripsi = :deskripsi,
                    lokasi_bukti = :lokasi_bukti,
                    status_laporan =
                        'Menunggu Verifikasi',

                    id_admin_verifikasi = NULL,
                    catatan_verifikasi = NULL,
                    tanggal_verifikasi = NULL

                WHERE id_laporan = :id_laporan

                AND id_petugas_pelapor =
                    :id_petugas_pelapor

                AND status_laporan =
                    'Perlu Revisi'";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'deskripsi' =>
                $deskripsi,

            'lokasi_bukti' =>
                $lokasiBukti,

            'id_laporan' =>
                $idLaporan,

            'id_petugas_pelapor' =>
                $idPetugasPelapor
        ]);

        return $stmt->rowCount() === 1;
    }
        /**
     * Menyimpan keputusan verifikasi
     * laporan kerusakan atau kehilangan.
     */
    public function verifikasiLaporan(
        int $idLaporan,
        int $idAdmin,
        string $statusLaporan,
        ?string $catatanVerifikasi = null
    ): bool {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Verifikasi laporan memerlukan transaksi database.'
            );
        }

        // Memastikan keputusan verifikasi valid.
        if (!in_array(
            $statusLaporan,
            [
                'Terverifikasi',
                'Perlu Revisi',
                'Ditolak'
            ],
            true
        )) {
            return false;
        }

        // Alasan wajib diberikan apabila laporan
        // perlu diperbaiki atau ditolak.
        if (
            in_array(
                $statusLaporan,
                ['Perlu Revisi', 'Ditolak'],
                true
            )
            && trim($catatanVerifikasi ?? '') === ''
        ) {
            return false;
        }

        $sql = "UPDATE laporan_kerusakan_kehilangan

                SET
                    status_laporan = :status_laporan,

                    id_admin_verifikasi =
                        :id_admin_verifikasi,

                    catatan_verifikasi =
                        :catatan_verifikasi,

                    tanggal_verifikasi =
                        CURRENT_TIMESTAMP

                WHERE id_laporan = :id_laporan

                AND status_laporan =
                    'Menunggu Verifikasi'";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'status_laporan' =>
                $statusLaporan,

            'id_admin_verifikasi' =>
                $idAdmin,

            'catatan_verifikasi' =>
                $catatanVerifikasi,

            'id_laporan' =>
                $idLaporan
        ]);

        return $stmt->rowCount() === 1;
    }
        /**
     * Mengambil statistik laporan kerusakan
     * dan kehilangan berdasarkan status.
     */
    public function getStatistik(
        ?int $idPetugasPelapor = null
    ): array {
        $sql = "SELECT
                    COUNT(*) AS total_laporan,

                    SUM(
                        CASE
                            WHEN status_laporan =
                                'Menunggu Verifikasi'
                            THEN 1
                            ELSE 0
                        END
                    ) AS total_menunggu,

                    SUM(
                        CASE
                            WHEN status_laporan =
                                'Perlu Revisi'
                            THEN 1
                            ELSE 0
                        END
                    ) AS total_perlu_revisi,

                    SUM(
                        CASE
                            WHEN status_laporan =
                                'Terverifikasi'
                            THEN 1
                            ELSE 0
                        END
                    ) AS total_terverifikasi,

                    SUM(
                        CASE
                            WHEN status_laporan =
                                'Ditolak'
                            THEN 1
                            ELSE 0
                        END
                    ) AS total_ditolak

                FROM laporan_kerusakan_kehilangan";

        $params = [];

        // Membatasi statistik berdasarkan
        // petugas pelapor apabila diperlukan.
        if ($idPetugasPelapor !== null) {

            $sql .= " WHERE id_petugas_pelapor =
                        :id_petugas_pelapor";

            $params['id_petugas_pelapor'] =
                $idPetugasPelapor;
        }

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        $statistik = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_laporan' =>
                (int) ($statistik['total_laporan'] ?? 0),

            'total_menunggu' =>
                (int) ($statistik['total_menunggu'] ?? 0),

            'total_perlu_revisi' =>
                (int) ($statistik['total_perlu_revisi'] ?? 0),

            'total_terverifikasi' =>
                (int) ($statistik['total_terverifikasi'] ?? 0),

            'total_ditolak' =>
                (int) ($statistik['total_ditolak'] ?? 0)
        ];
    }
    /**
     * Memeriksa apakah terdapat laporan kerusakan
     * atau kehilangan yang masih membutuhkan keputusan.
     */
    public function hasLaporanBelumSelesaiByPenyewaan(
        int $idPenyewaan
    ): bool {
        $sql = "SELECT 1
                FROM laporan_kerusakan_kehilangan lkk
                INNER JOIN detail_pengembalian dpg
                    ON lkk.id_detail_pengembalian =
                        dpg.id_detail_pengembalian
                INNER JOIN pengembalian pg
                    ON dpg.id_pengembalian =
                        pg.id_pengembalian
                WHERE pg.id_penyewaan = :id_penyewaan
                    AND lkk.status_laporan IN (
                        'Menunggu Verifikasi',
                        'Perlu Revisi'
                    )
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