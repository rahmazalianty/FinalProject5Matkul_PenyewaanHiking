<?php

declare(strict_types=1);

class Pemeriksaan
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
     * Menyimpan hasil pemeriksaan kondisi unit.
     */
    public function createPemeriksaan(
        int $idAlokasi,
        int $idPetugasPemeriksa,
        string $jenisPemeriksaan,
        string $hasilKondisi,
        ?string $catatanPemeriksaan = null,
        ?string $lokasiFotoBukti = null
    ): int {
        // Memastikan penyimpanan dilakukan
        // dalam transaksi database.
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penyimpanan pemeriksaan memerlukan transaksi database.'
            );
        }

        $sql = "INSERT INTO pemeriksaan (
                    id_alokasi,
                    id_petugas_pemeriksa,
                    jenis_pemeriksaan,
                    hasil_kondisi,
                    catatan_pemeriksaan,
                    lokasi_foto_bukti,
                    tanggal_pemeriksaan
                ) VALUES (
                    :id_alokasi,
                    :id_petugas_pemeriksa,
                    :jenis_pemeriksaan,
                    :hasil_kondisi,
                    :catatan_pemeriksaan,
                    :lokasi_foto_bukti,
                    CURRENT_TIMESTAMP
                )";

        $stmt = $this->connection->prepare($sql);

        $berhasil = $stmt->execute([
            'id_alokasi' => $idAlokasi,
            'id_petugas_pemeriksa' => $idPetugasPemeriksa,
            'jenis_pemeriksaan' => $jenisPemeriksaan,
            'hasil_kondisi' => $hasilKondisi,
            'catatan_pemeriksaan' => $catatanPemeriksaan,
            'lokasi_foto_bukti' => $lokasiFotoBukti
        ]);

        if (!$berhasil) {
            throw new RuntimeException(
                'Hasil pemeriksaan gagal disimpan.'
            );
        }

        return (int) $this->connection->lastInsertId();
    }

    /**
     * Mengambil detail pemeriksaan berdasarkan ID.
     */
    public function getDetailById(
        int $idPemeriksaan
    ): ?array {
        $sql = "SELECT
                    pm.id_pemeriksaan,
                    pm.id_alokasi,
                    pm.id_petugas_pemeriksa,
                    pm.jenis_pemeriksaan,
                    pm.hasil_kondisi,
                    pm.catatan_pemeriksaan,
                    pm.lokasi_foto_bukti,
                    pm.tanggal_pemeriksaan,
                    dp.id_penyewaan,
                    ui.id_unit,
                    ui.kode_unit,
                    pr.nama_peralatan,
                    pg.nama_lengkap AS nama_petugas_pemeriksa
                FROM pemeriksaan pm
                INNER JOIN alokasi_unit au
                    ON pm.id_alokasi = au.id_alokasi
                INNER JOIN detail_penyewaan dp
                    ON au.id_detail_penyewaan =
                        dp.id_detail_penyewaan
                INNER JOIN unit_inventaris ui
                    ON au.id_unit = ui.id_unit
                INNER JOIN peralatan pr
                    ON ui.id_peralatan = pr.id_peralatan
                INNER JOIN pengguna pg
                    ON pm.id_petugas_pemeriksa =
                        pg.id_pengguna
                WHERE pm.id_pemeriksaan =
                    :id_pemeriksaan";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_pemeriksaan' => $idPemeriksaan
        ]);

        $pemeriksaan = $stmt->fetch(PDO::FETCH_ASSOC);

        return $pemeriksaan !== false
            ? $pemeriksaan
            : null;
    }

    /**
     * Mengambil hasil pemeriksaan berdasarkan
     * alokasi unit dan jenis pemeriksaan.
     */
    public function getByAlokasi(
        int $idAlokasi,
        string $jenisPemeriksaan
    ): ?array {
        $sql = "SELECT
                    pm.id_pemeriksaan,
                    pm.id_alokasi,
                    pm.id_petugas_pemeriksa,
                    pm.jenis_pemeriksaan,
                    pm.hasil_kondisi,
                    pm.catatan_pemeriksaan,
                    pm.lokasi_foto_bukti,
                    pm.tanggal_pemeriksaan,
                    pg.nama_lengkap AS nama_petugas_pemeriksa
                FROM pemeriksaan pm
                INNER JOIN pengguna pg
                    ON pm.id_petugas_pemeriksa =
                        pg.id_pengguna
                WHERE pm.id_alokasi = :id_alokasi
                    AND pm.jenis_pemeriksaan =
                        :jenis_pemeriksaan
                LIMIT 1";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_alokasi' => $idAlokasi,
            'jenis_pemeriksaan' => $jenisPemeriksaan
        ]);

        $pemeriksaan = $stmt->fetch(PDO::FETCH_ASSOC);

        return $pemeriksaan !== false
            ? $pemeriksaan
            : null;
    }

    /**
     * Mengambil seluruh hasil pemeriksaan
     * berdasarkan transaksi penyewaan.
     */
    public function getByPenyewaan(
        int $idPenyewaan,
        ?string $jenisPemeriksaan = null
    ): array {
        $sql = "SELECT
                    pm.id_pemeriksaan,
                    pm.id_alokasi,
                    pm.id_petugas_pemeriksa,
                    pm.jenis_pemeriksaan,
                    pm.hasil_kondisi,
                    pm.catatan_pemeriksaan,
                    pm.lokasi_foto_bukti,
                    pm.tanggal_pemeriksaan,
                    ui.id_unit,
                    ui.kode_unit,
                    pr.nama_peralatan,
                    pg.nama_lengkap AS nama_petugas_pemeriksa
                FROM pemeriksaan pm
                INNER JOIN alokasi_unit au
                    ON pm.id_alokasi = au.id_alokasi
                INNER JOIN detail_penyewaan dp
                    ON au.id_detail_penyewaan =
                        dp.id_detail_penyewaan
                INNER JOIN unit_inventaris ui
                    ON au.id_unit = ui.id_unit
                INNER JOIN peralatan pr
                    ON ui.id_peralatan = pr.id_peralatan
                INNER JOIN pengguna pg
                    ON pm.id_petugas_pemeriksa =
                        pg.id_pengguna
                WHERE dp.id_penyewaan = :id_penyewaan";

        $params = [
            'id_penyewaan' => $idPenyewaan
        ];

        // Memfilter berdasarkan jenis pemeriksaan.
        if ($jenisPemeriksaan !== null) {
            $sql .= " AND pm.jenis_pemeriksaan =
                        :jenis_pemeriksaan";

            $params['jenis_pemeriksaan'] =
                $jenisPemeriksaan;
        }

        $sql .= " ORDER BY
                    pr.nama_peralatan ASC,
                    ui.kode_unit ASC,
                    pm.tanggal_pemeriksaan ASC,
                    pm.id_pemeriksaan ASC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Memeriksa apakah suatu unit sudah diperiksa
     * untuk jenis pemeriksaan tertentu.
     */
    public function pemeriksaanExists(
        int $idAlokasi,
        string $jenisPemeriksaan
    ): bool {
        $sql = "SELECT 1
                FROM pemeriksaan
                WHERE id_alokasi = :id_alokasi
                    AND jenis_pemeriksaan =
                        :jenis_pemeriksaan
                LIMIT 1";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_alokasi' => $idAlokasi,
            'jenis_pemeriksaan' => $jenisPemeriksaan
        ]);

        return $stmt->fetchColumn() !== false;
    }
}