<?php

declare(strict_types=1);

class Ketersediaan
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Mengambil informasi peralatan dan kategori.
     */
    public function getPeralatan(
        int $idPeralatan
    ): ?array {
        $sql = "SELECT
                    p.id_peralatan,
                    p.id_kategori,
                    p.nama_peralatan,
                    p.merek,
                    p.harga_sewa_per_hari,
                    p.denda_per_hari,
                    p.status_aktif AS status_peralatan,
                    k.nama_kategori,
                    k.status_aktif AS status_kategori
                FROM peralatan p
                INNER JOIN kategori k
                    ON p.id_kategori = k.id_kategori
                WHERE p.id_peralatan = :id_peralatan
                LIMIT 1";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_peralatan',
            $idPeralatan,
            PDO::PARAM_INT
        );

        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result !== false
            ? $result
            : null;
    }

    /**
     * Mengambil seluruh unit fisik yang berkaitan
     * dengan suatu jenis peralatan.
     *
     * Penentuan kelayakan dan ketersediaan periode
     * dilakukan pada Service Layer.
     */
    public function getUnitInventaris(
        int $idPeralatan
    ): array {
        $sql = "SELECT
                    id_unit,
                    id_peralatan,
                    kode_unit,
                    kondisi_unit,
                    status_operasional
                FROM unit_inventaris
                WHERE id_peralatan = :id_peralatan
                ORDER BY id_unit ASC";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_peralatan',
            $idPeralatan,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Mengambil seluruh reservasi yang masih aktif
     * untuk suatu jenis peralatan.
     *
     * Data digunakan untuk memeriksa keterkaitan
     * antarperiode reservasi sebelum menentukan
     * ketersediaan unit fisik.
     */
    public function getReservasiAktif(
        int $idPeralatan,
        ?int $excludeIdPenyewaan = null
    ): array {
        $sql = "SELECT
                    dp.id_detail_penyewaan,
                    dp.id_penyewaan,
                    dp.id_peralatan,
                    dp.jumlah,
                    p.kode_penyewaan,
                    p.tanggal_mulai,
                    p.tanggal_selesai,
                    p.status_penyewaan
                FROM detail_penyewaan dp
                INNER JOIN penyewaan p
                    ON dp.id_penyewaan = p.id_penyewaan
                WHERE dp.id_peralatan = :id_peralatan
                    AND p.status_penyewaan IN (
                        'Dikonfirmasi',
                        'Aktif'
                    )";

        if ($excludeIdPenyewaan !== null) {
            $sql .= " AND p.id_penyewaan
                        <> :exclude_id_penyewaan";
        }

        $sql .= " ORDER BY
                    p.tanggal_mulai ASC,
                    p.tanggal_selesai ASC,
                    dp.id_detail_penyewaan ASC";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_peralatan',
            $idPeralatan,
            PDO::PARAM_INT
        );

        if ($excludeIdPenyewaan !== null) {
            $stmt->bindValue(
                ':exclude_id_penyewaan',
                $excludeIdPenyewaan,
                PDO::PARAM_INT
            );
        }

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil seluruh riwayat alokasi dari
     * penyewaan yang dikonfirmasi atau masih aktif.
     *
     * Alokasi yang telah dikembalikan, hilang,
     * atau dibatalkan tetap dibaca untuk membantu
     * perhitungan jumlah reservasi secara tepat.
     */
    public function getAlokasiPenyewaan(
        int $idPeralatan,
        ?int $excludeIdPenyewaan = null
    ): array {
        $sql = "SELECT
                    au.id_alokasi,
                    au.id_detail_penyewaan,
                    au.id_unit,
                    au.status_alokasi,
                    au.tanggal_penyerahan,
                    dp.id_penyewaan,
                    dp.id_peralatan,
                    dp.jumlah,
                    p.kode_penyewaan,
                    p.tanggal_mulai,
                    p.tanggal_selesai,
                    p.status_penyewaan,
                    u.kode_unit,
                    u.kondisi_unit,
                    u.status_operasional
                FROM alokasi_unit au
                INNER JOIN detail_penyewaan dp
                    ON au.id_detail_penyewaan =
                       dp.id_detail_penyewaan
                INNER JOIN penyewaan p
                    ON dp.id_penyewaan = p.id_penyewaan
                INNER JOIN unit_inventaris u
                    ON au.id_unit = u.id_unit
                WHERE dp.id_peralatan = :id_peralatan
                    AND p.status_penyewaan IN (
                        'Dikonfirmasi',
                        'Aktif'
                    )";

        if ($excludeIdPenyewaan !== null) {
            $sql .= " AND p.id_penyewaan
                        <> :exclude_id_penyewaan";
        }

        $sql .= " ORDER BY
                    dp.id_detail_penyewaan ASC,
                    au.id_alokasi ASC";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_peralatan',
            $idPeralatan,
            PDO::PARAM_INT
        );

        if ($excludeIdPenyewaan !== null) {
            $stmt->bindValue(
                ':exclude_id_penyewaan',
                $excludeIdPenyewaan,
                PDO::PARAM_INT
            );
        }

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil unit fisik yang sudah diserahkan
     * tetapi belum tercatat dikembalikan.
     *
     * Digunakan untuk mendeteksi unit yang masih
     * dipinjam, termasuk pengembalian terlambat.
     */
    public function getUnitBelumKembali(
        int $idPeralatan
    ): array {
        $sql = "SELECT
                    au.id_alokasi,
                    au.id_unit,
                    au.id_detail_penyewaan,
                    au.status_alokasi,
                    au.tanggal_penyerahan,
                    dp.id_penyewaan,
                    p.kode_penyewaan,
                    p.tanggal_mulai,
                    p.tanggal_selesai,
                    p.status_penyewaan,
                    u.kode_unit
                FROM alokasi_unit au
                INNER JOIN detail_penyewaan dp
                    ON au.id_detail_penyewaan =
                       dp.id_detail_penyewaan
                INNER JOIN penyewaan p
                    ON dp.id_penyewaan = p.id_penyewaan
                INNER JOIN unit_inventaris u
                    ON au.id_unit = u.id_unit
                WHERE u.id_peralatan = :id_peralatan
                    AND au.status_alokasi = 'Diserahkan'
                    AND NOT EXISTS (
                        SELECT 1
                        FROM detail_pengembalian dpk
                        WHERE dpk.id_alokasi = au.id_alokasi
                    )
                ORDER BY
                    p.tanggal_selesai ASC,
                    au.id_unit ASC";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_peralatan',
            $idPeralatan,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengunci baris master peralatan selama
     * transaksi database berlangsung.
     *
     * Digunakan pada proses konfirmasi penyewaan
     * dan operasi lain yang mengubah reservasi.
     */
    public function lockPeralatan(
        int $idPeralatan
    ): bool {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penguncian peralatan harus dilakukan '
                . 'di dalam transaksi database.'
            );
        }

        $sql = "SELECT id_peralatan
                FROM peralatan
                WHERE id_peralatan = :id_peralatan
                FOR UPDATE";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_peralatan',
            $idPeralatan,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }
}