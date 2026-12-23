<?php

declare(strict_types=1);

class Penyewaan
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
     * Menyimpan pengajuan penyewaan baru
     * dengan status Menunggu.
     */
    public function createPengajuan(
        string $kodePenyewaan,
        int $idPelanggan,
        string $tanggalMulai,
        string $tanggalSelesai,
        ?string $catatan = null
    ): int {
        $sql = "INSERT INTO penyewaan (
                    kode_penyewaan,
                    id_pelanggan,
                    id_pembuat,
                    tanggal_mulai,
                    tanggal_selesai,
                    status_penyewaan,
                    catatan
                ) VALUES (
                    :kode_penyewaan,
                    :id_pelanggan,
                    :id_pembuat,
                    :tanggal_mulai,
                    :tanggal_selesai,
                    'Menunggu',
                    :catatan
                )";

        $stmt = $this->connection->prepare($sql);

        $berhasil = $stmt->execute([
            'kode_penyewaan' => $kodePenyewaan,
            'id_pelanggan' => $idPelanggan,
            'id_pembuat' => $idPelanggan,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
            'catatan' => $catatan
        ]);

        if (!$berhasil) {
            throw new RuntimeException(
                'Pengajuan penyewaan gagal disimpan.'
            );
        }

        return (int) $this->connection->lastInsertId();
    }
        /**
     * Menyimpan detail peralatan yang diajukan
     * dalam transaksi penyewaan.
     */
    public function createDetail(
        int $idPenyewaan,
        int $idPeralatan,
        int $jumlah,
        string $hargaSewaPerHari,
        string $dendaPerHari
    ): bool {
        $sql = "INSERT INTO detail_penyewaan (
                    id_penyewaan,
                    id_peralatan,
                    jumlah,
                    harga_sewa_per_hari,
                    denda_per_hari
                ) VALUES (
                    :id_penyewaan,
                    :id_peralatan,
                    :jumlah,
                    :harga_sewa_per_hari,
                    :denda_per_hari
                )";

        $stmt = $this->connection->prepare($sql);

        return $stmt->execute([
            'id_penyewaan' => $idPenyewaan,
            'id_peralatan' => $idPeralatan,
            'jumlah' => $jumlah,
            'harga_sewa_per_hari' => $hargaSewaPerHari,
            'denda_per_hari' => $dendaPerHari
        ]);
    }
        /**
     * Mencatat perubahan status penyewaan
     * ke dalam riwayat status transaksi.
     */
    public function createRiwayatStatus(
        int $idPenyewaan,
        ?int $idPengubah,
        ?string $statusSebelumnya,
        string $statusBaru,
        ?string $catatan = null
    ): bool {
        $sql = "INSERT INTO riwayat_status_penyewaan (
                    id_penyewaan,
                    id_pengubah,
                    status_sebelumnya,
                    status_baru,
                    catatan
                ) VALUES (
                    :id_penyewaan,
                    :id_pengubah,
                    :status_sebelumnya,
                    :status_baru,
                    :catatan
                )";

        $stmt = $this->connection->prepare($sql);

        return $stmt->execute([
            'id_penyewaan' => $idPenyewaan,
            'id_pengubah' => $idPengubah,
            'status_sebelumnya' => $statusSebelumnya,
            'status_baru' => $statusBaru,
            'catatan' => $catatan
        ]);
    }
        /**
     * Mengambil daftar penyewaan berdasarkan
     * ID pelanggan yang sedang login.
     */
    public function getByPelanggan(
        int $idPelanggan
    ): array {
        $sql = "SELECT
                    p.id_penyewaan,
                    p.kode_penyewaan,
                    p.tanggal_pengajuan,
                    p.tanggal_mulai,
                    p.tanggal_selesai,
                    p.status_penyewaan,
                    (
                        DATEDIFF(
                            p.tanggal_selesai,
                            p.tanggal_mulai
                        ) + 1
                    ) AS durasi_hari,
                    (
                        SELECT COUNT(*)
                        FROM detail_penyewaan dp
                        WHERE dp.id_penyewaan = p.id_penyewaan
                    ) AS total_jenis_peralatan,
                    (
                        SELECT COALESCE(
                            SUM(dp.jumlah),
                            0
                        )
                        FROM detail_penyewaan dp
                        WHERE dp.id_penyewaan = p.id_penyewaan
                    ) AS total_unit,
                    (
                        SELECT COALESCE(
                            SUM(
                                dp.jumlah
                                * dp.harga_sewa_per_hari
                                * (
                                    DATEDIFF(
                                        p.tanggal_selesai,
                                        p.tanggal_mulai
                                    ) + 1
                                )
                            ),
                            0
                        )
                        FROM detail_penyewaan dp
                        WHERE dp.id_penyewaan = p.id_penyewaan
                    ) AS total_biaya_sewa
                FROM penyewaan p
                WHERE p.id_pelanggan = :id_pelanggan
                ORDER BY
                    p.tanggal_pengajuan DESC,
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
     * Mengambil informasi utama penyewaan
     * berdasarkan ID penyewaan.
     *
     * Parameter idPelanggan digunakan untuk
     * membatasi akses berdasarkan pemilik transaksi.
     */
    public function getDetailById(
        int $idPenyewaan,
        ?int $idPelanggan = null
    ): ?array {
        $sql = "SELECT
                    p.id_penyewaan,
                    p.kode_penyewaan,
                    p.id_pelanggan,
                    p.id_pembuat,
                    p.id_petugas_konfirmasi,
                    p.tanggal_pengajuan,
                    p.tanggal_mulai,
                    p.tanggal_selesai,
                    p.status_penyewaan,
                    p.tanggal_konfirmasi,
                    p.catatan,
                    pelanggan.nama_lengkap AS nama_pelanggan,
                    pelanggan.email AS email_pelanggan,
                    pelanggan.nomor_telepon AS telepon_pelanggan,
                    pelanggan.alamat AS alamat_pelanggan,
                    pembuat.nama_lengkap AS nama_pembuat,
                    petugas.nama_lengkap AS nama_petugas_konfirmasi,
                    (
                        DATEDIFF(
                            p.tanggal_selesai,
                            p.tanggal_mulai
                        ) + 1
                    ) AS durasi_hari
                FROM penyewaan p
                INNER JOIN pengguna pelanggan
                    ON p.id_pelanggan = pelanggan.id_pengguna
                INNER JOIN pengguna pembuat
                    ON p.id_pembuat = pembuat.id_pengguna
                LEFT JOIN pengguna petugas
                    ON p.id_petugas_konfirmasi = petugas.id_pengguna
                WHERE p.id_penyewaan = :id_penyewaan";

        if ($idPelanggan !== null) {
            $sql .= " AND p.id_pelanggan = :id_pelanggan";
        }

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_penyewaan',
            $idPenyewaan,
            PDO::PARAM_INT
        );

        if ($idPelanggan !== null) {
            $stmt->bindValue(
                ':id_pelanggan',
                $idPelanggan,
                PDO::PARAM_INT
            );
        }

        $stmt->execute();

        $penyewaan = $stmt->fetch(PDO::FETCH_ASSOC);

        return $penyewaan !== false
            ? $penyewaan
            : null;
    }
        /**
     * Mengambil daftar peralatan dalam
     * satu transaksi penyewaan.
     */
    public function getDetailPeralatan(
        int $idPenyewaan
    ): array {
        $sql = "SELECT
                    dp.id_detail_penyewaan,
                    dp.id_penyewaan,
                    dp.id_peralatan,
                    pr.nama_peralatan,
                    k.nama_kategori,
                    dp.jumlah,
                    dp.harga_sewa_per_hari,
                    dp.denda_per_hari,
                    (
                        DATEDIFF(
                            p.tanggal_selesai,
                            p.tanggal_mulai
                        ) + 1
                    ) AS durasi_hari,
                    (
                        dp.jumlah
                        * dp.harga_sewa_per_hari
                        * (
                            DATEDIFF(
                                p.tanggal_selesai,
                                p.tanggal_mulai
                            ) + 1
                        )
                    ) AS subtotal
                FROM detail_penyewaan dp
                INNER JOIN penyewaan p
                    ON dp.id_penyewaan = p.id_penyewaan
                INNER JOIN peralatan pr
                    ON dp.id_peralatan = pr.id_peralatan
                INNER JOIN kategori k
                    ON pr.id_kategori = k.id_kategori
                WHERE dp.id_penyewaan = :id_penyewaan
                ORDER BY dp.id_detail_penyewaan ASC";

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
     * Mengambil riwayat perubahan status
     * berdasarkan ID penyewaan.
     */
    public function getRiwayatStatus(
        int $idPenyewaan
    ): array {
        $sql = "SELECT
                    r.id_riwayat,
                    r.id_penyewaan,
                    r.id_pengubah,
                    r.status_sebelumnya,
                    r.status_baru,
                    r.catatan,
                    r.tanggal_perubahan,
                    u.nama_lengkap AS nama_pengubah
                FROM riwayat_status_penyewaan r
                LEFT JOIN pengguna u
                    ON r.id_pengubah = u.id_pengguna
                WHERE r.id_penyewaan = :id_penyewaan
                ORDER BY
                    r.tanggal_perubahan ASC,
                    r.id_riwayat ASC";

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
     * Mengambil daftar pengajuan penyewaan
     * untuk Petugas Administrasi.
     */
    public function getDaftarPengajuan(
        string $keyword = '',
        ?string $status = null
    ): array {
        $sql = "SELECT
                    p.id_penyewaan,
                    p.kode_penyewaan,
                    p.id_pelanggan,
                    u.nama_lengkap AS nama_pelanggan,
                    u.nomor_telepon AS telepon_pelanggan,
                    p.tanggal_pengajuan,
                    p.tanggal_mulai,
                    p.tanggal_selesai,
                    p.status_penyewaan,
                    (
                        DATEDIFF(
                            p.tanggal_selesai,
                            p.tanggal_mulai
                        ) + 1
                    ) AS durasi_hari,
                    (
                        SELECT COUNT(*)
                        FROM detail_penyewaan dp
                        WHERE dp.id_penyewaan = p.id_penyewaan
                    ) AS total_jenis_peralatan,
                    (
                        SELECT COALESCE(
                            SUM(dp.jumlah),
                            0
                        )
                        FROM detail_penyewaan dp
                        WHERE dp.id_penyewaan = p.id_penyewaan
                    ) AS total_unit,
                    (
                        SELECT COALESCE(
                            SUM(
                                dp.jumlah
                                * dp.harga_sewa_per_hari
                                * (
                                    DATEDIFF(
                                        p.tanggal_selesai,
                                        p.tanggal_mulai
                                    ) + 1
                                )
                            ),
                            0
                        )
                        FROM detail_penyewaan dp
                        WHERE dp.id_penyewaan = p.id_penyewaan
                    ) AS total_biaya_sewa
                FROM penyewaan p
                INNER JOIN pengguna u
                    ON p.id_pelanggan = u.id_pengguna
                WHERE 1 = 1";

        $params = [];

        // Pencarian berdasarkan kode dan nama pelanggan.
        if ($keyword !== '') {
            $sql .= " AND (
                        p.kode_penyewaan LIKE :keyword_kode
                        OR u.nama_lengkap LIKE :keyword_nama
                    )";

            $params['keyword_kode'] = '%' . $keyword . '%';

            $params['keyword_nama'] = '%' . $keyword . '%';
        }

        // Filter status penyewaan.
        if ($status !== null) {
            $sql .= " AND p.status_penyewaan = :status";

            $params['status'] = $status;
        }

        // Memprioritaskan pengajuan yang masih menunggu.
        $sql .= " ORDER BY
                    CASE
                        WHEN p.status_penyewaan = 'Menunggu'
                        THEN 0
                        ELSE 1
                    END ASC,
                    p.tanggal_pengajuan DESC,
                    p.id_penyewaan DESC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
        /**
     * Mengambil statistik pengajuan penyewaan
     * berdasarkan status transaksi saat ini.
     */
    public function getStatistikPengajuan(): array
    {
        $sql = "SELECT
                    COUNT(*) AS total_pengajuan,
                    COALESCE(
                        SUM(
                            CASE
                                WHEN status_penyewaan = 'Menunggu'
                                THEN 1
                                ELSE 0
                            END
                        ),
                        0
                    ) AS total_menunggu,
                    COALESCE(
                        SUM(
                            CASE
                                WHEN status_penyewaan = 'Dikonfirmasi'
                                THEN 1
                                ELSE 0
                            END
                        ),
                        0
                    ) AS total_dikonfirmasi,
                    COALESCE(
                        SUM(
                            CASE
                                WHEN status_penyewaan = 'Ditolak'
                                THEN 1
                                ELSE 0
                            END
                        ),
                        0
                    ) AS total_ditolak
                FROM penyewaan";

        $stmt = $this->connection->query($sql);

        $statistik = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_pengajuan' =>
                (int) ($statistik['total_pengajuan'] ?? 0),

            'total_menunggu' =>
                (int) ($statistik['total_menunggu'] ?? 0),

            'total_dikonfirmasi' =>
                (int) ($statistik['total_dikonfirmasi'] ?? 0),

            'total_ditolak' =>
                (int) ($statistik['total_ditolak'] ?? 0)
        ];
    }
        /**
     * Mengunci data penyewaan selama
     * transaksi konfirmasi berlangsung.
     */
    public function lockPenyewaan(
        int $idPenyewaan
    ): ?array {
        // Penguncian hanya dilakukan dalam transaksi.
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penguncian penyewaan memerlukan transaksi database.'
            );
        }

        $sql = "SELECT
                    id_penyewaan,
                    id_pelanggan,
                    tanggal_mulai,
                    tanggal_selesai,
                    status_penyewaan
                FROM penyewaan
                WHERE id_penyewaan = :id_penyewaan
                FOR UPDATE";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_penyewaan',
            $idPenyewaan,
            PDO::PARAM_INT
        );

        $stmt->execute();

        $penyewaan = $stmt->fetch(PDO::FETCH_ASSOC);

        return $penyewaan !== false
            ? $penyewaan
            : null;
    }
        /**
     * Mengonfirmasi pengajuan penyewaan
     * yang masih berstatus Menunggu.
     */
    public function konfirmasiPengajuan(
        int $idPenyewaan,
        int $idPetugas
    ): bool {
        // Memastikan proses dilakukan dalam transaksi.
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Konfirmasi penyewaan memerlukan transaksi database.'
            );
        }

        $sql = "UPDATE penyewaan
                SET
                    status_penyewaan = 'Dikonfirmasi',
                    id_petugas_konfirmasi = :id_petugas,
                    tanggal_konfirmasi = CURRENT_TIMESTAMP
                WHERE id_penyewaan = :id_penyewaan
                    AND status_penyewaan = 'Menunggu'";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_petugas',
            $idPetugas,
            PDO::PARAM_INT
        );

        $stmt->bindValue(
            ':id_penyewaan',
            $idPenyewaan,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->rowCount() === 1;
    }
        /**
     * Menolak pengajuan penyewaan
     * yang masih berstatus Menunggu.
     */
    public function tolakPengajuan(
        int $idPenyewaan
    ): bool {
        // Memastikan proses dilakukan dalam transaksi.
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penolakan penyewaan memerlukan transaksi database.'
            );
        }

        $sql = "UPDATE penyewaan
                SET
                    status_penyewaan = 'Ditolak'
                WHERE id_penyewaan = :id_penyewaan
                    AND status_penyewaan = 'Menunggu'";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_penyewaan',
            $idPenyewaan,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->rowCount() === 1;
    }
        /**
     * Mengunci dan mengambil detail penyewaan
     * sebelum melakukan konfirmasi.
     */
    public function lockDetailPenyewaan(
        int $idPenyewaan
    ): array {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penguncian detail memerlukan transaksi database.'
            );
        }

        $sql = "SELECT
                    id_detail_penyewaan,
                    id_peralatan,
                    jumlah
                FROM detail_penyewaan
                WHERE id_penyewaan = :id_penyewaan
                ORDER BY id_peralatan ASC
                FOR UPDATE";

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
     * Memeriksa apakah masih terdapat alokasi unit
     * selain Dikembalikan, Hilang, atau Dibatalkan.
     */
    public function hasAlokasiBelumSelesai(
        int $idPenyewaan
    ): bool {
        $sql = "SELECT 1
                FROM alokasi_unit au
                INNER JOIN detail_penyewaan dp
                    ON au.id_detail_penyewaan =
                        dp.id_detail_penyewaan
                WHERE dp.id_penyewaan = :id_penyewaan
                    AND au.status_alokasi NOT IN (
                        'Dikembalikan',
                        'Hilang',
                        'Dibatalkan'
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

    /**
     * Memeriksa apakah seluruh unit berstatus Dikembalikan
     * sudah memiliki pemeriksaan Setelah Pengembalian.
     */
    public function hasUnitDikembalikanBelumDiperiksa(
        int $idPenyewaan
    ): bool {
        $sql = "SELECT 1
                FROM alokasi_unit au
                INNER JOIN detail_penyewaan dp
                    ON au.id_detail_penyewaan =
                        dp.id_detail_penyewaan
                LEFT JOIN pemeriksaan pm
                    ON au.id_alokasi = pm.id_alokasi
                    AND pm.jenis_pemeriksaan =
                        'Setelah Pengembalian'
                WHERE dp.id_penyewaan = :id_penyewaan
                    AND au.status_alokasi = 'Dikembalikan'
                    AND pm.id_pemeriksaan IS NULL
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

    /**
     * Mengubah status penyewaan menjadi Selesai
     * hanya jika status saat ini adalah Dikembalikan.
     */
    public function selesaikanPenyewaan(
        int $idPenyewaan
    ): bool {
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penyelesaian penyewaan memerlukan transaksi database.'
            );
        }

        $sql = "UPDATE penyewaan
                SET status_penyewaan = 'Selesai'
                WHERE id_penyewaan = :id_penyewaan
                    AND status_penyewaan = 'Dikembalikan'";

        $stmt = $this->connection->prepare($sql);
        $stmt->bindValue(
            ':id_penyewaan',
            $idPenyewaan,
            PDO::PARAM_INT
        );
        $stmt->execute();

        return $stmt->rowCount() === 1;
    }
}