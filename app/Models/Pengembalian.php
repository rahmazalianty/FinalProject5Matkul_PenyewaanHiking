<?php

declare(strict_types=1);

class Pengembalian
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
     * Mengambil daftar penyewaan aktif
     * yang dapat diproses untuk pengembalian.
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
                            AND au.status_alokasi =
                                'Diserahkan'
                    ) AS total_diserahkan

                FROM penyewaan p

                INNER JOIN pengguna u
                    ON p.id_pelanggan = u.id_pengguna

                WHERE p.status_penyewaan = 'Aktif'";

        $params = [];

        // Pencarian berdasarkan kode penyewaan
        // atau nama pelanggan.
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

        // Mendahulukan penyewaan dengan
        // tanggal selesai paling awal.
        $sql .= " ORDER BY
                    p.tanggal_selesai ASC,
                    p.id_penyewaan ASC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil riwayat pengembalian
     * berdasarkan transaksi penyewaan.
     */
    public function getByPenyewaan(
        int $idPenyewaan
    ): array {
        $sql = "SELECT
                    pg.id_pengembalian,
                    pg.id_penyewaan,
                    pg.kode_pengembalian,
                    pg.id_petugas_penerima,
                    pg.tanggal_pengembalian,
                    pg.catatan,

                    u.nama_lengkap AS nama_petugas_penerima

                FROM pengembalian pg

                INNER JOIN pengguna u
                    ON pg.id_petugas_penerima =
                        u.id_pengguna

                WHERE pg.id_penyewaan =
                    :id_penyewaan

                ORDER BY
                    pg.tanggal_pengembalian DESC,
                    pg.id_pengembalian DESC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_penyewaan' => $idPenyewaan
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil detail pengembalian
     * setiap unit inventaris.
     */
    public function getDetailByPenyewaan(
        int $idPenyewaan
    ): array {
        $sql = "SELECT
                    dpg.id_detail_pengembalian,
                    dpg.id_pengembalian,
                    dpg.id_alokasi,
                    dpg.status_pengembalian,
                    dpg.catatan,

                    pg.kode_pengembalian,
                    pg.tanggal_pengembalian,
                    pg.id_petugas_penerima,

                    au.id_unit,
                    au.status_alokasi,
                    au.tanggal_penyerahan,

                    ui.kode_unit,
                    ui.kondisi_unit,
                    ui.status_operasional,

                    dp.id_peralatan,
                    dp.denda_per_hari,

                    pr.nama_peralatan,

                    petugas.nama_lengkap
                        AS nama_petugas_penerima,

                    sebelum.hasil_kondisi
                        AS kondisi_sebelum,

                    sebelum.catatan_pemeriksaan
                        AS catatan_sebelum,

                    setelah.hasil_kondisi
                        AS kondisi_setelah,

                    setelah.catatan_pemeriksaan
                        AS catatan_setelah,

                    setelah.id_pemeriksaan
                        AS id_pemeriksaan_setelah,

                    setelah.lokasi_foto_bukti
                        AS foto_setelah

                FROM detail_pengembalian dpg

                INNER JOIN pengembalian pg
                    ON dpg.id_pengembalian =
                        pg.id_pengembalian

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

                INNER JOIN pengguna petugas
                    ON pg.id_petugas_penerima =
                        petugas.id_pengguna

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

                WHERE pg.id_penyewaan =
                    :id_penyewaan

                ORDER BY
                    pr.nama_peralatan ASC,
                    ui.kode_unit ASC,
                    dpg.id_detail_pengembalian ASC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_penyewaan' => $idPenyewaan
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Memeriksa apakah unit sudah memiliki
     * catatan pengembalian.
     */
    public function pengembalianExists(
        int $idAlokasi
    ): bool {
        $sql = "SELECT 1
                FROM detail_pengembalian
                WHERE id_alokasi = :id_alokasi
                LIMIT 1";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_alokasi' => $idAlokasi
        ]);

        return $stmt->fetchColumn() !== false;
    }
        /**
     * Menyimpan transaksi pengembalian baru.
     */
    public function createPengembalian(
        int $idPenyewaan,
        string $kodePengembalian,
        int $idPetugasPenerima,
        string $tanggalPengembalian,
        ?string $catatan = null
    ): int {
        // Memastikan penyimpanan dilakukan
        // dalam transaksi database.
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penyimpanan pengembalian memerlukan transaksi database.'
            );
        }

        $sql = "INSERT INTO pengembalian (
                    id_penyewaan,
                    kode_pengembalian,
                    id_petugas_penerima,
                    tanggal_pengembalian,
                    catatan
                ) VALUES (
                    :id_penyewaan,
                    :kode_pengembalian,
                    :id_petugas_penerima,
                    :tanggal_pengembalian,
                    :catatan
                )";

        $stmt = $this->connection->prepare($sql);

        $berhasil = $stmt->execute([
            'id_penyewaan' => $idPenyewaan,
            'kode_pengembalian' => $kodePengembalian,
            'id_petugas_penerima' => $idPetugasPenerima,
            'tanggal_pengembalian' => $tanggalPengembalian,
            'catatan' => $catatan
        ]);

        if (!$berhasil) {
            throw new RuntimeException(
                'Data pengembalian gagal disimpan.'
            );
        }

        return (int) $this->connection->lastInsertId();
    }

    /**
     * Menyimpan detail pengembalian
     * setiap unit inventaris.
     */
    public function createDetailPengembalian(
        int $idPengembalian,
        int $idAlokasi,
        string $statusPengembalian,
        ?string $catatan = null
    ): int {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penyimpanan detail memerlukan transaksi database.'
            );
        }

        // Memvalidasi status pengembalian.
        if (!in_array(
            $statusPengembalian,
            ['Dikembalikan', 'Hilang'],
            true
        )) {
            throw new InvalidArgumentException(
                'Status pengembalian tidak valid.'
            );
        }

        // Memastikan alokasi berasal dari
        // transaksi penyewaan yang sama.
        $sql = "INSERT INTO detail_pengembalian (
                    id_pengembalian,
                    id_alokasi,
                    status_pengembalian,
                    catatan
                )
                SELECT
                    pg.id_pengembalian,
                    au.id_alokasi,
                    :status_pengembalian,
                    :catatan

                FROM pengembalian pg

                INNER JOIN detail_penyewaan dp
                    ON pg.id_penyewaan =
                        dp.id_penyewaan

                INNER JOIN alokasi_unit au
                    ON dp.id_detail_penyewaan =
                        au.id_detail_penyewaan

                WHERE pg.id_pengembalian =
                    :id_pengembalian

                    AND au.id_alokasi = :id_alokasi

                    AND au.status_alokasi =
                        'Diserahkan'";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'status_pengembalian' => $statusPengembalian,
            'catatan' => $catatan,
            'id_pengembalian' => $idPengembalian,
            'id_alokasi' => $idAlokasi
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException(
                'Detail pengembalian gagal disimpan.'
            );
        }

        return (int) $this->connection->lastInsertId();
    }

    /**
     * Memperbarui kondisi dan status operasional
     * unit inventaris setelah pengembalian.
     */
    public function updateUnitSetelahPengembalian(
        int $idUnit,
        int $idAlokasi,
        string $statusPengembalian,
        ?string $hasilKondisi = null
    ): bool {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Perubahan unit memerlukan transaksi database.'
            );
        }

        // Menangani unit yang hilang.
        if ($statusPengembalian === 'Hilang') {

            // Kondisi fisik terakhir tetap disimpan
            // karena unit tidak dapat diperiksa.
            $sql = "UPDATE unit_inventaris ui

                    INNER JOIN alokasi_unit au
                        ON ui.id_unit = au.id_unit

                    SET ui.status_operasional = 'Hilang'

                    WHERE ui.id_unit = :id_unit

                        AND au.id_alokasi = :id_alokasi

                        AND au.status_alokasi =
                            'Diserahkan'";

            $params = [
                'id_unit' => $idUnit,
                'id_alokasi' => $idAlokasi
            ];

        } elseif (
            $statusPengembalian === 'Dikembalikan'
        ) {

            // Memvalidasi hasil pemeriksaan fisik.
            if (!in_array(
                $hasilKondisi,
                [
                    'Baik',
                    'Rusak Ringan',
                    'Rusak Berat'
                ],
                true
            )) {
                return false;
            }

            // Menentukan status operasional unit.
            $statusOperasional =
                $hasilKondisi === 'Rusak Berat'
                    ? 'Perawatan'
                    : 'Siap';

            $sql = "UPDATE unit_inventaris ui

                    INNER JOIN alokasi_unit au
                        ON ui.id_unit = au.id_unit

                    SET
                        ui.kondisi_unit = :hasil_kondisi,
                        ui.status_operasional =
                            :status_operasional

                    WHERE ui.id_unit = :id_unit

                        AND au.id_alokasi = :id_alokasi

                        AND au.status_alokasi =
                            'Diserahkan'";

            $params = [
                'hasil_kondisi' => $hasilKondisi,
                'status_operasional' => $statusOperasional,
                'id_unit' => $idUnit,
                'id_alokasi' => $idAlokasi
            ];

        } else {
            return false;
        }

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        return $stmt->rowCount() === 1;
    }

    /**
     * Memperbarui status alokasi setelah
     * unit dikembalikan atau dinyatakan hilang.
     */
    public function updateStatusAlokasi(
        int $idAlokasi,
        string $statusPengembalian
    ): bool {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Perubahan status alokasi memerlukan transaksi database.'
            );
        }

        if (!in_array(
            $statusPengembalian,
            ['Dikembalikan', 'Hilang'],
            true
        )) {
            return false;
        }

        $sql = "UPDATE alokasi_unit

                SET status_alokasi =
                    :status_alokasi

                WHERE id_alokasi = :id_alokasi

                    AND status_alokasi =
                        'Diserahkan'";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'status_alokasi' => $statusPengembalian,
            'id_alokasi' => $idAlokasi
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Menghitung jumlah unit yang masih dipinjam
     * dan belum diproses pengembaliannya.
     */
    public function getJumlahUnitBelumKembali(
        int $idPenyewaan
    ): int {
        $sql = "SELECT COUNT(*)
                FROM alokasi_unit au

                INNER JOIN detail_penyewaan dp
                    ON au.id_detail_penyewaan =
                        dp.id_detail_penyewaan

                WHERE dp.id_penyewaan =
                    :id_penyewaan

                    AND au.status_alokasi =
                        'Diserahkan'";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_penyewaan' => $idPenyewaan
        ]);

        return (int) $stmt->fetchColumn();
    }

        /**
     * Mengubah status penyewaan menjadi
     * Dikembalikan hanya jika seluruh alokasi
     * yang tidak dibatalkan telah diproses.
     */
    public function ubahStatusDikembalikan(
        int $idPenyewaan
    ): bool {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Perubahan status penyewaan memerlukan transaksi database.'
            );
        }

        $sql = "UPDATE penyewaan

                SET status_penyewaan =
                    'Dikembalikan'

                WHERE id_penyewaan =
                    :id_penyewaan

                    AND status_penyewaan =
                        'Aktif'

                    AND NOT EXISTS (
                        SELECT 1
                        FROM alokasi_unit au

                        INNER JOIN detail_penyewaan dp
                            ON au.id_detail_penyewaan =
                                dp.id_detail_penyewaan

                        WHERE dp.id_penyewaan =
                            penyewaan.id_penyewaan

                            AND au.status_alokasi NOT IN (
                                'Dikembalikan',
                                'Hilang',
                                'Dibatalkan'
                            )
                    )";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_penyewaan' => $idPenyewaan
        ]);

        return $stmt->rowCount() === 1;
    }
}