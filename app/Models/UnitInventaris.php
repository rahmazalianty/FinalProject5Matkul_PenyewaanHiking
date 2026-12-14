<?php

declare(strict_types=1);

class UnitInventaris
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Mengambil daftar unit inventaris berdasarkan
     * pencarian dan filter.
     */
    public function getAll(
        string $keyword = '',
        ?int $idPeralatan = null,
        ?string $kondisi = null,
        ?string $status = null
    ): array {
        $sql = "SELECT
                    u.id_unit,
                    u.id_peralatan,
                    u.kode_unit,
                    u.kondisi_unit,
                    u.status_operasional,
                    u.tanggal_pengadaan,
                    u.catatan,
                    u.dibuat_pada,
                    u.diperbarui_pada,
                    p.nama_peralatan,
                    p.merek,
                    p.status_aktif AS status_peralatan,
                    k.nama_kategori,
                    k.status_aktif AS status_kategori,

                    (
                        SELECT COUNT(*)
                        FROM alokasi_unit a
                        WHERE a.id_unit = u.id_unit
                    ) AS jumlah_alokasi

                FROM unit_inventaris u

                INNER JOIN peralatan p
                    ON p.id_peralatan = u.id_peralatan

                INNER JOIN kategori k
                    ON k.id_kategori = p.id_kategori

                WHERE 1 = 1";

        $params = [];

        if ($keyword !== '') {

            $sql .= " AND (
                        u.kode_unit LIKE :keyword_kode
                        OR p.nama_peralatan LIKE :keyword_nama
                        OR p.merek LIKE :keyword_merek
                    )";

            $params['keyword_kode'] =
                '%' . $keyword . '%';

            $params['keyword_nama'] =
                '%' . $keyword . '%';

            $params['keyword_merek'] =
                '%' . $keyword . '%';
        }

        if ($idPeralatan !== null) {

            $sql .= " AND u.id_peralatan = :id_peralatan";

            $params['id_peralatan'] = $idPeralatan;
        }

        if ($kondisi !== null) {

            $sql .= " AND u.kondisi_unit = :kondisi";

            $params['kondisi'] = $kondisi;
        }

        if ($status !== null) {

            $sql .= " AND u.status_operasional = :status";

            $params['status'] = $status;
        }

        $sql .= " ORDER BY
                    p.nama_peralatan ASC,
                    u.kode_unit ASC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil detail unit inventaris berdasarkan ID.
     */
    public function getById(int $idUnit): ?array
    {
        $sql = "SELECT
                    u.id_unit,
                    u.id_peralatan,
                    u.kode_unit,
                    u.kondisi_unit,
                    u.status_operasional,
                    u.tanggal_pengadaan,
                    u.catatan,
                    u.dibuat_pada,
                    u.diperbarui_pada,
                    p.nama_peralatan,
                    p.merek,
                    p.lokasi_foto,
                    p.status_aktif AS status_peralatan,
                    k.nama_kategori,
                    k.status_aktif AS status_kategori,

                    (
                        SELECT COUNT(*)
                        FROM alokasi_unit a
                        WHERE a.id_unit = u.id_unit
                    ) AS jumlah_alokasi,

                    (
                        SELECT COUNT(*)
                        FROM alokasi_unit a
                        WHERE a.id_unit = u.id_unit
                        AND a.status_alokasi IN (
                            'Dipesan',
                            'Diserahkan'
                        )
                    ) AS jumlah_alokasi_aktif

                FROM unit_inventaris u

                INNER JOIN peralatan p
                    ON p.id_peralatan = u.id_peralatan

                INNER JOIN kategori k
                    ON k.id_kategori = p.id_kategori

                WHERE u.id_unit = :id_unit";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_unit',
            $idUnit,
            PDO::PARAM_INT
        );

        $stmt->execute();

        $unit = $stmt->fetch(PDO::FETCH_ASSOC);

        return $unit !== false ? $unit : null;
    }

    /**
     * Mengambil statistik seluruh unit inventaris.
     */
    public function getStatistik(): array
    {
        $sql = "SELECT

                    COUNT(*) AS total_unit,

                    COALESCE(
                        SUM(status_operasional = 'Siap'),
                        0
                    ) AS unit_siap,

                    COALESCE(
                        SUM(status_operasional = 'Perawatan'),
                        0
                    ) AS unit_perawatan,

                    COALESCE(
                        SUM(status_operasional = 'Hilang'),
                        0
                    ) AS unit_hilang,

                    COALESCE(
                        SUM(status_operasional = 'Tidak Aktif'),
                        0
                    ) AS unit_nonaktif,

                    COALESCE(
                        SUM(kondisi_unit = 'Baik'),
                        0
                    ) AS unit_baik,

                    COALESCE(
                        SUM(kondisi_unit = 'Rusak Ringan'),
                        0
                    ) AS unit_rusak_ringan,

                    COALESCE(
                        SUM(kondisi_unit = 'Rusak Berat'),
                        0
                    ) AS unit_rusak_berat

                FROM unit_inventaris";

        $stmt = $this->connection->query($sql);

        $statistik = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_unit' =>
                (int) ($statistik['total_unit'] ?? 0),

            'unit_siap' =>
                (int) ($statistik['unit_siap'] ?? 0),

            'unit_perawatan' =>
                (int) ($statistik['unit_perawatan'] ?? 0),

            'unit_hilang' =>
                (int) ($statistik['unit_hilang'] ?? 0),

            'unit_nonaktif' =>
                (int) ($statistik['unit_nonaktif'] ?? 0),

            'unit_baik' =>
                (int) ($statistik['unit_baik'] ?? 0),

            'unit_rusak_ringan' =>
                (int) ($statistik['unit_rusak_ringan'] ?? 0),

            'unit_rusak_berat' =>
                (int) ($statistik['unit_rusak_berat'] ?? 0)
        ];
    }

    /**
     * Memeriksa apakah kode unit sudah digunakan.
     */
    public function kodeExists(
        string $kodeUnit,
        ?int $exceptId = null
    ): bool {
        $sql = "SELECT COUNT(*)
                FROM unit_inventaris
                WHERE kode_unit = :kode_unit";

        $params = [
            'kode_unit' => $kodeUnit
        ];

        if ($exceptId !== null) {

            $sql .= " AND id_unit != :except_id";

            $params['except_id'] = $exceptId;
        }

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Menambahkan unit inventaris baru.
     * Unit baru hanya dapat ditambahkan pada
     * peralatan dan kategori yang aktif.
     */
    public function create(
        int $idPeralatan,
        string $kodeUnit,
        string $kondisi,
        string $status,
        ?string $tanggalPengadaan = null,
        ?string $catatan = null
    ): bool {
        if (!$this->kondisiStatusValid(
            $kondisi,
            $status
        )) {
            return false;
        }

        $sql = "INSERT INTO unit_inventaris (
                    id_peralatan,
                    kode_unit,
                    kondisi_unit,
                    status_operasional,
                    tanggal_pengadaan,
                    catatan
                )

                SELECT
                    p.id_peralatan,
                    :kode_unit,
                    :kondisi,
                    :status,
                    :tanggal_pengadaan,
                    :catatan

                FROM peralatan p

                INNER JOIN kategori k
                    ON k.id_kategori = p.id_kategori

                WHERE p.id_peralatan = :id_peralatan
                AND p.status_aktif = 1
                AND k.status_aktif = 1";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_peralatan' => $idPeralatan,
            'kode_unit' => $kodeUnit,
            'kondisi' => $kondisi,
            'status' => $status,
            'tanggal_pengadaan' => $tanggalPengadaan,
            'catatan' => $catatan
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Memperbarui informasi administratif unit.
     *
     * Master peralatan tidak diubah melalui
     * method ini untuk menjaga identitas unit.
     */
    public function update(
        int $idUnit,
        string $kodeUnit,
        ?string $tanggalPengadaan = null,
        ?string $catatan = null
    ): bool {
        $sql = "UPDATE unit_inventaris

                SET kode_unit = :kode_unit,
                    tanggal_pengadaan = :tanggal_pengadaan,
                    catatan = :catatan

                WHERE id_unit = :id_unit

                AND (
                    kode_unit = :kode_unit_lama

                    OR NOT EXISTS (
                        SELECT 1
                        FROM alokasi_unit a
                        WHERE a.id_unit = unit_inventaris.id_unit
                    )
                )";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'kode_unit' => $kodeUnit,
            'kode_unit_lama' => $kodeUnit,
            'tanggal_pengadaan' => $tanggalPengadaan,
            'catatan' => $catatan,
            'id_unit' => $idUnit
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Memeriksa seluruh riwayat alokasi unit.
     */
    public function hasAlokasi(int $idUnit): bool
    {
        $sql = "SELECT COUNT(*)

                FROM alokasi_unit

                WHERE id_unit = :id_unit";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_unit',
            $idUnit,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Memeriksa apakah unit masih memiliki
     * alokasi yang belum diselesaikan.
     */
    public function hasAlokasiAktif(int $idUnit): bool
    {
        $sql = "SELECT COUNT(*)

                FROM alokasi_unit

                WHERE id_unit = :id_unit

                AND status_alokasi IN (
                    'Dipesan',
                    'Diserahkan'
                )";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_unit',
            $idUnit,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Memperbarui kondisi fisik dan status
     * operasional unit secara bersamaan.
     */
    public function updateKondisiStatus(
        int $idUnit,
        string $kondisi,
        string $status
    ): bool {
        if (!$this->kondisiStatusValid(
            $kondisi,
            $status
        )) {
            return false;
        }

        $sql = "UPDATE unit_inventaris

                SET kondisi_unit = :kondisi,
                    status_operasional = :status

                WHERE id_unit = :id_unit

                AND NOT EXISTS (
                    SELECT 1

                    FROM alokasi_unit a

                    WHERE a.id_unit = unit_inventaris.id_unit

                    AND a.status_alokasi IN (
                        'Dipesan',
                        'Diserahkan'
                    )
                )";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'kondisi' => $kondisi,
            'status' => $status,
            'id_unit' => $idUnit
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Menghapus unit secara permanen apabila
     * tidak memiliki riwayat alokasi.
     */
    public function delete(int $idUnit): bool
    {
        $sql = "DELETE FROM unit_inventaris

                WHERE id_unit = :id_unit

                AND NOT EXISTS (
                    SELECT 1

                    FROM alokasi_unit a

                    WHERE a.id_unit = unit_inventaris.id_unit
                )";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_unit',
            $idUnit,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->rowCount() === 1;
    }

    /**
     * Memeriksa kombinasi kondisi dan status
     * operasional sesuai aturan bisnis.
     */
    private function kondisiStatusValid(
        string $kondisi,
        string $status
    ): bool {
        $daftarKondisi = [
            'Baik',
            'Rusak Ringan',
            'Rusak Berat'
        ];

        $daftarStatus = [
            'Siap',
            'Perawatan',
            'Hilang',
            'Tidak Aktif'
        ];

        if (!in_array(
            $kondisi,
            $daftarKondisi,
            true
        )) {
            return false;
        }

        if (!in_array(
            $status,
            $daftarStatus,
            true
        )) {
            return false;
        }

        if (
            $kondisi === 'Rusak Berat'
            && $status === 'Siap'
        ) {
            return false;
        }

        return true;
    }
}