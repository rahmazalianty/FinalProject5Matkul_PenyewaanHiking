<?php

declare(strict_types=1);

class Pembayaran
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
     * Menyimpan pembayaran baru dengan
     * status Menunggu Verifikasi.
     */
    public function createPembayaran(
        int $idPenyewaan,
        int $idPengunggah,
        string $jenisPembayaran,
        string $jumlahPembayaran,
        string $namaPengirim,
        ?string $bankPengirim,
        string $lokasiBuktiTransfer,
        string $tanggalTransfer
    ): int {
        $sql = "INSERT INTO pembayaran (
                    id_penyewaan,
                    id_pengunggah,
                    jenis_pembayaran,
                    jumlah_pembayaran,
                    nama_pengirim,
                    bank_pengirim,
                    lokasi_bukti_transfer,
                    status_pembayaran,
                    tanggal_transfer
                ) VALUES (
                    :id_penyewaan,
                    :id_pengunggah,
                    :jenis_pembayaran,
                    :jumlah_pembayaran,
                    :nama_pengirim,
                    :bank_pengirim,
                    :lokasi_bukti_transfer,
                    'Menunggu Verifikasi',
                    :tanggal_transfer
                )";

        $stmt = $this->connection->prepare($sql);

        $berhasil = $stmt->execute([
            'id_penyewaan' => $idPenyewaan,
            'id_pengunggah' => $idPengunggah,
            'jenis_pembayaran' => $jenisPembayaran,
            'jumlah_pembayaran' => $jumlahPembayaran,
            'nama_pengirim' => $namaPengirim,
            'bank_pengirim' => $bankPengirim,
            'lokasi_bukti_transfer' => $lokasiBuktiTransfer,
            'tanggal_transfer' => $tanggalTransfer
        ]);

        if (!$berhasil) {
            throw new RuntimeException(
                'Data pembayaran gagal disimpan.'
            );
        }

        return (int) $this->connection->lastInsertId();
    }
        /**
     * Mengambil riwayat pembayaran
     * berdasarkan ID penyewaan.
     */
    public function getByPenyewaan(
        int $idPenyewaan,
        ?string $jenisPembayaran = null
    ): array {
        $sql = "SELECT
                    p.id_pembayaran,
                    p.id_penyewaan,
                    p.id_pengunggah,
                    p.id_petugas_verifikasi,
                    p.jenis_pembayaran,
                    p.jumlah_pembayaran,
                    p.nama_pengirim,
                    p.bank_pengirim,
                    p.lokasi_bukti_transfer,
                    p.status_pembayaran,
                    p.tanggal_transfer,
                    p.tanggal_pengunggahan,
                    p.tanggal_verifikasi,
                    p.catatan_verifikasi,
                    pengunggah.nama_lengkap
                        AS nama_pengunggah,
                    petugas.nama_lengkap
                        AS nama_petugas_verifikasi
                FROM pembayaran p
                INNER JOIN pengguna pengunggah
                    ON p.id_pengunggah =
                        pengunggah.id_pengguna
                LEFT JOIN pengguna petugas
                    ON p.id_petugas_verifikasi =
                        petugas.id_pengguna
                WHERE p.id_penyewaan = :id_penyewaan";

        $params = [
            'id_penyewaan' => $idPenyewaan
        ];

        // Filter berdasarkan jenis pembayaran.
        if ($jenisPembayaran !== null) {
            $sql .= " AND p.jenis_pembayaran =
                        :jenis_pembayaran";

            $params['jenis_pembayaran'] =
                $jenisPembayaran;
        }

        $sql .= " ORDER BY
                    p.tanggal_pengunggahan DESC,
                    p.id_pembayaran DESC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
        /**
     * Mengambil detail pembayaran berdasarkan ID.
     * Dapat dibatasi berdasarkan pemilik penyewaan.
     */
    public function getDetailById(
        int $idPembayaran,
        ?int $idPelanggan = null
    ): ?array {
        $sql = "SELECT
                    p.id_pembayaran,
                    p.id_penyewaan,
                    p.id_pengunggah,
                    p.id_petugas_verifikasi,
                    p.jenis_pembayaran,
                    p.jumlah_pembayaran,
                    p.nama_pengirim,
                    p.bank_pengirim,
                    p.lokasi_bukti_transfer,
                    p.status_pembayaran,
                    p.tanggal_transfer,
                    p.tanggal_pengunggahan,
                    p.tanggal_verifikasi,
                    p.catatan_verifikasi,
                    s.kode_penyewaan,
                    s.id_pelanggan,
                    s.status_penyewaan,
                    pelanggan.nama_lengkap
                        AS nama_pelanggan,
                    pengunggah.nama_lengkap
                        AS nama_pengunggah,
                    petugas.nama_lengkap
                        AS nama_petugas_verifikasi
                FROM pembayaran p
                INNER JOIN penyewaan s
                    ON p.id_penyewaan = s.id_penyewaan
                INNER JOIN pengguna pelanggan
                    ON s.id_pelanggan =
                        pelanggan.id_pengguna
                INNER JOIN pengguna pengunggah
                    ON p.id_pengunggah =
                        pengunggah.id_pengguna
                LEFT JOIN pengguna petugas
                    ON p.id_petugas_verifikasi =
                        petugas.id_pengguna
                WHERE p.id_pembayaran = :id_pembayaran";

        $params = [
            'id_pembayaran' => $idPembayaran
        ];

        // Membatasi akses berdasarkan pemilik transaksi.
        if ($idPelanggan !== null) {
            $sql .= " AND s.id_pelanggan = :id_pelanggan";

            $params['id_pelanggan'] = $idPelanggan;
        }

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        $pembayaran = $stmt->fetch(PDO::FETCH_ASSOC);

        return $pembayaran !== false
            ? $pembayaran
            : null;
    }
        /**
     * Memeriksa pembayaran yang masih menunggu
     * verifikasi atau sudah terverifikasi.
     */
    public function getPembayaranAktif(
        int $idPenyewaan,
        string $jenisPembayaran = 'Sewa',
        bool $kunci = false
    ): ?array {
        $sql = "SELECT
                    id_pembayaran,
                    id_penyewaan,
                    jenis_pembayaran,
                    jumlah_pembayaran,
                    status_pembayaran,
                    tanggal_pengunggahan
                FROM pembayaran
                WHERE id_penyewaan = :id_penyewaan
                    AND jenis_pembayaran = :jenis_pembayaran
                    AND status_pembayaran IN (
                        'Menunggu Verifikasi',
                        'Terverifikasi'
                    )
                ORDER BY
                    CASE
                        WHEN status_pembayaran = 'Terverifikasi'
                        THEN 0
                        ELSE 1
                    END ASC,
                    id_pembayaran DESC
                LIMIT 1";

        // Penguncian tambahan saat proses penyimpanan.
        if ($kunci) {
            if (!$this->connection->inTransaction()) {
                throw new LogicException(
                    'Penguncian pembayaran memerlukan transaksi database.'
                );
            }

            $sql .= " FOR UPDATE";
        }

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_penyewaan' => $idPenyewaan,
            'jenis_pembayaran' => $jenisPembayaran
        ]);

        $pembayaran = $stmt->fetch(PDO::FETCH_ASSOC);

        return $pembayaran !== false
            ? $pembayaran
            : null;
    }
        /**
     * Menghitung total tagihan sewa berdasarkan
     * harga dan jumlah pada detail penyewaan.
     */
    public function getTotalTagihanSewa(
        int $idPenyewaan
    ): string {
        $sql = "SELECT
                    COALESCE(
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
                        0.00
                    ) AS total_tagihan
                FROM detail_penyewaan dp
                INNER JOIN penyewaan p
                    ON dp.id_penyewaan = p.id_penyewaan
                WHERE dp.id_penyewaan = :id_penyewaan";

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
     * Mengambil daftar pembayaran penyewaan
     * berdasarkan pencarian dan status pembayaran.
     */
    public function getDaftarVerifikasi(
        string $keyword = '',
        ?string $status = null
    ): array {
        $sql = "SELECT
                    p.id_pembayaran,
                    p.id_penyewaan,
                    p.id_pengunggah,
                    p.id_petugas_verifikasi,
                    p.jenis_pembayaran,
                    p.jumlah_pembayaran,
                    p.nama_pengirim,
                    p.bank_pengirim,
                    p.status_pembayaran,
                    p.tanggal_transfer,
                    p.tanggal_pengunggahan,
                    p.tanggal_verifikasi,
                    s.kode_penyewaan,
                    s.status_penyewaan,
                    pelanggan.nama_lengkap
                        AS nama_pelanggan,
                    petugas.nama_lengkap
                        AS nama_petugas_verifikasi
                FROM pembayaran p
                INNER JOIN penyewaan s
                    ON p.id_penyewaan = s.id_penyewaan
                INNER JOIN pengguna pelanggan
                    ON s.id_pelanggan = pelanggan.id_pengguna
                LEFT JOIN pengguna petugas
                    ON p.id_petugas_verifikasi =
                        petugas.id_pengguna
                WHERE p.jenis_pembayaran IN (
                    'Sewa',
                    'Denda'
                )";

        $params = [];

        // Pencarian berdasarkan kode penyewaan,
        // nama pelanggan, atau nama pengirim.
        if ($keyword !== '') {
            $sql .= " AND (
                        s.kode_penyewaan LIKE :keyword_kode
                        OR pelanggan.nama_lengkap
                            LIKE :keyword_pelanggan
                        OR p.nama_pengirim
                            LIKE :keyword_pengirim
                    )";

            $params['keyword_kode'] =
                '%' . $keyword . '%';

            $params['keyword_pelanggan'] =
                '%' . $keyword . '%';

            $params['keyword_pengirim'] =
                '%' . $keyword . '%';
        }

        // Filter berdasarkan status pembayaran.
        if ($status !== null) {
            $sql .= " AND p.status_pembayaran = :status";

            $params['status'] = $status;
        }

        // Mendahulukan pembayaran yang belum diverifikasi.
        $sql .= " ORDER BY
                    CASE
                        WHEN p.status_pembayaran =
                            'Menunggu Verifikasi'
                        THEN 0
                        ELSE 1
                    END ASC,
                    p.tanggal_pengunggahan DESC,
                    p.id_pembayaran DESC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
        /**
     * Mengambil statistik pembayaran sewa
     * untuk halaman verifikasi pembayaran.
     */
    public function getStatistikVerifikasi(): array
    {
        $sql = "SELECT
                    COUNT(*) AS total_pembayaran,

                    COALESCE(
                        SUM(
                            CASE
                                WHEN status_pembayaran =
                                    'Menunggu Verifikasi'
                                THEN 1
                                ELSE 0
                            END
                        ),
                        0
                    ) AS total_menunggu,

                    COALESCE(
                        SUM(
                            CASE
                                WHEN status_pembayaran =
                                    'Terverifikasi'
                                THEN 1
                                ELSE 0
                            END
                        ),
                        0
                    ) AS total_terverifikasi,

                    COALESCE(
                        SUM(
                            CASE
                                WHEN status_pembayaran =
                                    'Ditolak'
                                THEN 1
                                ELSE 0
                            END
                        ),
                        0
                    ) AS total_ditolak

                FROM pembayaran
                WHERE jenis_pembayaran IN (
                    'Sewa',
                    'Denda'
                )";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute();

        $statistik = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_pembayaran' =>
                (int) ($statistik['total_pembayaran'] ?? 0),

            'total_menunggu' =>
                (int) ($statistik['total_menunggu'] ?? 0),

            'total_terverifikasi' =>
                (int) ($statistik['total_terverifikasi'] ?? 0),

            'total_ditolak' =>
                (int) ($statistik['total_ditolak'] ?? 0)
        ];
    }
        /**
     * Mengunci data pembayaran selama transaksi
     * untuk mencegah verifikasi secara bersamaan.
     */
    public function lockPembayaran(
        int $idPembayaran
    ): ?array {
        // Memastikan transaksi database sudah dimulai.
        if (!$this->connection->inTransaction()) {
            throw new LogicException(
                'Penguncian pembayaran memerlukan transaksi database.'
            );
        }

        $sql = "SELECT
                    id_pembayaran,
                    id_penyewaan,
                    id_pengunggah,
                    id_petugas_verifikasi,
                    jenis_pembayaran,
                    jumlah_pembayaran,
                    lokasi_bukti_transfer,
                    status_pembayaran,
                    tanggal_transfer,
                    tanggal_pengunggahan,
                    tanggal_verifikasi,
                    catatan_verifikasi
                FROM pembayaran
                WHERE id_pembayaran = :id_pembayaran
                FOR UPDATE";

        $stmt = $this->connection->prepare($sql);

        $stmt->bindValue(
            ':id_pembayaran',
            $idPembayaran,
            PDO::PARAM_INT
        );

        $stmt->execute();

        $pembayaran = $stmt->fetch(PDO::FETCH_ASSOC);

        return $pembayaran !== false
            ? $pembayaran
            : null;
    }
    /**
     * Menyimpan keputusan verifikasi pembayaran
     * oleh Petugas Administrasi.
     */
    public function updateVerifikasi(
        int $idPembayaran,
        int $idPetugas,
        string $statusPembayaran,
        ?string $catatanVerifikasi = null
    ): bool {
        // Memastikan status keputusan valid.
        if (
            !in_array(
                $statusPembayaran,
                ['Terverifikasi', 'Ditolak'],
                true
            )
        ) {
            return false;
        }

        $sql = "UPDATE pembayaran
                SET
                    status_pembayaran = :status_pembayaran,
                    id_petugas_verifikasi = :id_petugas,
                    tanggal_verifikasi = CURRENT_TIMESTAMP,
                    catatan_verifikasi = :catatan_verifikasi
                WHERE id_pembayaran = :id_pembayaran
                    AND jenis_pembayaran IN (
                        'Sewa',
                        'Denda'
                    )
                    AND status_pembayaran =
                        'Menunggu Verifikasi'";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'status_pembayaran' => $statusPembayaran,
            'id_petugas' => $idPetugas,
            'catatan_verifikasi' => $catatanVerifikasi,
            'id_pembayaran' => $idPembayaran
        ]);

        return $stmt->rowCount() === 1;
    }
    /**
     * Menghitung total pembayaran yang sudah
     * terverifikasi berdasarkan jenis pembayaran.
     */
    public function getTotalPembayaranTerverifikasi(
        int $idPenyewaan,
        string $jenisPembayaran
    ): string {
        $sql = "SELECT
                    COALESCE(
                        SUM(jumlah_pembayaran),
                        0.00
                    ) AS total_pembayaran

                FROM pembayaran

                WHERE id_penyewaan = :id_penyewaan

                    AND jenis_pembayaran =
                        :jenis_pembayaran

                    AND status_pembayaran =
                        'Terverifikasi'";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_penyewaan' => $idPenyewaan,

            'jenis_pembayaran' => $jenisPembayaran
        ]);

        return (string) $stmt->fetchColumn();
    }
    /**
     * Mengambil pembayaran yang masih
     * menunggu proses verifikasi.
     */
    public function getPembayaranMenunggu(
        int $idPenyewaan,
        string $jenisPembayaran,
        bool $kunci = false
    ): ?array {
        $sql = "SELECT
                    id_pembayaran,
                    id_penyewaan,
                    jenis_pembayaran,
                    jumlah_pembayaran,
                    status_pembayaran,
                    tanggal_pengunggahan

                FROM pembayaran

                WHERE id_penyewaan = :id_penyewaan

                    AND jenis_pembayaran =
                        :jenis_pembayaran

                    AND status_pembayaran =
                        'Menunggu Verifikasi'

                ORDER BY id_pembayaran DESC

                LIMIT 1";

        // Penguncian jika diperlukan dalam transaksi.
        if ($kunci) {

            if (!$this->connection->inTransaction()) {
                throw new LogicException(
                    'Penguncian memerlukan transaksi database.'
                );
            }

            $sql .= " FOR UPDATE";
        }

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id_penyewaan' => $idPenyewaan,

            'jenis_pembayaran' => $jenisPembayaran
        ]);

        $pembayaran = $stmt->fetch(PDO::FETCH_ASSOC);

        return $pembayaran !== false
            ? $pembayaran
            : null;
    }
}