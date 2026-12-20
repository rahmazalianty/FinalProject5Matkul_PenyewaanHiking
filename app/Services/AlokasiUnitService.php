<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/AlokasiUnit.php';
require_once __DIR__ . '/../Models/Penyewaan.php';
require_once __DIR__ . '/../Models/Pembayaran.php';
require_once __DIR__ . '/../Models/Pengguna.php';
require_once __DIR__ . '/../Models/Ketersediaan.php';
require_once __DIR__ . '/KetersediaanService.php';

class AlokasiUnitService
{
    private PDO $connection;

    private AlokasiUnit $alokasiModel;

    private Penyewaan $penyewaanModel;

    private Pembayaran $pembayaranModel;

    private Pengguna $penggunaModel;

    private Ketersediaan $ketersediaanModel;

    private KetersediaanService $ketersediaanService;

    /**
     * Inisialisasi Model dan Service
     * yang diperlukan untuk alokasi unit.
     */
    public function __construct(PDO $connection)
    {
        $this->connection = $connection;

        $this->alokasiModel = new AlokasiUnit(
            $connection
        );

        $this->penyewaanModel = new Penyewaan(
            $connection
        );

        $this->pembayaranModel = new Pembayaran(
            $connection
        );

        $this->penggunaModel = new Pengguna(
            $connection
        );

        $this->ketersediaanModel = new Ketersediaan(
            $connection
        );

        $this->ketersediaanService =
            new KetersediaanService(
                $connection
            );
    }
        /**
     * Mengambil daftar penyewaan yang dapat
     * diproses untuk alokasi unit inventaris.
     */
    public function getDaftarPenyewaan(
        string $keyword = ''
    ): array {
        // Normalisasi parameter pencarian.
        $keyword = mb_substr(
            trim($keyword),
            0,
            150
        );

        // Mengambil daftar penyewaan.
        $daftarPenyewaan = $this->alokasiModel
            ->getDaftarPenyewaan(
                $keyword
            );

        // Menghitung progres alokasi setiap penyewaan.
        foreach ($daftarPenyewaan as &$item) {

            $totalUnit = (int) $item['total_unit'];

            $totalDialokasikan = (int) (
                $item['total_dialokasikan']
            );

            // Menghitung jumlah unit yang belum dialokasikan.
            $item['sisa_unit'] = max(
                0,
                $totalUnit - $totalDialokasikan
            );

            // Menentukan keterangan progres alokasi.
            if ($totalUnit <= 0) {
                $item['progres_alokasi'] =
                    'Data Tidak Valid';

            } elseif ($totalDialokasikan > $totalUnit) {
                $item['progres_alokasi'] =
                    'Data Tidak Valid';

            } elseif ($totalDialokasikan === 0) {
                $item['progres_alokasi'] =
                    'Belum Dialokasikan';

            } elseif ($totalDialokasikan < $totalUnit) {
                $item['progres_alokasi'] =
                    'Alokasi Sebagian';

            } else {
                $item['progres_alokasi'] =
                    'Alokasi Lengkap';
            }
        }

        unset($item);

        return $daftarPenyewaan;
    }
        /**
     * Mengambil detail penyewaan, informasi alokasi,
     * dan kandidat unit inventaris yang tersedia.
     */
    public function getDetailAlokasi(
        int $idPenyewaan
    ): ?array {
        // Memvalidasi ID penyewaan.
        if ($idPenyewaan <= 0) {
            return null;
        }

        // Mengambil informasi penyewaan.
        $penyewaan = $this->penyewaanModel
            ->getDetailById(
                $idPenyewaan
            );

        // Memastikan penyewaan sudah dikonfirmasi.
        if (
            $penyewaan === null
            || $penyewaan['status_penyewaan']
                !== 'Dikonfirmasi'
        ) {
            return null;
        }

        // Memastikan periode penyewaan belum berakhir.
        if (
            $penyewaan['tanggal_selesai']
                < date('Y-m-d')
        ) {
            return null;
        }

        // Memeriksa status pembayaran sewa.
        $pembayaran = $this->pembayaranModel
            ->getPembayaranAktif(
                $idPenyewaan,
                'Sewa'
            );

        if (
            $pembayaran === null
            || $pembayaran['status_pembayaran']
                !== 'Terverifikasi'
        ) {
            return null;
        }

        // Mengambil rincian peralatan yang disewa.
        $detailPeralatan = $this->alokasiModel
            ->getDetailPenyewaan(
                $idPenyewaan
            );

        // Mengambil daftar unit yang telah dialokasikan.
        $daftarAlokasi = $this->alokasiModel
            ->getAlokasiByPenyewaan(
                $idPenyewaan
            );

        $totalUnit = 0;
        $totalDialokasikan = 0;
        $totalSisa = 0;
        $dataValid = !empty($detailPeralatan);

        // Menyiapkan pilihan unit untuk setiap peralatan.
        foreach ($detailPeralatan as &$item) {

            $jumlah = (int) $item['jumlah'];

            $jumlahDialokasikan = (int) (
                $item['jumlah_dialokasikan']
            );

            // Memeriksa konsistensi data alokasi.
            if (
                $jumlah <= 0
                || $jumlahDialokasikan > $jumlah
            ) {
                $dataValid = false;
            }

            $sisaUnit = max(
                0,
                $jumlah - $jumlahDialokasikan
            );

            $item['sisa_unit'] = $sisaUnit;

            $item['unit_tersedia'] = [];

            // Mengambil kandidat unit apabila
            // masih terdapat kebutuhan alokasi.
            if ($sisaUnit > 0) {
                $item['unit_tersedia'] =
                    $this->alokasiModel
                        ->getUnitTersedia(
                            (int) $item['id_peralatan'],
                            (int) $item['id_detail_penyewaan'],
                            $penyewaan['tanggal_mulai'],
                            $penyewaan['tanggal_selesai']
                        );
            }

            $totalUnit += $jumlah;

            $totalDialokasikan +=
                $jumlahDialokasikan;

            $totalSisa += $sisaUnit;
        }

        unset($item);

        return [
            'penyewaan' => $penyewaan,

            'pembayaran' => $pembayaran,

            'detail_peralatan' => $detailPeralatan,

            'daftar_alokasi' => $daftarAlokasi,

            'total_unit' => $totalUnit,

            'total_dialokasikan' => $totalDialokasikan,

            'total_sisa' => $totalSisa,

            'boleh_alokasi' =>
                $dataValid && $totalSisa > 0
        ];
    }
        /**
     * Memastikan petugas yang melakukan alokasi
     * merupakan Petugas Gudang yang aktif.
     */
    private function validasiPetugas(
        int $idPetugas
    ): bool {
        // Memvalidasi ID petugas.
        if ($idPetugas <= 0) {
            return false;
        }

        // Mengambil informasi pengguna.
        $petugas = $this->penggunaModel
            ->getDetailById(
                $idPetugas
            );

        // Memastikan petugas ditemukan.
        if ($petugas === null) {
            return false;
        }

        // Memastikan akun aktif dan memiliki
        // peran sebagai Petugas Gudang.
        return
            $petugas['nama_peran'] === 'Petugas Gudang'
            && (int) $petugas['status_aktif'] === 1;
    }
        /**
     * Memvalidasi pilihan unit inventaris
     * berdasarkan rincian penyewaan.
     */
    private function validasiPilihanUnit(
        array $pilihanUnit,
        array $detailPeralatan,
        string $tanggalMulai,
        string $tanggalSelesai
    ): array {
        $errors = [];

        $pilihanValid = [];

        $unitDipilih = [];

        $detailById = [];

        // Mengelompokkan detail berdasarkan ID.
        foreach ($detailPeralatan as $detail) {

            $idDetail = (int) (
                $detail['id_detail_penyewaan']
            );

            $detailById[$idDetail] = $detail;
        }

        // Memvalidasi pilihan unit pada setiap detail.
        foreach ($pilihanUnit as $idDetail => $daftarUnit) {

            // Memeriksa ID detail penyewaan.
            $idDetailValid = filter_var(
                $idDetail,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 2147483647
                    ]
                ]
            );

            if (
                $idDetailValid === false
                || !isset($detailById[$idDetailValid])
            ) {
                $errors['pilihan_unit'] =
                    'Detail penyewaan tidak valid.';

                continue;
            }

            $idDetail = $idDetailValid;

            $detail = $detailById[$idDetail];

            $keyError = 'unit_' . $idDetail;

            // Memastikan pilihan berbentuk array.
            if (!is_array($daftarUnit)) {
                $errors[$keyError] =
                    'Format pilihan unit tidak valid.';

                continue;
            }

            if (empty($daftarUnit)) {
                continue;
            }

            // Menghitung kebutuhan unit yang tersisa.
            $sisaUnit = max(
                0,
                (int) $detail['jumlah']
                    - (int) $detail['jumlah_dialokasikan']
            );

            // Mencegah alokasi melebihi kebutuhan.
            if (count($daftarUnit) > $sisaUnit) {
                $errors[$keyError] =
                    'Jumlah unit yang dipilih melebihi '
                    . 'kebutuhan penyewaan.';

                continue;
            }

            // Mengambil kandidat unit terbaru.
            $unitTersedia = $this->alokasiModel
                ->getUnitTersedia(
                    (int) $detail['id_peralatan'],
                    $idDetail,
                    $tanggalMulai,
                    $tanggalSelesai
                );

            $idUnitTersedia = array_map(
                'intval',
                array_column(
                    $unitTersedia,
                    'id_unit'
                )
            );

            // Memeriksa setiap unit pilihan.
            foreach ($daftarUnit as $inputUnit) {

                if (
                    !is_string($inputUnit)
                    && !is_int($inputUnit)
                ) {
                    $errors[$keyError] =
                        'ID unit inventaris tidak valid.';

                    continue;
                }

                $idUnit = filter_var(
                    $inputUnit,
                    FILTER_VALIDATE_INT,
                    [
                        'options' => [
                            'min_range' => 1,
                            'max_range' => 2147483647
                        ]
                    ]
                );

                if ($idUnit === false) {
                    $errors[$keyError] =
                        'ID unit inventaris tidak valid.';

                    continue;
                }

                // Mencegah pemilihan unit yang sama.
                if (isset($unitDipilih[$idUnit])) {
                    $errors[$keyError] =
                        'Unit inventaris tidak boleh '
                        . 'dipilih lebih dari satu kali.';

                    continue;
                }

                // Memastikan unit masih tersedia.
                if (
                    !in_array(
                        $idUnit,
                        $idUnitTersedia,
                        true
                    )
                ) {
                    $errors[$keyError] =
                        'Terdapat unit yang tidak tersedia '
                        . 'atau tidak sesuai dengan peralatan.';

                    continue;
                }

                $unitDipilih[$idUnit] = true;

                // Menyiapkan data alokasi yang valid.
                $pilihanValid[] = [
                    'id_detail_penyewaan' => $idDetail,
                    'id_peralatan' =>
                        (int) $detail['id_peralatan'],
                    'id_unit' => $idUnit
                ];
            }
        }

        // Memastikan minimal satu unit dipilih.
        if (
            empty($pilihanValid)
            && empty($errors)
        ) {
            $errors['pilihan_unit'] =
                'Pilih minimal satu unit inventaris.';
        }

        return [
            'errors' => $errors,
            'pilihan' => $pilihanValid
        ];
    }
        /**
     * Memproses penyimpanan alokasi unit inventaris
     * oleh Petugas Gudang.
     */
    public function alokasikanUnit(
        int $idPenyewaan,
        int $idPetugas,
        array $pilihanUnit
    ): array {
        // Memvalidasi ID penyewaan.
        if ($idPenyewaan <= 0) {
            return [
                'success' => false,
                'message' => 'ID penyewaan tidak valid.',
                'errors' => []
            ];
        }

        // Memastikan Service mengelola transaksinya sendiri.
        if ($this->connection->inTransaction()) {
            return [
                'success' => false,
                'message' =>
                    'Proses alokasi tidak dapat dijalankan.',
                'errors' => []
            ];
        }

        try {
            // Memvalidasi identitas dan peran petugas.
            if (!$this->validasiPetugas($idPetugas)) {
                throw new DomainException(
                    'Petugas tidak memiliki hak alokasi unit.'
                );
            }

            // Memulai transaksi database.
            $this->connection->beginTransaction();

            // Mengunci data penyewaan.
            $penyewaan = $this->penyewaanModel
                ->lockPenyewaan(
                    $idPenyewaan
                );

            // Memastikan data penyewaan ditemukan.
            if ($penyewaan === null) {
                throw new DomainException(
                    'Penyewaan tidak ditemukan.'
                );
            }

            // Memastikan penyewaan telah dikonfirmasi.
            if (
                $penyewaan['status_penyewaan']
                    !== 'Dikonfirmasi'
            ) {
                throw new DomainException(
                    'Status penyewaan tidak memungkinkan '
                    . 'proses alokasi unit.'
                );
            }

            // Memastikan periode belum berakhir.
            if (
                $penyewaan['tanggal_selesai']
                    < date('Y-m-d')
            ) {
                throw new DomainException(
                    'Periode penyewaan telah berakhir.'
                );
            }

            // Memeriksa dan mengunci pembayaran sewa.
            $pembayaran = $this->pembayaranModel
                ->getPembayaranAktif(
                    $idPenyewaan,
                    'Sewa',
                    true
                );

            if (
                $pembayaran === null
                || $pembayaran['status_pembayaran']
                    !== 'Terverifikasi'
            ) {
                throw new DomainException(
                    'Pembayaran penyewaan belum terverifikasi.'
                );
            }

            // Mengunci detail penyewaan.
            $detailTerkunci = $this->penyewaanModel
                ->lockDetailPenyewaan(
                    $idPenyewaan
                );

            if (empty($detailTerkunci)) {
                throw new DomainException(
                    'Detail penyewaan tidak ditemukan.'
                );
            }

            // Mengambil ID seluruh jenis peralatan.
            $daftarIdPeralatan = array_unique(
                array_map(
                    'intval',
                    array_column(
                        $detailTerkunci,
                        'id_peralatan'
                    )
                )
            );

            // Menyeragamkan urutan penguncian
            // untuk mengurangi risiko deadlock.
            sort(
                $daftarIdPeralatan,
                SORT_NUMERIC
            );

            // Mengunci setiap jenis peralatan.
            foreach ($daftarIdPeralatan as $idPeralatan) {

                $terkunci = $this->ketersediaanModel
                    ->lockPeralatan(
                        $idPeralatan
                    );

                if (!$terkunci) {
                    throw new DomainException(
                        'Data peralatan tidak ditemukan.'
                    );
                }
            }

            // Mengambil kembali rincian penyewaan
            // setelah seluruh peralatan dikunci.
            $detailPeralatan = $this->alokasiModel
                ->getDetailPenyewaan(
                    $idPenyewaan
                );

            if (empty($detailPeralatan)) {
                throw new DomainException(
                    'Detail penyewaan tidak ditemukan.'
                );
            }

            // Memeriksa konsistensi jumlah alokasi.
            foreach ($detailPeralatan as $detail) {

                if (
                    (int) $detail['jumlah'] <= 0
                    || (int) $detail['jumlah_dialokasikan']
                        > (int) $detail['jumlah']
                ) {
                    throw new DomainException(
                        'Data jumlah alokasi tidak valid.'
                    );
                }
            }

            // Memvalidasi pilihan unit terbaru.
            $validasi = $this->validasiPilihanUnit(
                $pilihanUnit,
                $detailPeralatan,
                $penyewaan['tanggal_mulai'],
                $penyewaan['tanggal_selesai']
            );

            if (!empty($validasi['errors'])) {

                $this->connection->rollBack();

                return [
                    'success' => false,
                    'message' =>
                        'Periksa kembali pilihan unit inventaris.',
                    'errors' => $validasi['errors']
                ];
            }

            $pilihanValid = $validasi['pilihan'];

            $peralatanDiperiksa = [];

            // Menyimpan seluruh pilihan unit
            // sementara dalam transaksi database.
            foreach ($pilihanValid as $item) {

                $berhasil = $this->alokasiModel
                    ->createAlokasi(
                        $item['id_detail_penyewaan'],
                        $item['id_unit'],
                        $idPetugas
                    );

                if (!$berhasil) {
                    throw new RuntimeException(
                        'Gagal menyimpan alokasi unit inventaris.'
                    );
                }

                $peralatanDiperiksa[
                    $item['id_peralatan']
                ] = true;
            }

            // Memeriksa dampak alokasi terhadap
            // reservasi menggunakan algoritma DAA.
            foreach (
                array_keys($peralatanDiperiksa)
                as $idPeralatan
            ) {

                $hasilKetersediaan =
                    $this->ketersediaanService
                        ->cekKelayakanAlokasi(
                            (int) $idPeralatan,
                            $penyewaan['tanggal_mulai'],
                            $penyewaan['tanggal_selesai']
                        );

                if (
                    empty($hasilKetersediaan['success'])
                    || empty($hasilKetersediaan['tersedia'])
                ) {
                    throw new DomainException(
                        $hasilKetersediaan['message']
                            ?? 'Pemilihan unit tidak dapat dipenuhi.'
                    );
                }
            }

            // Menyimpan perubahan secara permanen
            // setelah seluruh pemeriksaan berhasil.
            $this->connection->commit();

            return [
                'success' => true,

                'message' =>
                    count($pilihanValid)
                    . ' unit inventaris berhasil dialokasikan.',

                'errors' => [],

                'jumlah_alokasi' =>
                    count($pilihanValid)
            ];

        } catch (DomainException $e) {

            // Membatalkan transaksi apabila
            // aturan bisnis tidak terpenuhi.
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => []
            ];

        } catch (Throwable $e) {

            // Membatalkan seluruh perubahan
            // apabila terjadi kesalahan sistem.
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            error_log(
                'Gagal melakukan alokasi unit: '
                . $e->getMessage()
            );

            return [
                'success' => false,
                'message' =>
                    'Terjadi kesalahan saat mengalokasikan unit. '
                    . 'Silakan periksa kembali data alokasi.',
                'errors' => []
            ];
        }
    }
}