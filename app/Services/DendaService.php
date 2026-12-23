<?php

declare(strict_types=1);

require_once __DIR__
    . '/../Models/Denda.php';

require_once __DIR__
    . '/../Models/Pengguna.php';

class DendaService
{
    private PDO $connection;

    private Denda $dendaModel;

    private Pengguna $penggunaModel;

    /**
     * Inisialisasi koneksi database
     * dan Model yang diperlukan.
     */
    public function __construct(PDO $connection)
    {
        $this->connection = $connection;

        $this->dendaModel = new Denda(
            $connection
        );

        $this->penggunaModel = new Pengguna(
            $connection
        );
    }

    /**
     * Memastikan pengguna memiliki peran
     * yang sesuai dan akun masih aktif.
     */
    private function validasiPeran(
        int $idPengguna,
        string $namaPeran
    ): bool {
        if ($idPengguna <= 0) {
            return false;
        }

        $pengguna = $this->penggunaModel
            ->getDetailById(
                $idPengguna
            );

        if ($pengguna === null) {
            return false;
        }

        return
            $pengguna['nama_peran'] === $namaPeran

            && (int) $pengguna['status_aktif'] === 1;
    }

    /**
     * Membentuk respons kegagalan.
     */
    private function hasilGagal(
        string $message,
        array $errors = []
    ): array {
        return [
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ];
    }

    /**
     * Membentuk respons keberhasilan.
     */
    private function hasilBerhasil(
        string $message,
        ?int $idDenda = null
    ): array {
        return [
            'success' => true,
            'message' => $message,
            'errors' => [],
            'id_denda' => $idDenda
        ];
    }

    /**
     * Mengambil daftar kandidat pengajuan denda.
     */
    public function getKandidatDenda(): array
    {
        return $this->dendaModel
            ->getKandidatDenda();
    }

    /**
     * Mengambil informasi dasar pengajuan denda.
     */
    public function getDasarDenda(
        int $idDetailPengembalian
    ): ?array {
        if ($idDetailPengembalian <= 0) {
            return null;
        }

        return $this->dendaModel
            ->getDasarDenda(
                $idDetailPengembalian
            );
    }
    /**
     * Memvalidasi dan mengubah nominal
     * menjadi satuan terkecil untuk perhitungan.
     */
    private function nominalKeSen(
        string $nominal
    ): ?int {
        $nominal = trim($nominal);

        // Maksimal 10 digit bilangan bulat
        // dan 2 digit angka desimal.
        if (!preg_match(
            '/^[0-9]{1,10}(\.[0-9]{1,2})?$/D',
            $nominal
        )) {
            return null;
        }

        $bagian = explode('.', $nominal);

        $rupiah = (int) $bagian[0];

        $desimal = (int) str_pad(
            $bagian[1] ?? '',
            2,
            '0',
            STR_PAD_RIGHT
        );

        return ($rupiah * 100) + $desimal;
    }
    /**
     * Mengubah satuan terkecil menjadi
     * nominal dengan dua angka desimal.
     */
    private function formatNominal(
        int $nominalSen
    ): string {
        $rupiah = intdiv(
            $nominalSen,
            100
        );

        $desimal = $nominalSen % 100;

        return $rupiah . '.' . str_pad(
            (string) $desimal,
            2,
            '0',
            STR_PAD_LEFT
        );
    }
    /**
     * Menghitung nominal denda keterlambatan
     * berdasarkan jumlah hari dan tarif per hari.
     */
    public function hitungDendaKeterlambatan(
        int $jumlahHariTerlambat,
        string $tarifDendaPerHari
    ): ?string {
        // Memvalidasi jumlah hari keterlambatan.
        if ($jumlahHariTerlambat < 0) {
            return null;
        }

        // Memvalidasi tarif denda.
        $tarifSen = $this->nominalKeSen(
            $tarifDendaPerHari
        );

        if ($tarifSen === null) {
            return null;
        }

        // Tidak ada denda apabila tidak terlambat
        // atau tarif denda bernilai nol.
        if (
            $jumlahHariTerlambat === 0
            || $tarifSen === 0
        ) {
            return '0.00';
        }

        // Maksimal nilai DECIMAL(12,2)
        // dalam satuan terkecil.
        $maksimalSen = 999999999999;

        // Mencegah hasil melebihi kapasitas database.
        if (
            $jumlahHariTerlambat >
            intdiv($maksimalSen, $tarifSen)
        ) {
            return null;
        }

        $totalSen =
            $jumlahHariTerlambat * $tarifSen;

        return $this->formatNominal(
            $totalSen
        );
    }
    /**
     * Menentukan jenis denda yang dapat
     * diajukan berdasarkan detail pengembalian.
     */
    private function tentukanJenisDenda(
        array $dasar
    ): array {
        $jenisDenda = [];

        // Memastikan status transaksi masih
        // dapat ditindaklanjuti.
        if (!in_array(
            $dasar['status_penyewaan'],
            ['Aktif', 'Dikembalikan'],
            true
        )) {
            return [];
        }

        $idDetailPengembalian = (int)
            $dasar['id_detail_pengembalian'];

        $jumlahHariTerlambat = (int)
            $dasar['jumlah_hari_terlambat'];

        $tarifDenda = (string)
            $dasar['denda_per_hari'];

        // Memeriksa kelayakan denda keterlambatan.
        $nominal = $this->hitungDendaKeterlambatan(
            $jumlahHariTerlambat,
            $tarifDenda
        );

        if (
            $jumlahHariTerlambat > 0
            && $nominal !== null
            && $nominal !== '0.00'

            && !$this->dendaModel->dendaExists(
                $idDetailPengembalian,
                'Keterlambatan'
            )
        ) {
            $jenisDenda[] = 'Keterlambatan';
        }

        // Memeriksa kelayakan denda kerusakan.
        if (
            $dasar['status_pengembalian']
                === 'Dikembalikan'

            && $dasar['id_laporan_kerusakan']
                !== null

            && in_array(
                $dasar['status_laporan_kerusakan'],
                [
                    'Menunggu Verifikasi',
                    'Terverifikasi'
                ],
                true
            )

            && !$this->dendaModel->dendaExists(
                $idDetailPengembalian,
                'Kerusakan'
            )
        ) {
            $jenisDenda[] = 'Kerusakan';
        }

        // Memeriksa kelayakan denda kehilangan.
        if (
            $dasar['status_pengembalian']
                === 'Hilang'

            && $dasar['id_laporan_kehilangan']
                !== null

            && in_array(
                $dasar['status_laporan_kehilangan'],
                [
                    'Menunggu Verifikasi',
                    'Terverifikasi'
                ],
                true
            )

            && !$this->dendaModel->dendaExists(
                $idDetailPengembalian,
                'Kehilangan'
            )
        ) {
            $jenisDenda[] = 'Kehilangan';
        }

        return $jenisDenda;
    }
    /**
     * Mengambil pilihan jenis denda yang
     * tersedia untuk formulir pengajuan.
     */
    public function getJenisDendaTersedia(
        int $idDetailPengembalian
    ): array {
        if ($idDetailPengembalian <= 0) {
            return [];
        }

        $dasar = $this->dendaModel
            ->getDasarDenda(
                $idDetailPengembalian
            );

        if ($dasar === null) {
            return [];
        }

        return $this->tentukanJenisDenda(
            $dasar
        );
    }
    /**
     * Memvalidasi dan menyimpan usulan denda
     * yang diajukan oleh Petugas Gudang.
     */
    public function ajukanDenda(
        int $idDetailPengembalian,
        int $idPetugas,
        string $jenisDenda,
        string $nominalUsulan = '',
        ?string $deskripsi = null
    ): array {
        // Memvalidasi identitas detail pengembalian.
        if ($idDetailPengembalian <= 0) {
            return $this->hasilGagal(
                'Detail pengembalian tidak valid.'
            );
        }

        // Memastikan peran pengguna.
        if (!$this->validasiPeran(
            $idPetugas,
            'Petugas Gudang'
        )) {
            return $this->hasilGagal(
                'Anda tidak memiliki hak akses pengajuan denda.'
            );
        }

        // Memastikan tidak ada transaksi database lain.
        if ($this->connection->inTransaction()) {
            return $this->hasilGagal(
                'Proses pengajuan denda tidak dapat dijalankan.'
            );
        }

        $jenisDenda = trim($jenisDenda);
        $nominalUsulan = trim($nominalUsulan);
        $deskripsi = trim($deskripsi ?? '');

        $errors = [];

        // Memvalidasi jenis denda.
        if (!in_array(
            $jenisDenda,
            [
                'Keterlambatan',
                'Kerusakan',
                'Kehilangan'
            ],
            true
        )) {
            $errors['jenis_denda'] =
                'Silakan pilih jenis denda yang valid.';
        }

        // Memvalidasi deskripsi.
        if (mb_strlen($deskripsi) > 2000) {
            $errors['deskripsi'] =
                'Deskripsi maksimal 2000 karakter.';
        }

        // Memvalidasi nominal untuk kerusakan
        // dan kehilangan.
        if (in_array(
            $jenisDenda,
            ['Kerusakan', 'Kehilangan'],
            true
        )) {
            $nominalSen = $this->nominalKeSen(
                $nominalUsulan
            );

            if (
                $nominalSen === null
                || $nominalSen <= 0
            ) {
                $errors['nominal_usulan'] =
                    'Nominal usulan harus lebih dari nol '
                    . 'dan menggunakan format yang valid.';
            }
        }

        if (!empty($errors)) {
            return $this->hasilGagal(
                'Periksa kembali data pengajuan denda.',
                $errors
            );
        }

        try {
            // Mengambil informasi awal pengembalian.
            $dasar = $this->dendaModel
                ->getDasarDenda(
                    $idDetailPengembalian
                );

            if ($dasar === null) {
                return $this->hasilGagal(
                    'Detail pengembalian tidak ditemukan.'
                );
            }

            // Memulai transaksi database.
            $this->connection->beginTransaction();

            // Mengunci transaksi penyewaan.
            $penyewaan = $this->dendaModel
                ->lockPenyewaan(
                    (int) $dasar['id_penyewaan']
                );

            if ($penyewaan === null) {
                return $this->hasilGagal(
                    'Transaksi penyewaan tidak ditemukan.'
                );
            }

            // Mengunci detail pengembalian.
            $detail = $this->dendaModel
                ->lockDetailPengembalian(
                    $idDetailPengembalian
                );

            if ($detail === null) {
                return $this->hasilGagal(
                    'Detail pengembalian tidak ditemukan.'
                );
            }

            // Memeriksa kembali hak akses petugas.
            if (!$this->validasiPeran(
                $idPetugas,
                'Petugas Gudang'
            )) {
                return $this->hasilGagal(
                    'Hak akses pengajuan denda tidak valid.'
                );
            }

            // Mengambil kembali data setelah penguncian.
            $dasar = $this->dendaModel
                ->getDasarDenda(
                    $idDetailPengembalian
                );

            if ($dasar === null) {
                return $this->hasilGagal(
                    'Dasar pengajuan denda tidak ditemukan.'
                );
            }

            // Memastikan jenis denda masih dapat diajukan.
            $jenisTersedia = $this->tentukanJenisDenda(
                $dasar
            );

            if (!in_array(
                $jenisDenda,
                $jenisTersedia,
                true
            )) {
                return $this->hasilGagal(
                    'Jenis denda tidak tersedia atau '
                    . 'sudah pernah diajukan.'
                );
            }

            $jumlahHariTerlambat = null;
            $tarifDendaPerHari = null;

            // Menghitung otomatis denda keterlambatan.
            if ($jenisDenda === 'Keterlambatan') {
                $jumlahHariTerlambat = (int)
                    $dasar['jumlah_hari_terlambat'];

                $tarifDendaPerHari = (string)
                    $dasar['denda_per_hari'];

                $hasilPerhitungan =
                    $this->hitungDendaKeterlambatan(
                        $jumlahHariTerlambat,
                        $tarifDendaPerHari
                    );

                if (
                    $hasilPerhitungan === null
                    || $hasilPerhitungan === '0.00'
                ) {
                    return $this->hasilGagal(
                        'Perhitungan denda keterlambatan '
                        . 'tidak valid.'
                    );
                }

                $nominalUsulan = $hasilPerhitungan;

            } else {
                // Normalisasi nominal kerusakan
                // dan kehilangan.
                $nominalSen = $this->nominalKeSen(
                    $nominalUsulan
                );

                if (
                    $nominalSen === null
                    || $nominalSen <= 0
                ) {
                    return $this->hasilGagal(
                        'Nominal usulan denda tidak valid.'
                    );
                }

                $nominalUsulan = $this->formatNominal(
                    $nominalSen
                );
            }

            // Menyimpan usulan denda.
            $idDenda = $this->dendaModel
                ->createDenda(
                    $idDetailPengembalian,
                    $idPetugas,
                    $jenisDenda,
                    $jumlahHariTerlambat,
                    $tarifDendaPerHari,
                    $nominalUsulan,
                    $deskripsi === ''
                        ? null
                        : $deskripsi
                );

            if ($idDenda <= 0) {
                return $this->hasilGagal(
                    'Usulan denda gagal disimpan.'
                );
            }

            // Menyimpan perubahan secara permanen.
            $this->connection->commit();

            return $this->hasilBerhasil(
                'Usulan denda berhasil diajukan '
                . 'dan menunggu persetujuan Admin.',
                $idDenda
            );

        } catch (PDOException $e) {

            // Menangani pengajuan denda duplikat.
            if (
                (int) ($e->errorInfo[1] ?? 0)
                === 1062
            ) {
                return $this->hasilGagal(
                    'Jenis denda tersebut sudah diajukan.'
                );
            }

            error_log(
                'Gagal mengajukan denda: '
                . $e->getMessage()
            );

            return $this->hasilGagal(
                'Terjadi kesalahan saat menyimpan usulan denda.'
            );

        } catch (Throwable $e) {

            error_log(
                'Kesalahan pengajuan denda: '
                . $e->getMessage()
            );

            return $this->hasilGagal(
                'Pengajuan denda tidak dapat diproses.'
            );

        } finally {

            // Membatalkan transaksi apabila
            // proses tidak berhasil diselesaikan.
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
        }
    }
    /**
     * Memproses persetujuan, penyesuaian nominal,
     * atau pembebasan denda oleh Admin.
     */
    public function persetujuanDenda(
        int $idDenda,
        int $idAdmin,
        string $statusDenda,
        string $nominalDisetujui,
        ?string $catatanPersetujuan = null
    ): array {
        // Memvalidasi ID denda.
        if ($idDenda <= 0) {
            return $this->hasilGagal(
                'ID denda tidak valid.'
            );
        }

        // Memastikan pengguna merupakan Admin aktif.
        if (!$this->validasiPeran(
            $idAdmin,
            'Admin'
        )) {
            return $this->hasilGagal(
                'Anda tidak memiliki hak akses persetujuan denda.'
            );
        }

        // Memastikan transaksi database tersedia.
        if ($this->connection->inTransaction()) {
            return $this->hasilGagal(
                'Proses persetujuan denda tidak dapat dijalankan.'
            );
        }

        $statusDenda = trim($statusDenda);

        $nominalDisetujui = trim(
            $nominalDisetujui
        );

        $catatanPersetujuan = trim(
            $catatanPersetujuan ?? ''
        );

        $errors = [];

        // Memvalidasi keputusan Admin.
        if (!in_array(
            $statusDenda,
            ['Disetujui', 'Dibebaskan'],
            true
        )) {
            $errors['status_denda'] =
                'Silakan pilih keputusan yang valid.';
        }

        // Memvalidasi nominal yang disetujui.
        if ($statusDenda === 'Disetujui') {
            $nominalSen = $this->nominalKeSen(
                $nominalDisetujui
            );

            if (
                $nominalSen === null
                || $nominalSen <= 0
            ) {
                $errors['nominal_disetujui'] =
                    'Nominal yang disetujui harus lebih dari nol.';
            } else {
                $nominalDisetujui =
                    $this->formatNominal(
                        $nominalSen
                    );
            }
        }

        // Denda yang dibebaskan bernilai nol.
        if ($statusDenda === 'Dibebaskan') {
            $nominalDisetujui = '0.00';

            if ($catatanPersetujuan === '') {
                $errors['catatan_persetujuan'] =
                    'Alasan pembebasan denda wajib diisi.';
            }
        }

        // Memvalidasi panjang catatan.
        if (
            mb_strlen($catatanPersetujuan)
            > 2000
        ) {
            $errors['catatan_persetujuan'] =
                'Catatan persetujuan maksimal 2000 karakter.';
        }

        if (!empty($errors)) {
            return $this->hasilGagal(
                'Periksa kembali keputusan denda.',
                $errors
            );
        }

        try {
            // Mengambil informasi awal denda.
            $denda = $this->dendaModel
                ->getDetailById(
                    $idDenda
                );

            if ($denda === null) {
                return $this->hasilGagal(
                    'Data denda tidak ditemukan.'
                );
            }

            $idDetailPengembalian = (int)
                $denda['id_detail_pengembalian'];

            // Mengambil dasar pengajuan denda.
            $dasar = $this->dendaModel
                ->getDasarDenda(
                    $idDetailPengembalian
                );

            if ($dasar === null) {
                return $this->hasilGagal(
                    'Dasar pengajuan denda tidak ditemukan.'
                );
            }

            // Memulai transaksi database.
            $this->connection->beginTransaction();

            // Mengunci transaksi penyewaan.
            $penyewaan = $this->dendaModel
                ->lockPenyewaan(
                    (int) $dasar['id_penyewaan']
                );

            if (
                $penyewaan === null
                || !in_array(
                    $penyewaan['status_penyewaan'],
                    ['Aktif', 'Dikembalikan'],
                    true
                )
            ) {
                return $this->hasilGagal(
                    'Status transaksi tidak memungkinkan '
                    . 'persetujuan denda.'
                );
            }

            // Mengunci detail pengembalian.
            $detail = $this->dendaModel
                ->lockDetailPengembalian(
                    $idDetailPengembalian
                );

            if ($detail === null) {
                return $this->hasilGagal(
                    'Detail pengembalian tidak ditemukan.'
                );
            }

            // Mengunci data denda.
            $denda = $this->dendaModel
                ->lockDenda(
                    $idDenda
                );

            if ($denda === null) {
                return $this->hasilGagal(
                    'Data denda tidak ditemukan.'
                );
            }

            // Memastikan denda belum diproses.
            if (
                $denda['status_denda']
                !== 'Diusulkan'
            ) {
                return $this->hasilGagal(
                    'Usulan denda sudah diproses sebelumnya.'
                );
            }

            // Memeriksa kembali hak akses Admin.
            if (!$this->validasiPeran(
                $idAdmin,
                'Admin'
            )) {
                return $this->hasilGagal(
                    'Hak akses persetujuan denda tidak valid.'
                );
            }

            // Mengambil kembali dasar denda
            // setelah proses penguncian.
            $dasar = $this->dendaModel
                ->getDasarDenda(
                    $idDetailPengembalian
                );

            if ($dasar === null) {
                return $this->hasilGagal(
                    'Dasar pengajuan denda tidak ditemukan.'
                );
            }

            // Memeriksa verifikasi laporan sebelum
            // menyetujui denda kerusakan atau kehilangan.
            if ($statusDenda === 'Disetujui') {

                if (
                    $denda['jenis_denda']
                        === 'Kerusakan'

                    && $dasar['status_laporan_kerusakan']
                        !== 'Terverifikasi'
                ) {
                    return $this->hasilGagal(
                        'Laporan kerusakan harus '
                        . 'terverifikasi sebelum denda disetujui.'
                    );
                }

                if (
                    $denda['jenis_denda']
                        === 'Kehilangan'

                    && $dasar['status_laporan_kehilangan']
                        !== 'Terverifikasi'
                ) {
                    return $this->hasilGagal(
                        'Laporan kehilangan harus '
                        . 'terverifikasi sebelum denda disetujui.'
                    );
                }

                // Memastikan perubahan nominal
                // disertai catatan.
                $nominalAwal = $this->nominalKeSen(
                    (string) $denda['nominal_usulan']
                );

                $nominalAkhir = $this->nominalKeSen(
                    $nominalDisetujui
                );

                if (
                    $nominalAwal !== $nominalAkhir
                    && $catatanPersetujuan === ''
                ) {
                    return $this->hasilGagal(
                        'Penyesuaian nominal memerlukan catatan.',
                        [
                            'catatan_persetujuan' =>
                                'Alasan penyesuaian nominal wajib diisi.'
                        ]
                    );
                }
            }

            // Menyimpan keputusan Admin.
            $berhasil = $this->dendaModel
                ->persetujuanDenda(
                    $idDenda,
                    $idAdmin,
                    $statusDenda,
                    $nominalDisetujui,
                    $catatanPersetujuan === ''
                        ? null
                        : $catatanPersetujuan
                );

            if (!$berhasil) {
                return $this->hasilGagal(
                    'Keputusan denda gagal disimpan.'
                );
            }

            // Menyimpan perubahan secara permanen.
            $this->connection->commit();

            $pesan = $statusDenda === 'Disetujui'
                ? 'Denda berhasil disetujui.'
                : 'Denda berhasil dibebaskan.';

            return $this->hasilBerhasil(
                $pesan,
                $idDenda
            );

        } catch (Throwable $e) {

            error_log(
                'Gagal memproses persetujuan denda: '
                . $e->getMessage()
            );

            return $this->hasilGagal(
                'Terjadi kesalahan saat memproses keputusan denda.'
            );

        } finally {

            // Membatalkan transaksi apabila
            // keputusan gagal disimpan.
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
        }
    }
    /**
     * Mengambil daftar denda berdasarkan
     * pencarian, filter, dan petugas pengusul.
     */
    public function getDaftarDenda(
        string $keyword = '',
        ?string $status = null,
        ?string $jenisDenda = null,
        ?int $idPengusul = null
    ): array {
        $keyword = mb_substr(
            trim($keyword),
            0,
            150
        );

        // Memvalidasi filter status.
        if (!in_array(
            $status,
            [
                'Diusulkan',
                'Disetujui',
                'Dibebaskan'
            ],
            true
        )) {
            $status = null;
        }

        // Memvalidasi filter jenis denda.
        if (!in_array(
            $jenisDenda,
            [
                'Keterlambatan',
                'Kerusakan',
                'Kehilangan'
            ],
            true
        )) {
            $jenisDenda = null;
        }

        // Memvalidasi ID petugas pengusul.
        if (
            $idPengusul !== null
            && $idPengusul <= 0
        ) {
            return [];
        }

        return $this->dendaModel
            ->getDaftarDenda(
                $keyword,
                $status,
                $jenisDenda,
                $idPengusul
            );
    }
    /**
     * Mengambil informasi lengkap denda
     * beserta dasar pengajuannya.
     */
    public function getDetailDenda(
        int $idDenda,
        ?int $idPengusul = null
    ): ?array {
        if ($idDenda <= 0) {
            return null;
        }

        if (
            $idPengusul !== null
            && $idPengusul <= 0
        ) {
            return null;
        }

        // Mengambil informasi denda.
        $denda = $this->dendaModel
            ->getDetailById(
                $idDenda,
                $idPengusul
            );

        if ($denda === null) {
            return null;
        }

        // Mengambil informasi dasar pengajuan.
        $dasar = $this->dendaModel
            ->getDasarDenda(
                (int) $denda['id_detail_pengembalian']
            );

        if ($dasar === null) {
            return null;
        }

        return [
            'denda' => $denda,
            'dasar' => $dasar
        ];
    }
    /**
     * Mengambil statistik pengajuan denda.
     */
    public function getStatistik(
        ?int $idPengusul = null
    ): array {
        if (
            $idPengusul !== null
            && $idPengusul <= 0
        ) {
            return [
                'total_denda' => 0,
                'total_diusulkan' => 0,
                'total_disetujui' => 0,
                'total_dibebaskan' => 0
            ];
        }

        return $this->dendaModel
            ->getStatistik(
                $idPengusul
            );
    }
    /**
     * Mengambil total nominal denda
     * yang telah disetujui Admin.
     */
    public function getTotalTagihanDenda(
        int $idPenyewaan
    ): string {
        if ($idPenyewaan <= 0) {
            return '0.00';
        }

        return $this->dendaModel
            ->getTotalTagihanDenda(
                $idPenyewaan
            );
    }
}