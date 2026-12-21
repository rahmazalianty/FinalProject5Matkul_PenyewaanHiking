<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Penyerahan.php';
require_once __DIR__ . '/../Models/Pemeriksaan.php';
require_once __DIR__ . '/../Models/AlokasiUnit.php';
require_once __DIR__ . '/../Models/Penyewaan.php';
require_once __DIR__ . '/../Models/Pembayaran.php';
require_once __DIR__ . '/../Models/Pengguna.php';
require_once __DIR__ . '/../Models/Ketersediaan.php';
require_once __DIR__ . '/PemeriksaanPhotoUploadService.php';

class PenyerahanService
{
    private PDO $connection;

    private Penyerahan $penyerahanModel;

    private Pemeriksaan $pemeriksaanModel;

    private AlokasiUnit $alokasiModel;

    private Penyewaan $penyewaanModel;

    private Pembayaran $pembayaranModel;

    private Pengguna $penggunaModel;

    private Ketersediaan $ketersediaanModel;

    private PemeriksaanPhotoUploadService $uploadService;

    /**
     * Inisialisasi Model dan Service yang
     * diperlukan untuk proses penyerahan.
     */
    public function __construct(PDO $connection)
    {
        $this->connection = $connection;

        $this->penyerahanModel = new Penyerahan(
            $connection
        );

        $this->pemeriksaanModel = new Pemeriksaan(
            $connection
        );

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

        $this->uploadService =
            new PemeriksaanPhotoUploadService();
    }

    /**
     * Mengambil daftar penyewaan yang sudah
     * dikonfirmasi dan pembayaran terverifikasi.
     */
    public function getDaftarPenyerahan(
        string $keyword = ''
    ): array {
        $keyword = mb_substr(
            trim($keyword),
            0,
            150
        );

        $daftarPenyewaan = $this->alokasiModel
            ->getDaftarPenyewaan(
                $keyword
            );

        $hariIni = date('Y-m-d');

        // Menentukan kesiapan penyerahan.
        foreach ($daftarPenyewaan as &$item) {

            $totalUnit = (int) $item['total_unit'];

            $totalDialokasikan = (int) (
                $item['total_dialokasikan']
            );

            $item['sisa_unit'] = max(
                0,
                $totalUnit - $totalDialokasikan
            );

            $item['boleh_penyerahan'] = false;

            if (
                $totalUnit <= 0
                || $totalDialokasikan > $totalUnit
            ) {
                $item['status_kesiapan'] =
                    'Data Tidak Valid';

            } elseif (
                $totalDialokasikan < $totalUnit
            ) {
                $item['status_kesiapan'] =
                    'Alokasi Belum Lengkap';

            } elseif (
                $item['tanggal_mulai'] > $hariIni
            ) {
                $item['status_kesiapan'] =
                    'Menunggu Jadwal';

            } elseif (
                $item['tanggal_selesai'] < $hariIni
            ) {
                $item['status_kesiapan'] =
                    'Periode Berakhir';

            } else {
                $item['status_kesiapan'] =
                    'Siap Diperiksa';

                $item['boleh_penyerahan'] = true;
            }
        }

        unset($item);

        return $daftarPenyewaan;
    }

    /**
     * Memeriksa kelengkapan dan konsistensi
     * alokasi unit dalam transaksi penyewaan.
     */
    private function periksaKelengkapanAlokasi(
        array $detailPeralatan,
        array $daftarAlokasi
    ): ?string {
        if (empty($detailPeralatan)) {
            return 'Detail penyewaan tidak ditemukan.';
        }

        $kebutuhan = [];

        $jumlahAlokasi = [];

        $unitDigunakan = [];

        // Menyiapkan kebutuhan setiap peralatan.
        foreach ($detailPeralatan as $detail) {

            $idDetail = (int) (
                $detail['id_detail_penyewaan']
            );

            $jumlah = (int) $detail['jumlah'];

            if ($idDetail <= 0 || $jumlah <= 0) {
                return 'Detail penyewaan tidak valid.';
            }

            $kebutuhan[$idDetail] = $jumlah;

            $jumlahAlokasi[$idDetail] = 0;
        }

        // Memeriksa setiap unit yang dialokasikan.
        foreach ($daftarAlokasi as $alokasi) {

            // Mengabaikan alokasi yang dibatalkan.
            if (
                $alokasi['status_alokasi']
                === 'Dibatalkan'
            ) {
                continue;
            }

            $idDetail = (int) (
                $alokasi['id_detail_penyewaan']
            );

            $idUnit = (int) $alokasi['id_unit'];

            if (
                !isset($kebutuhan[$idDetail])
                || $idUnit <= 0
            ) {
                return 'Data alokasi unit tidak valid.';
            }

            // Memastikan unit belum diserahkan.
            if (
                $alokasi['status_alokasi']
                !== 'Dipesan'
            ) {
                return 'Terdapat status alokasi yang tidak valid.';
            }

            // Mencegah penggunaan unit yang sama.
            if (isset($unitDigunakan[$idUnit])) {
                return 'Terdapat duplikasi unit inventaris.';
            }

            // Memastikan jenis peralatan sesuai
            // apabila data berasal dari locking query.
            if (
                isset($alokasi['id_peralatan_unit'])
                && (int) $alokasi['id_peralatan_unit']
                    !== (int) $alokasi['id_peralatan']
            ) {
                return 'Jenis unit inventaris tidak sesuai.';
            }

            // Memastikan unit dalam kondisi layak.
            if (
                $alokasi['status_operasional'] !== 'Siap'
                || !in_array(
                    $alokasi['kondisi_unit'],
                    ['Baik', 'Rusak Ringan'],
                    true
                )
            ) {
                return 'Terdapat unit yang tidak layak diserahkan.';
            }

            $unitDigunakan[$idUnit] = true;

            $jumlahAlokasi[$idDetail]++;
        }

        // Memastikan jumlah alokasi setiap detail
        // sama dengan jumlah peralatan yang disewa.
        foreach ($kebutuhan as $idDetail => $jumlah) {

            if (
                $jumlahAlokasi[$idDetail] !== $jumlah
            ) {
                return 'Alokasi seluruh peralatan belum lengkap.';
            }
        }

        return null;
    }

    /**
     * Mengambil detail transaksi untuk
     * proses pemeriksaan dan penyerahan.
     */
    public function getDetailPenyerahan(
        int $idPenyewaan
    ): ?array {
        if ($idPenyewaan <= 0) {
            return null;
        }

        // Mengambil informasi penyewaan.
        $penyewaan = $this->penyewaanModel
            ->getDetailById(
                $idPenyewaan
            );

        if ($penyewaan === null) {
            return null;
        }

        // Membatasi status transaksi.
        if (!in_array(
            $penyewaan['status_penyewaan'],
            ['Dikonfirmasi', 'Aktif'],
            true
        )) {
            return null;
        }

        // Mengambil pembayaran sewa.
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

        // Mengambil rincian peralatan.
        $detailPeralatan = $this->alokasiModel
            ->getDetailPenyewaan(
                $idPenyewaan
            );

        // Mengambil daftar unit yang dialokasikan.
        $daftarAlokasi = $this->alokasiModel
            ->getAlokasiByPenyewaan(
                $idPenyewaan
            );

        // Mengambil hasil pemeriksaan sebelumnya.
        $daftarPemeriksaan = $this->pemeriksaanModel
            ->getByPenyewaan(
                $idPenyewaan,
                'Sebelum Penyerahan'
            );

        $totalUnit = 0;

        $totalDialokasikan = 0;

        $totalDiserahkan = 0;

        // Menghitung jumlah kebutuhan peralatan.
        foreach ($detailPeralatan as $detail) {
            $totalUnit += (int) $detail['jumlah'];
        }

        // Menghitung jumlah unit berdasarkan status.
        foreach ($daftarAlokasi as $alokasi) {

            if (in_array(
                $alokasi['status_alokasi'],
                ['Dipesan', 'Diserahkan'],
                true
            )) {
                $totalDialokasikan++;
            }

            if (
                $alokasi['status_alokasi']
                === 'Diserahkan'
            ) {
                $totalDiserahkan++;
            }
        }

        $hariIni = date('Y-m-d');

        $pesan = null;

        // Menentukan kelayakan proses penyerahan.
        if (
            $penyewaan['status_penyewaan'] === 'Aktif'
        ) {
            $pesan =
                'Peralatan sudah diserahkan kepada pelanggan.';

        } elseif (
            $penyewaan['tanggal_mulai'] > $hariIni
        ) {
            $pesan =
                'Jadwal penyewaan belum dimulai.';

        } elseif (
            $penyewaan['tanggal_selesai'] < $hariIni
        ) {
            $pesan =
                'Periode penyewaan sudah berakhir.';

        } else {
            $pesan = $this->periksaKelengkapanAlokasi(
                $detailPeralatan,
                $daftarAlokasi
            );
        }

        // Mengembalikan data untuk Controller.
        return [
            'penyewaan' => $penyewaan,
            'pembayaran' => $pembayaran,
            'detail_peralatan' => $detailPeralatan,
            'daftar_alokasi' => $daftarAlokasi,
            'daftar_pemeriksaan' => $daftarPemeriksaan,
            'total_unit' => $totalUnit,
            'total_dialokasikan' => $totalDialokasikan,
            'total_diserahkan' => $totalDiserahkan,
            'boleh_penyerahan' => $pesan === null,
            'pesan' => $pesan
        ];
    }
        /**
     * Memastikan petugas merupakan
     * Petugas Gudang yang aktif.
     */
    private function validasiPetugas(
        int $idPetugas
    ): bool {
        if ($idPetugas <= 0) {
            return false;
        }

        $petugas = $this->penggunaModel
            ->getDetailById(
                $idPetugas
            );

        if ($petugas === null) {
            return false;
        }

        return
            $petugas['nama_peran'] === 'Petugas Gudang'
            && (int) $petugas['status_aktif'] === 1;
    }

    /**
     * Memvalidasi hasil pemeriksaan setiap unit
     * sebelum diserahkan kepada pelanggan.
     */
    private function validasiHasilPemeriksaan(
        array $dataPemeriksaan,
        array $daftarAlokasi,
        array $daftarFoto
    ): array {
        $errors = [];

        $dataValid = [];

        $alokasiValid = [];

        // Menyiapkan daftar alokasi yang
        // dapat diproses untuk penyerahan.
        foreach ($daftarAlokasi as $alokasi) {

            if (
                $alokasi['status_alokasi'] === 'Dipesan'
            ) {
                $idAlokasi = (int) (
                    $alokasi['id_alokasi']
                );

                $alokasiValid[$idAlokasi] = $alokasi;
            }
        }

        // Memastikan terdapat unit yang akan diperiksa.
        if (empty($alokasiValid)) {
            $errors['pemeriksaan'] =
                'Tidak terdapat unit yang dapat diperiksa.';

            return [
                'errors' => $errors,
                'data' => $dataValid
            ];
        }

        // Menolak pemeriksaan untuk alokasi
        // yang bukan bagian dari transaksi.
        foreach ($dataPemeriksaan as $idAlokasi => $item) {

            if (!isset($alokasiValid[$idAlokasi])) {
                $errors['pemeriksaan'] =
                    'Terdapat data pemeriksaan yang tidak valid.';
            }
        }

        // Menolak foto dari alokasi yang tidak valid.
        foreach ($daftarFoto as $idAlokasi => $file) {

            if (!isset($alokasiValid[$idAlokasi])) {
                $errors['pemeriksaan'] =
                    'Terdapat foto pemeriksaan dari unit yang tidak valid.';
            }
        }

        // Memeriksa setiap unit yang wajib diperiksa.
        foreach ($alokasiValid as $idAlokasi => $alokasi) {

            $keyError = 'pemeriksaan_' . $idAlokasi;

            $kodeUnit = $alokasi['kode_unit'];

            $item = $dataPemeriksaan[$idAlokasi] ?? null;

            // Memastikan hasil pemeriksaan tersedia.
            if (!is_array($item)) {
                $errors[$keyError] =
                    'Unit ' . $kodeUnit
                    . ' belum diperiksa.';

                continue;
            }

            // Mengambil hasil kondisi unit.
            $hasilKondisi = $item['hasil_kondisi'] ?? '';

            if (!is_string($hasilKondisi)) {
                $hasilKondisi = '';
            }

            $hasilKondisi = trim($hasilKondisi);

            // Mengambil catatan pemeriksaan.
            $catatan = $item['catatan_pemeriksaan'] ?? '';

            if (!is_string($catatan)) {
                $errors[$keyError] =
                    'Catatan pemeriksaan tidak valid.';

                continue;
            }

            $catatan = trim($catatan);

            // Memvalidasi pilihan kondisi unit.
            if (!in_array(
                $hasilKondisi,
                [
                    'Baik',
                    'Rusak Ringan',
                    'Rusak Berat'
                ],
                true
            )) {
                $errors[$keyError] =
                    'Pilih kondisi unit '
                    . $kodeUnit . ' yang valid.';

                continue;
            }

            // Unit rusak berat tidak dapat diserahkan.
            if ($hasilKondisi === 'Rusak Berat') {
                $errors[$keyError] =
                    'Unit ' . $kodeUnit
                    . ' mengalami kerusakan berat '
                    . 'dan tidak dapat diserahkan.';

                continue;
            }

            // Memvalidasi panjang catatan.
            if (mb_strlen($catatan) > 1000) {
                $errors[$keyError] =
                    'Catatan pemeriksaan maksimal '
                    . '1000 karakter.';

                continue;
            }

            // Memeriksa file foto yang diunggah.
            $file = $daftarFoto[$idAlokasi] ?? null;

            if ($file !== null) {

                if (!is_array($file)) {
                    $errors[$keyError] =
                        'Format foto pemeriksaan tidak valid.';

                    continue;
                }

                $errorUpload = $file['error'] ?? null;

                // Foto tidak dipilih.
                if ($errorUpload === UPLOAD_ERR_NO_FILE) {
                    $file = null;

                } elseif (
                    $errorUpload !== UPLOAD_ERR_OK
                ) {
                    $errors[$keyError] =
                        'Foto pemeriksaan unit '
                        . $kodeUnit
                        . ' gagal diunggah.';

                    continue;
                }
            }

            // Menyimpan data yang sudah tervalidasi.
            $dataValid[$idAlokasi] = [
                'id_alokasi' => $idAlokasi,

                'id_unit' => (int) $alokasi['id_unit'],

                'kode_unit' => $kodeUnit,

                'kondisi_sebelumnya' =>
                    $alokasi['kondisi_unit'],

                'hasil_kondisi' => $hasilKondisi,

                'catatan_pemeriksaan' =>
                    $catatan === '' ? null : $catatan,

                'file' => $file
            ];
        }

        return [
            'errors' => $errors,
            'data' => $dataValid
        ];
    }

    /**
     * Membentuk respons kegagalan
     * proses penyerahan peralatan.
     */
    private function hasilGagal(
        string $message,
        array $errors = []
    ): array {
        return [
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'jumlah_diserahkan' => 0
        ];
    }
        /**
     * Memproses pemeriksaan dan penyerahan
     * seluruh unit inventaris kepada pelanggan.
     */
    public function prosesPenyerahan(
        int $idPenyewaan,
        int $idPetugas,
        array $dataPemeriksaan,
        array $daftarFoto = []
    ): array {
        // Memvalidasi ID penyewaan.
        if ($idPenyewaan <= 0) {
            return $this->hasilGagal(
                'ID penyewaan tidak valid.'
            );
        }

        // Memastikan Service mengelola
        // transaksi database sendiri.
        if ($this->connection->inTransaction()) {
            return $this->hasilGagal(
                'Proses penyerahan tidak dapat dijalankan.'
            );
        }

        // Menyimpan daftar foto yang berhasil diunggah
        // untuk keperluan pembersihan apabila gagal.
        $fotoTersimpan = [];

        try {
            // Memvalidasi identitas petugas.
            if (!$this->validasiPetugas($idPetugas)) {
                return $this->hasilGagal(
                    'Petugas tidak memiliki hak penyerahan.'
                );
            }

            // Memulai transaksi database.
            $this->connection->beginTransaction();

            // Mengunci transaksi penyewaan.
            $penyewaan = $this->penyewaanModel
                ->lockPenyewaan(
                    $idPenyewaan
                );

            // Memeriksa keberadaan penyewaan.
            if ($penyewaan === null) {
                throw new DomainException(
                    'Penyewaan tidak ditemukan.'
                );
            }

            // Memastikan penyewaan sudah dikonfirmasi.
            if (
                $penyewaan['status_penyewaan']
                !== 'Dikonfirmasi'
            ) {
                throw new DomainException(
                    'Status penyewaan tidak memungkinkan '
                    . 'proses penyerahan.'
                );
            }

            // Memvalidasi periode penyewaan.
            $hariIni = date('Y-m-d');

            if (
                $penyewaan['tanggal_mulai'] > $hariIni
            ) {
                throw new DomainException(
                    'Jadwal penyewaan belum dimulai.'
                );
            }

            if (
                $penyewaan['tanggal_selesai'] < $hariIni
            ) {
                throw new DomainException(
                    'Periode penyewaan sudah berakhir.'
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
                    'Pembayaran sewa belum terverifikasi.'
                );
            }

            // Mengunci seluruh detail penyewaan.
            $detailPeralatan = $this->penyewaanModel
                ->lockDetailPenyewaan(
                    $idPenyewaan
                );

            if (empty($detailPeralatan)) {
                throw new DomainException(
                    'Detail penyewaan tidak ditemukan.'
                );
            }

            // Mengambil ID setiap jenis peralatan.
            $daftarIdPeralatan = array_unique(
                array_map(
                    'intval',
                    array_column(
                        $detailPeralatan,
                        'id_peralatan'
                    )
                )
            );

            // Menyeragamkan urutan penguncian data.
            sort(
                $daftarIdPeralatan,
                SORT_NUMERIC
            );

            // Mengunci setiap jenis peralatan
            // untuk mencegah konflik proses penyewaan.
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

            // Mengunci data alokasi dan unit inventaris.
            $daftarAlokasi = $this->penyerahanModel
                ->lockAlokasiByPenyewaan(
                    $idPenyewaan
                );

            // Memeriksa kelengkapan alokasi.
            $pesanAlokasi =
                $this->periksaKelengkapanAlokasi(
                    $detailPeralatan,
                    $daftarAlokasi
                );

            if ($pesanAlokasi !== null) {
                throw new DomainException(
                    $pesanAlokasi
                );
            }

            // Memvalidasi hasil pemeriksaan.
            $validasi =
                $this->validasiHasilPemeriksaan(
                    $dataPemeriksaan,
                    $daftarAlokasi,
                    $daftarFoto
                );

            if (!empty($validasi['errors'])) {

                $this->connection->rollBack();

                return $this->hasilGagal(
                    'Periksa kembali hasil pemeriksaan peralatan.',
                    $validasi['errors']
                );
            }

            $pemeriksaanValid = $validasi['data'];

            // Memeriksa ketersediaan fisik seluruh unit.
            foreach ($pemeriksaanValid as $item) {

                $idAlokasi = $item['id_alokasi'];

                $idUnit = $item['id_unit'];

                $kodeUnit = $item['kode_unit'];

                // Mencegah penyerahan unit yang
                // masih digunakan pelanggan lain.
                if (
                    $this->penyerahanModel
                        ->adaUnitBelumKembali(
                            $idUnit,
                            $idAlokasi
                        )
                ) {
                    throw new DomainException(
                        'Unit ' . $kodeUnit
                        . ' masih berada pada penyewaan lain.'
                    );
                }

                // Mencegah pemeriksaan ganda.
                if (
                    $this->pemeriksaanModel
                        ->pemeriksaanExists(
                            $idAlokasi,
                            'Sebelum Penyerahan'
                        )
                ) {
                    throw new DomainException(
                        'Unit ' . $kodeUnit
                        . ' sudah memiliki hasil pemeriksaan.'
                    );
                }
            }

            // Menyimpan hasil pemeriksaan
            // setiap unit inventaris.
            foreach ($pemeriksaanValid as $item) {

                $idAlokasi = $item['id_alokasi'];

                $idUnit = $item['id_unit'];

                $lokasiFotoBukti = null;

                // Mengunggah foto apabila tersedia.
                if ($item['file'] !== null) {

                    try {
                        $lokasiFotoBukti =
                            $this->uploadService
                                ->simpan(
                                    $item['file']
                                );

                    } catch (InvalidArgumentException $e) {
                        throw new DomainException(
                            'Unit ' . $item['kode_unit']
                            . ': ' . $e->getMessage()
                        );
                    }

                    $fotoTersimpan[] = $lokasiFotoBukti;
                }

                // Menyimpan data pemeriksaan.
                $idPemeriksaan =
                    $this->pemeriksaanModel
                        ->createPemeriksaan(
                            $idAlokasi,
                            $idPetugas,
                            'Sebelum Penyerahan',
                            $item['hasil_kondisi'],
                            $item['catatan_pemeriksaan'],
                            $lokasiFotoBukti
                        );

                if ($idPemeriksaan <= 0) {
                    throw new RuntimeException(
                        'Hasil pemeriksaan gagal disimpan.'
                    );
                }

                // Memperbarui kondisi unit hanya
                // apabila terdapat perubahan kondisi.
                if (
                    $item['kondisi_sebelumnya']
                    !== $item['hasil_kondisi']
                ) {
                    $berhasil =
                        $this->penyerahanModel
                            ->updateKondisiUnit(
                                $idUnit,
                                $idAlokasi,
                                $item['hasil_kondisi']
                            );

                    if (!$berhasil) {
                        throw new RuntimeException(
                            'Kondisi unit gagal diperbarui.'
                        );
                    }
                }

                // Mengubah status alokasi menjadi Diserahkan.
                $berhasil = $this->penyerahanModel
                    ->serahkanUnit(
                        $idAlokasi,
                        $idPetugas
                    );

                if (!$berhasil) {
                    throw new RuntimeException(
                        'Penyerahan unit gagal disimpan.'
                    );
                }
            }

            // Mengubah status penyewaan menjadi Aktif.
            $berhasil = $this->penyerahanModel
                ->aktifkanPenyewaan(
                    $idPenyewaan
                );

            if (!$berhasil) {
                throw new RuntimeException(
                    'Status penyewaan gagal diperbarui.'
                );
            }

            // Mencatat riwayat perubahan status.
            $berhasil = $this->penyewaanModel
                ->createRiwayatStatus(
                    $idPenyewaan,
                    $idPetugas,
                    'Dikonfirmasi',
                    'Aktif',
                    'Seluruh unit telah diperiksa dan '
                    . 'diserahkan kepada pelanggan oleh Petugas Gudang.'
                );

            if (!$berhasil) {
                throw new RuntimeException(
                    'Riwayat status penyewaan gagal disimpan.'
                );
            }

            // Menyimpan seluruh perubahan database.
            $this->connection->commit();

            return [
                'success' => true,

                'message' =>
                    'Seluruh peralatan berhasil diperiksa '
                    . 'dan diserahkan kepada pelanggan.',

                'errors' => [],

                'jumlah_diserahkan' =>
                    count($pemeriksaanValid)
            ];

        } catch (DomainException $e) {

            // Membatalkan perubahan database.
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            // Membersihkan foto yang telah diunggah.
            $this->bersihkanFoto($fotoTersimpan);

            return $this->hasilGagal(
                $e->getMessage()
            );

        } catch (Throwable $e) {

            // Membatalkan seluruh perubahan database.
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            // Membersihkan foto yang telah diunggah.
            $this->bersihkanFoto($fotoTersimpan);

            // Mencatat kesalahan pada log sistem.
            error_log(
                'Gagal memproses penyerahan: '
                . $e->getMessage()
            );

            return $this->hasilGagal(
                'Terjadi kesalahan saat memproses penyerahan. '
                . 'Silakan coba kembali.'
            );
        }
    }

    /**
     * Membersihkan foto apabila proses
     * penyimpanan pemeriksaan gagal.
     */
    private function bersihkanFoto(
        array $daftarFoto
    ): void {
        foreach ($daftarFoto as $namaFile) {

            try {
                if (!$this->uploadService->hapus($namaFile)) {
                    error_log(
                        'Foto pemeriksaan gagal dibersihkan: '
                        . $namaFile
                    );
                }

            } catch (Throwable $e) {

                error_log(
                    'Kesalahan pembersihan foto pemeriksaan: '
                    . $e->getMessage()
                );
            }
        }
    }
        /**
     * Mengambil foto bukti pemeriksaan
     * sebelum penyerahan peralatan.
     */
    public function getFotoPemeriksaan(
        int $idPemeriksaan,
        int $idPetugas
    ): ?array {
        // Memvalidasi ID pemeriksaan.
        if ($idPemeriksaan <= 0) {
            return null;
        }

        // Memastikan petugas memiliki hak akses.
        if (!$this->validasiPetugas($idPetugas)) {
            return null;
        }

        // Mengambil detail pemeriksaan.
        $pemeriksaan = $this->pemeriksaanModel
            ->getDetailById(
                $idPemeriksaan
            );

        // Memastikan pemeriksaan ditemukan.
        if ($pemeriksaan === null) {
            return null;
        }

        // Membatasi jenis pemeriksaan.
        if (
            $pemeriksaan['jenis_pemeriksaan']
            !== 'Sebelum Penyerahan'
        ) {
            return null;
        }

        // Mengambil nama file dari database.
        $namaFile = $pemeriksaan['lokasi_foto_bukti']
            ?? '';

        if (
            !is_string($namaFile)
            || $namaFile === ''
        ) {
            return null;
        }

        // Mengambil lokasi file pada penyimpanan privat.
        $path = $this->uploadService
            ->getPath(
                $namaFile
            );

        // Memastikan file tersedia.
        if ($path === null) {
            return null;
        }

        // Memeriksa tipe MIME gambar.
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $mime = $finfo->file($path);

        // Memastikan tipe gambar diizinkan.
        if (!in_array(
            $mime,
            [
                'image/jpeg',
                'image/png',
                'image/webp'
            ],
            true
        )) {
            return null;
        }

        // Mengembalikan informasi file kepada Controller.
        return [
            'path' => $path,

            'mime' => $mime,

            'nama_file' => $namaFile
        ];
    }
}