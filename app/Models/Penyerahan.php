<?php

declare(strict_types=1);

class Penyerahan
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
     * Mengunci data alokasi dan unit inventaris
     * sebelum proses penyerahan.
     */
    public function lockAlokasiByPenyewaan(
        int $idPenyewaan
    ): array {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penguncian alokasi memerlukan transaksi database.'
            );
        }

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
                    dp.jumlah,
                    ui.id_peralatan AS id_peralatan_unit,
                    ui.kode_unit,
                    ui.kondisi_unit,
                    ui.status_operasional
                FROM alokasi_unit au
                INNER JOIN detail_penyewaan dp
                    ON au.id_detail_penyewaan =
                        dp.id_detail_penyewaan
                INNER JOIN unit_inventaris ui
                    ON au.id_unit = ui.id_unit
                WHERE dp.id_penyewaan = :id_penyewaan
                ORDER BY
                    dp.id_peralatan ASC,
                    au.id_unit ASC,
                    au.id_alokasi ASC
                FOR UPDATE";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_penyewaan' => $idPenyewaan
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Memeriksa apakah unit masih berada
     * pada penyewaan lain yang belum dikembalikan.
     */
    public function adaUnitBelumKembali(
        int $idUnit,
        int $idAlokasi
    ): bool {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Pemeriksaan unit memerlukan transaksi database.'
            );
        }

        $sql = "SELECT id_alokasi
                FROM alokasi_unit
                WHERE id_unit = :id_unit
                    AND id_alokasi <> :id_alokasi
                    AND status_alokasi = 'Diserahkan'
                LIMIT 1
                FOR UPDATE";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_unit' => $idUnit,
            'id_alokasi' => $idAlokasi
        ]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Memperbarui kondisi fisik unit berdasarkan
     * hasil pemeriksaan sebelum penyerahan.
     */
    public function updateKondisiUnit(
        int $idUnit,
        int $idAlokasi,
        string $hasilKondisi
    ): bool {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Perubahan kondisi unit memerlukan transaksi database.'
            );
        }

        // Hanya unit yang masih layak digunakan
        // yang dapat diproses untuk penyerahan.
        if (!in_array(
            $hasilKondisi,
            ['Baik', 'Rusak Ringan'],
            true
        )) {
            return false;
        }

        $sql = "UPDATE unit_inventaris ui
                INNER JOIN alokasi_unit au
                    ON ui.id_unit = au.id_unit
                SET ui.kondisi_unit = :hasil_kondisi
                WHERE ui.id_unit = :id_unit
                    AND au.id_alokasi = :id_alokasi
                    AND au.status_alokasi = 'Dipesan'
                    AND ui.status_operasional = 'Siap'";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'hasil_kondisi' => $hasilKondisi,
            'id_unit' => $idUnit,
            'id_alokasi' => $idAlokasi
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Memperbarui status alokasi menjadi Diserahkan
     * dan mencatat petugas serta waktu penyerahan.
     */
    public function serahkanUnit(
        int $idAlokasi,
        int $idPetugas
    ): bool {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penyerahan unit memerlukan transaksi database.'
            );
        }

        $sql = "UPDATE alokasi_unit
                SET
                    status_alokasi = 'Diserahkan',
                    tanggal_penyerahan = CURRENT_TIMESTAMP,
                    id_petugas_penyerahan = :id_petugas
                WHERE id_alokasi = :id_alokasi
                    AND status_alokasi = 'Dipesan'
                    AND tanggal_penyerahan IS NULL
                    AND id_petugas_penyerahan IS NULL";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_petugas' => $idPetugas,
            'id_alokasi' => $idAlokasi
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Mengubah status penyewaan menjadi Aktif
     * setelah seluruh unit berhasil diserahkan.
     */
    public function aktifkanPenyewaan(
        int $idPenyewaan
    ): bool {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Aktivasi penyewaan memerlukan transaksi database.'
            );
        }

        $sql = "UPDATE penyewaan
                SET status_penyewaan = 'Aktif'
                WHERE id_penyewaan = :id_penyewaan
                    AND status_penyewaan = 'Dikonfirmasi'";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_penyewaan' => $idPenyewaan
        ]);

        return $stmt->rowCount() === 1;
    }
}