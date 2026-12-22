<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Pengembalian.php';
require_once __DIR__ . '/../Models/Pemeriksaan.php';
require_once __DIR__ . '/../Models/Penyerahan.php';
require_once __DIR__ . '/../Models/AlokasiUnit.php';
require_once __DIR__ . '/../Models/Penyewaan.php';
require_once __DIR__ . '/../Models/Pengguna.php';
require_once __DIR__ . '/../Models/Ketersediaan.php';
require_once __DIR__ . '/PemeriksaanPhotoUploadService.php';

class PengembalianService
{
    private PDO $connection;

    private Pengembalian $pengembalianModel;

    private Pemeriksaan $pemeriksaanModel;

    private Penyerahan $penyerahanModel;

    private AlokasiUnit $alokasiModel;

    private Penyewaan $penyewaanModel;

    private Pengguna $penggunaModel;

    private Ketersediaan $ketersediaanModel;

    private PemeriksaanPhotoUploadService $uploadService;

    /**
     * Inisialisasi Model dan Service
     * yang diperlukan untuk pengembalian.
     */
    public function __construct(PDO $connection)
    {
        $this->connection = $connection;

        $this->pengembalianModel = new Pengembalian(
            $connection
        );

        $this->pemeriksaanModel = new Pemeriksaan(
            $connection
        );

        $this->penyerahanModel = new Penyerahan(
            $connection
        );

        $this->alokasiModel = new AlokasiUnit(
            $connection
        );

        $this->penyewaanModel = new Penyewaan(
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
     * Menghitung jumlah hari keterlambatan
     * berdasarkan tanggal selesai penyewaan
     * dan tanggal aktual pengembalian.
     */
    public function hitungHariTerlambat(
        string $tanggalSelesai,
        string $tanggalPengembalian
    ): int {
        // Menggunakan tanggal tanpa komponen waktu.
        $tanggalBatas = new DateTimeImmutable(
            substr($tanggalSelesai, 0, 10)
            . ' 00:00:00'
        );

        $tanggalAktual = new DateTimeImmutable(
            substr($tanggalPengembalian, 0, 10)
            . ' 00:00:00'
        );

        // Menghitung selisih hari.
        $selisih = (int) $tanggalBatas
            ->diff($tanggalAktual)
            ->format('%r%a');

        // Pengembalian sebelum atau tepat waktu
        // tidak menghasilkan keterlambatan.
        return max(0, $selisih);
    }

    /**
     * Mengambil daftar penyewaan aktif
     * yang dapat diproses untuk pengembalian.
     */
    public function getDaftarPengembalian(
        string $keyword = ''
    ): array {
        $keyword = mb_substr(
            trim($keyword),
            0,
            150
        );

        $daftarPenyewaan = $this->pengembalianModel
            ->getDaftarPenyewaan(
                $keyword
            );

        $hariIni = date('Y-m-d');

        // Menentukan informasi keterlambatan.
        foreach ($daftarPenyewaan as &$item) {

            $jumlahHariTerlambat =
                $this->hitungHariTerlambat(
                    $item['tanggal_selesai'],
                    $hariIni
                );

            $item['jumlah_hari_terlambat'] =
                $jumlahHariTerlambat;

            if (
                (int) $item['total_diserahkan'] <= 0
            ) {
                $item['status_pengembalian'] =
                    'Data Tidak Valid';

            } elseif ($jumlahHariTerlambat > 0) {

                $item['status_pengembalian'] =
                    'Terlambat';

            } elseif (
                $item['tanggal_selesai'] === $hariIni
            ) {
                $item['status_pengembalian'] =
                    'Jatuh Tempo Hari Ini';

            } else {

                $item['status_pengembalian'] =
                    'Dalam Masa Sewa';
            }
        }

        unset($item);

        return $daftarPenyewaan;
    }

    /**
     * Mengambil detail penyewaan
     * untuk proses pengembalian peralatan.
     */
    public function getDetailPengembalian(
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

        // Membatasi status yang dapat ditampilkan.
        if (!in_array(
            $penyewaan['status_penyewaan'],
            [
                'Aktif',
                'Dikembalikan',
                'Selesai'
            ],
            true
        )) {
            return null;
        }

        // Mengambil rincian peralatan.
        $detailPeralatan = $this->alokasiModel
            ->getDetailPenyewaan(
                $idPenyewaan
            );

        // Mengambil daftar unit inventaris.
        $daftarAlokasi = $this->alokasiModel
            ->getAlokasiByPenyewaan(
                $idPenyewaan
            );

        // Mengambil hasil pemeriksaan
        // sebelum penyerahan.
        $daftarPemeriksaan =
            $this->pemeriksaanModel
                ->getByPenyewaan(
                    $idPenyewaan,
                    'Sebelum Penyerahan'
                );

        // Mengelompokkan pemeriksaan berdasarkan
        // ID alokasi unit inventaris.
        $pemeriksaanSebelum = [];

        foreach ($daftarPemeriksaan as $item) {

            $idAlokasi = (int) $item['id_alokasi'];

            $pemeriksaanSebelum[$idAlokasi] = $item;
        }

        // Mengambil riwayat pengembalian.
        $riwayatPengembalian =
            $this->pengembalianModel
                ->getByPenyewaan(
                    $idPenyewaan
                );

        // Mengambil detail hasil pengembalian.
        $detailPengembalian =
            $this->pengembalianModel
                ->getDetailByPenyewaan(
                    $idPenyewaan
                );

        // Menghitung jumlah unit.
        $totalUnit = 0;

        $totalDiserahkan = 0;

        $totalDikembalikan = 0;

        $totalHilang = 0;

        foreach ($detailPeralatan as $detail) {

            $totalUnit += (int) $detail['jumlah'];
        }

        foreach ($daftarAlokasi as $alokasi) {

            switch ($alokasi['status_alokasi']) {

                case 'Diserahkan':
                    $totalDiserahkan++;
                    break;

                case 'Dikembalikan':
                    $totalDikembalikan++;
                    break;

                case 'Hilang':
                    $totalHilang++;
                    break;
            }
        }

        // Menentukan tanggal pengembalian.
        $tanggalPengembalian = date('Y-m-d H:i:s');

        // Menggunakan tanggal pengembalian terakhir
        // jika seluruh unit telah diproses.
        if (
            $penyewaan['status_penyewaan'] !== 'Aktif'
            && !empty($riwayatPengembalian)
        ) {
            $tanggalPengembalian =
                $riwayatPengembalian[0]
                    ['tanggal_pengembalian'];
        }

        // Menghitung jumlah hari keterlambatan.
        $jumlahHariTerlambat =
            $this->hitungHariTerlambat(
                $penyewaan['tanggal_selesai'],
                $tanggalPengembalian
            );

        // Menentukan kelayakan pengembalian.
        $bolehPengembalian = false;

        $pesan = null;

        if (
            $penyewaan['status_penyewaan']
            !== 'Aktif'
        ) {
            $pesan =
                'Pengembalian peralatan sudah diproses.';

        } elseif (
            $totalUnit <= 0
            || (
                $totalDiserahkan
                + $totalDikembalikan
                + $totalHilang
            ) !== $totalUnit
        ) {
            $pesan =
                'Data unit penyewaan tidak lengkap.';

        } elseif ($totalDiserahkan <= 0) {

            $pesan =
                'Seluruh unit telah diproses pengembaliannya.';

        } else {

            // Memastikan seluruh unit memiliki
            // pemeriksaan sebelum penyerahan.
            foreach ($daftarAlokasi as $alokasi) {

                if (
                    $alokasi['status_alokasi']
                    !== 'Diserahkan'
                ) {
                    continue;
                }

                $idAlokasi = (int) (
                    $alokasi['id_alokasi']
                );

                if (
                    !isset(
                        $pemeriksaanSebelum[$idAlokasi]
                    )
                ) {
                    $pesan =
                        'Terdapat unit yang belum memiliki '
                        . 'pemeriksaan sebelum penyerahan.';

                    break;
                }
            }

            $bolehPengembalian = $pesan === null;
        }

        return [
            'penyewaan' => $penyewaan,

            'detail_peralatan' => $detailPeralatan,

            'daftar_alokasi' => $daftarAlokasi,

            'pemeriksaan_sebelum' =>
                $pemeriksaanSebelum,

            'riwayat_pengembalian' =>
                $riwayatPengembalian,

            'detail_pengembalian' =>
                $detailPengembalian,

            'total_unit' => $totalUnit,

            'total_diserahkan' => $totalDiserahkan,

            'total_dikembalikan' => $totalDikembalikan,

            'total_hilang' => $totalHilang,

            'tanggal_pengembalian' =>
                $tanggalPengembalian,

            'jumlah_hari_terlambat' =>
                $jumlahHariTerlambat,

            'boleh_pengembalian' =>
                $bolehPengembalian,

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
     * Memeriksa kelengkapan unit yang
     * sebelumnya diserahkan kepada pelanggan.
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

        $unitDiproses = [];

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

        // Memeriksa seluruh unit inventaris.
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

            // Memastikan unit telah melalui penyerahan
            // atau sudah diproses pengembaliannya.
            if (
                !in_array(
                    $alokasi['status_alokasi'],
                    [
                        'Diserahkan',
                        'Dikembalikan',
                        'Hilang'
                    ],
                    true
                )
            ) {
                return 'Terdapat unit yang belum diserahkan '
                    . 'atau memiliki status alokasi tidak valid.';
            }

            // Memeriksa data penyerahan sebelumnya.
            if (
                empty($alokasi['tanggal_penyerahan'])
                || empty($alokasi['id_petugas_penyerahan'])
            ) {
                return 'Data penyerahan unit tidak lengkap.';
            }

            // Memeriksa duplikasi unit.
            if (isset($unitDiproses[$idUnit])) {
                return 'Terdapat duplikasi unit inventaris.';
            }

            // Memastikan jenis unit sesuai.
            if (
                isset($alokasi['id_peralatan_unit'])
                && (int) $alokasi['id_peralatan_unit']
                    !== (int) $alokasi['id_peralatan']
            ) {
                return 'Jenis unit inventaris tidak sesuai.';
            }

            $unitDiproses[$idUnit] = true;

            $jumlahAlokasi[$idDetail]++;
        }

        // Memastikan jumlah unit yang diserahkan
        // sesuai dengan kebutuhan penyewaan.
        foreach ($kebutuhan as $idDetail => $jumlah) {

            if (
                $jumlahAlokasi[$idDetail] !== $jumlah
            ) {
                return 'Jumlah unit yang diserahkan '
                    . 'tidak sesuai dengan detail penyewaan.';
            }
        }

        return null;
    }

    /**
     * Memvalidasi hasil pengembalian
     * setiap unit inventaris.
     */
    private function validasiHasilPengembalian(
        array $dataPengembalian,
        array $daftarAlokasi,
        array $pemeriksaanSebelum,
        array $daftarFoto
    ): array {
        $errors = [];

        $dataValid = [];

        $alokasiValid = [];

        // Menyiapkan unit yang dapat dikembalikan.
        foreach ($daftarAlokasi as $alokasi) {

            if (
                $alokasi['status_alokasi']
                === 'Diserahkan'
            ) {
                $idAlokasi = (int) (
                    $alokasi['id_alokasi']
                );

                $alokasiValid[$idAlokasi] = $alokasi;
            }
        }

        if (empty($alokasiValid)) {
            $errors['pengembalian'] =
                'Tidak ada unit yang dapat dikembalikan.';

            return [
                'errors' => $errors,
                'data' => $dataValid
            ];
        }

        // Menolak data dari transaksi lain.
        foreach (
            $dataPengembalian as $idAlokasi => $item
        ) {

            if (!isset($alokasiValid[$idAlokasi])) {
                $errors['pengembalian'] =
                    'Terdapat data pengembalian yang tidak valid.';
            }
        }

        // Menolak unggahan foto dari alokasi lain.
        foreach ($daftarFoto as $idAlokasi => $file) {

            if (!isset($alokasiValid[$idAlokasi])) {
                $errors['pengembalian'] =
                    'Terdapat foto dari unit yang tidak valid.';
            }
        }

        // Memvalidasi setiap unit.
        foreach (
            $alokasiValid as $idAlokasi => $alokasi
        ) {

            $keyError =
                'pengembalian_' . $idAlokasi;

            $kodeUnit = $alokasi['kode_unit'];

            // Memastikan pemeriksaan sebelum
            // penyerahan sudah tersedia.
            if (
                !isset(
                    $pemeriksaanSebelum[$idAlokasi]
                )
            ) {
                $errors[$keyError] =
                    'Pemeriksaan sebelum penyerahan unit '
                    . $kodeUnit . ' tidak ditemukan.';

                continue;
            }

            $item =
                $dataPengembalian[$idAlokasi]
                ?? null;

            if (!is_array($item)) {
                $errors[$keyError] =
                    'Data pengembalian unit '
                    . $kodeUnit . ' belum diisi.';

                continue;
            }

            // Mengambil status pengembalian.
            $statusPengembalian =
                $item['status_pengembalian'] ?? '';

            // Mengabaikan unit yang masih dipinjam.
            if (
                $statusPengembalian
                === 'Belum Dikembalikan'
            ) {
                $file = $daftarFoto[$idAlokasi] ?? null;

                if (
                    $file !== null
                    && (
                        !is_array($file)
                        || ($file['error'] ?? null)
                            !== UPLOAD_ERR_NO_FILE
                    )
                ) {
                    $errors[$keyError] =
                        'Unit yang belum dikembalikan '
                        . 'tidak boleh memiliki foto pengembalian.';
                }

                continue;
            }

            if (
                !is_string($statusPengembalian)
                || !in_array(
                    $statusPengembalian,
                    ['Dikembalikan', 'Hilang'],
                    true
                )
            ) {
                $errors[$keyError] =
                    'Pilih status pengembalian yang valid.';

                continue;
            }

            // Mengambil catatan unit.
            $catatan = $item['catatan'] ?? '';

            if (!is_string($catatan)) {
                $errors[$keyError] =
                    'Catatan pengembalian tidak valid.';

                continue;
            }

            $catatan = trim($catatan);

            if (mb_strlen($catatan) > 1000) {
                $errors[$keyError] =
                    'Catatan maksimal 1000 karakter.';

                continue;
            }

            // Mengambil file foto pemeriksaan.
            $file = $daftarFoto[$idAlokasi] ?? null;

            if ($file !== null) {

                if (!is_array($file)) {
                    $errors[$keyError] =
                        'Format foto pemeriksaan tidak valid.';

                    continue;
                }

                $errorUpload = $file['error'] ?? null;

                if (
                    $errorUpload === UPLOAD_ERR_NO_FILE
                ) {
                    $file = null;

                } elseif (
                    $errorUpload !== UPLOAD_ERR_OK
                ) {
                    $errors[$keyError] =
                        'Foto pemeriksaan gagal diunggah.';

                    continue;
                }
            }

            $hasilKondisi = null;

            // Memproses unit yang dikembalikan.
            if (
                $statusPengembalian === 'Dikembalikan'
            ) {
                $hasilKondisi =
                    $item['hasil_kondisi'] ?? '';

                if (
                    !is_string($hasilKondisi)
                    || !in_array(
                        $hasilKondisi,
                        [
                            'Baik',
                            'Rusak Ringan',
                            'Rusak Berat'
                        ],
                        true
                    )
                ) {
                    $errors[$keyError] =
                        'Pilih hasil pemeriksaan kondisi unit.';

                    continue;
                }

            } else {

                // Unit hilang wajib memiliki
                // penjelasan kehilangan.
                if ($catatan === '') {
                    $errors[$keyError] =
                        'Catatan kehilangan unit wajib diisi.';

                    continue;
                }

                // Unit hilang tidak dapat
                // menjalani pemeriksaan fisik.
                if ($file !== null) {
                    $errors[$keyError] =
                        'Unit hilang tidak dapat memiliki '
                        . 'foto pemeriksaan fisik pengembalian.';

                    continue;
                }
            }

            // Menentukan kondisi sebelum penyerahan.
            $kondisiSebelum =
                $pemeriksaanSebelum[$idAlokasi]
                    ['hasil_kondisi'];

            // Menyusun data yang sudah tervalidasi.
            $dataValid[$idAlokasi] = [
                'id_alokasi' => $idAlokasi,

                'id_unit' => (int) $alokasi['id_unit'],

                'kode_unit' => $kodeUnit,

                'kondisi_sebelum' => $kondisiSebelum,

                'kondisi_unit_saat_ini' =>
                    $alokasi['kondisi_unit'],

                'status_operasional_saat_ini' =>
                    $alokasi['status_operasional'],

                'status_pengembalian' =>
                    $statusPengembalian,

                'hasil_kondisi' => $hasilKondisi,

                'catatan' =>
                    $catatan === '' ? null : $catatan,

                'file' => $file
            ];
        }

        // Memastikan minimal satu unit diproses
        // dalam setiap transaksi pengembalian.
        if (
            empty($dataValid)
            && empty($errors)
        ) {
            $errors['pengembalian'] =
                'Pilih minimal satu unit yang dikembalikan '
                . 'atau dinyatakan hilang.';
        }

        return [
            'errors' => $errors,
            'data' => $dataValid
        ];
    }

    /**
     * Membuat kode pengembalian yang unik.
     */
    private function generateKodePengembalian(): string
    {
        return 'PG-'
            . date('Ymd')
            . '-'
            . strtoupper(
                bin2hex(
                    random_bytes(8)
                )
            );
    }

    /**
     * Membentuk respons kegagalan
     * proses pengembalian.
     */
    private function hasilGagal(
        string $message,
        array $errors = []
    ): array {
        return [
            'success' => false,

            'message' => $message,

            'errors' => $errors,

            'jumlah_dikembalikan' => 0,

            'jumlah_hilang' => 0,

            'jumlah_hari_terlambat' => 0
        ];
    }

    /**
     * Memproses pengembalian sebagian atau
     * seluruh unit dalam transaksi penyewaan.
     */
    public function prosesPengembalian(
        int $idPenyewaan,
        int $idPetugas,
        array $dataPengembalian,
        array $daftarFoto = [],
        ?string $catatan = null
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
                'Proses pengembalian tidak dapat dijalankan.'
            );
        }

        // Memvalidasi catatan umum pengembalian.
        $catatan = trim($catatan ?? '');

        if (mb_strlen($catatan) > 1000) {
            return $this->hasilGagal(
                'Catatan pengembalian tidak valid.',
                [
                    'catatan' =>
                        'Catatan maksimal 1000 karakter.'
                ]
            );
        }

        // Menyimpan daftar foto untuk pembersihan
        // apabila transaksi gagal.
        $fotoTersimpan = [];

        try {
            // Memvalidasi identitas petugas.
            if (!$this->validasiPetugas($idPetugas)) {
                return $this->hasilGagal(
                    'Petugas tidak memiliki hak pengembalian.'
                );
            }

            // Memulai transaksi database.
            $this->connection->beginTransaction();

            // Mengunci transaksi penyewaan.
            $penyewaan = $this->penyewaanModel
                ->lockPenyewaan(
                    $idPenyewaan
                );

            if ($penyewaan === null) {
                throw new DomainException(
                    'Penyewaan tidak ditemukan.'
                );
            }

            // Memastikan penyewaan masih aktif.
            if (
                $penyewaan['status_penyewaan']
                !== 'Aktif'
            ) {
                throw new DomainException(
                    'Status penyewaan tidak memungkinkan '
                    . 'proses pengembalian.'
                );
            }

            // Mengunci detail penyewaan.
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

            // Menyeragamkan urutan penguncian.
            sort(
                $daftarIdPeralatan,
                SORT_NUMERIC
            );

            // Mengunci seluruh jenis peralatan.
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

            // Memeriksa kelengkapan unit.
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

            // Mengambil pemeriksaan sebelum penyerahan.
            $daftarPemeriksaan =
                $this->pemeriksaanModel
                    ->getByPenyewaan(
                        $idPenyewaan,
                        'Sebelum Penyerahan'
                    );

            $pemeriksaanSebelum = [];

            // Mengelompokkan pemeriksaan berdasarkan
            // ID alokasi.
            foreach ($daftarPemeriksaan as $item) {

                $idAlokasi = (int) (
                    $item['id_alokasi']
                );

                $pemeriksaanSebelum[$idAlokasi] =
                    $item;
            }

            // Memvalidasi hasil pengembalian.
            $validasi =
                $this->validasiHasilPengembalian(
                    $dataPengembalian,
                    $daftarAlokasi,
                    $pemeriksaanSebelum,
                    $daftarFoto
                );

            if (!empty($validasi['errors'])) {

                $this->connection->rollBack();

                return $this->hasilGagal(
                    'Periksa kembali data pengembalian.',
                    $validasi['errors']
                );
            }

            $pengembalianValid = $validasi['data'];

            // Memastikan tidak terdapat data ganda
            // pada setiap unit.
            foreach ($pengembalianValid as $item) {

                $idAlokasi = $item['id_alokasi'];

                $idUnit = $item['id_unit'];

                // Memeriksa pengembalian sebelumnya.
                if (
                    $this->pengembalianModel
                        ->pengembalianExists(
                            $idAlokasi
                        )
                ) {
                    throw new DomainException(
                        'Unit ' . $item['kode_unit']
                        . ' sudah memiliki data pengembalian.'
                    );
                }

                // Memeriksa pemeriksaan setelah
                // pengembalian sebelumnya.
                if (
                    $this->pemeriksaanModel
                        ->pemeriksaanExists(
                            $idAlokasi,
                            'Setelah Pengembalian'
                        )
                ) {
                    throw new DomainException(
                        'Unit ' . $item['kode_unit']
                        . ' sudah memiliki pemeriksaan pengembalian.'
                    );
                }

                // Memeriksa konflik penggunaan unit.
                if (
                    $this->penyerahanModel
                        ->adaUnitBelumKembali(
                            $idUnit,
                            $idAlokasi
                        )
                ) {
                    throw new DomainException(
                        'Terdapat konflik data penyewaan '
                        . 'pada unit ' . $item['kode_unit'] . '.'
                    );
                }
            }

            // Menentukan tanggal aktual pengembalian.
            $tanggalPengembalian =
                date('Y-m-d H:i:s');

            // Menghitung keterlambatan.
            $jumlahHariTerlambat =
                $this->hitungHariTerlambat(
                    $penyewaan['tanggal_selesai'],
                    $tanggalPengembalian
                );

            // Membuat kode pengembalian.
            $kodePengembalian =
                $this->generateKodePengembalian();

            // Menyimpan transaksi pengembalian.
            $idPengembalian =
                $this->pengembalianModel
                    ->createPengembalian(
                        $idPenyewaan,
                        $kodePengembalian,
                        $idPetugas,
                        $tanggalPengembalian,
                        $catatan === '' ? null : $catatan
                    );

            if ($idPengembalian <= 0) {
                throw new RuntimeException(
                    'Transaksi pengembalian gagal disimpan.'
                );
            }

            // Menyiapkan jumlah hasil pengembalian.
            $jumlahDikembalikan = 0;

            $jumlahHilang = 0;

            $jumlahKerusakan = 0;

            // Menentukan tingkatan kondisi unit.
            $tingkatKondisi = [
                'Baik' => 0,
                'Rusak Ringan' => 1,
                'Rusak Berat' => 2
            ];

            // Memproses setiap unit inventaris.
            foreach ($pengembalianValid as $item) {

                $idAlokasi = $item['id_alokasi'];

                $idUnit = $item['id_unit'];

                $statusPengembalian =
                    $item['status_pengembalian'];

                $hasilKondisi =
                    $item['hasil_kondisi'];

                // Catatan unit hilang disimpan
                // pada detail pengembalian.
                $catatanDetail =
                    $statusPengembalian === 'Hilang'
                        ? $item['catatan']
                        : null;

                // Menyimpan detail pengembalian.
                $idDetailPengembalian =
                    $this->pengembalianModel
                        ->createDetailPengembalian(
                            $idPengembalian,
                            $idAlokasi,
                            $statusPengembalian,
                            $catatanDetail
                        );

                if ($idDetailPengembalian <= 0) {
                    throw new RuntimeException(
                        'Detail pengembalian gagal disimpan.'
                    );
                }

                // Memproses unit yang kembali.
                if (
                    $statusPengembalian
                    === 'Dikembalikan'
                ) {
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

                        $fotoTersimpan[] =
                            $lokasiFotoBukti;
                    }

                    // Menyimpan pemeriksaan fisik
                    // setelah pengembalian.
                    $idPemeriksaan =
                        $this->pemeriksaanModel
                            ->createPemeriksaan(
                                $idAlokasi,
                                $idPetugas,
                                'Setelah Pengembalian',
                                $hasilKondisi,
                                $item['catatan'],
                                $lokasiFotoBukti
                            );

                    if ($idPemeriksaan <= 0) {
                        throw new RuntimeException(
                            'Pemeriksaan pengembalian '
                            . 'gagal disimpan.'
                        );
                    }

                    // Membandingkan tingkat kondisi
                    // sebelum dan setelah penyewaan.
                    if (
                        $tingkatKondisi[$hasilKondisi]
                        > $tingkatKondisi[
                            $item['kondisi_sebelum']
                        ]
                    ) {
                        $jumlahKerusakan++;
                    }

                    // Menentukan status operasional baru.
                    $statusOperasionalBaru =
                        $hasilKondisi === 'Rusak Berat'
                            ? 'Perawatan'
                            : 'Siap';

                    // Memeriksa perubahan kondisi
                    // dan status operasional.
                    if (
                        $item['kondisi_unit_saat_ini']
                            !== $hasilKondisi

                        || $item['status_operasional_saat_ini']
                            !== $statusOperasionalBaru
                    ) {
                        $berhasil =
                            $this->pengembalianModel
                                ->updateUnitSetelahPengembalian(
                                    $idUnit,
                                    $idAlokasi,
                                    $statusPengembalian,
                                    $hasilKondisi
                                );

                        if (!$berhasil) {
                            throw new RuntimeException(
                                'Kondisi unit gagal diperbarui.'
                            );
                        }
                    }

                    $jumlahDikembalikan++;

                } else {

                    // Unit hilang tidak memiliki
                    // pemeriksaan fisik pengembalian.
                    if (
                        $item['status_operasional_saat_ini']
                        !== 'Hilang'
                    ) {
                        $berhasil =
                            $this->pengembalianModel
                                ->updateUnitSetelahPengembalian(
                                    $idUnit,
                                    $idAlokasi,
                                    'Hilang'
                                );

                        if (!$berhasil) {
                            throw new RuntimeException(
                                'Status unit hilang gagal diperbarui.'
                            );
                        }
                    }

                    $jumlahHilang++;
                }

                // Memperbarui status alokasi unit.
                $berhasil = $this->pengembalianModel
                    ->updateStatusAlokasi(
                        $idAlokasi,
                        $statusPengembalian
                    );

                if (!$berhasil) {
                    throw new RuntimeException(
                        'Status alokasi gagal diperbarui.'
                    );
                }
            }

            // Menghitung unit yang masih dipinjam.
            $jumlahBelumKembali =
                $this->pengembalianModel
                    ->getJumlahUnitBelumKembali(
                        $idPenyewaan
                    );

            // Status penyewaan hanya berubah apabila
            // seluruh unit telah diproses.
            if ($jumlahBelumKembali === 0) {

                $berhasil = $this->pengembalianModel
                    ->ubahStatusDikembalikan(
                        $idPenyewaan
                    );

                if (!$berhasil) {
                    throw new RuntimeException(
                        'Status penyewaan gagal diperbarui.'
                    );
                }

                // Menyiapkan catatan perubahan status.
                $catatanRiwayat =
                    'Seluruh unit penyewaan telah diproses. '
                    . 'Pada pengembalian terakhir, '
                    . 'unit dikembalikan: '
                    . $jumlahDikembalikan
                    . ', unit hilang: '
                    . $jumlahHilang
                    . ', unit mengalami penurunan kondisi: '
                    . $jumlahKerusakan
                    . ', keterlambatan: '
                    . $jumlahHariTerlambat
                    . ' hari.';

                // Mencatat perubahan status penyewaan.
                $berhasil = $this->penyewaanModel
                    ->createRiwayatStatus(
                        $idPenyewaan,
                        $idPetugas,
                        'Aktif',
                        'Dikembalikan',
                        $catatanRiwayat
                    );

                if (!$berhasil) {
                    throw new RuntimeException(
                        'Riwayat status gagal disimpan.'
                    );
                }
            }

            // Menyiapkan catatan riwayat status.
            $catatanRiwayat =
                'Pengembalian diproses oleh Petugas Gudang. '
                . 'Unit dikembalikan: '
                . $jumlahDikembalikan
                . ', unit hilang: '
                . $jumlahHilang
                . ', unit mengalami penurunan kondisi: '
                . $jumlahKerusakan
                . ', keterlambatan: '
                . $jumlahHariTerlambat
                . ' hari.';

            // Mencatat riwayat perubahan status.
            $berhasil = $this->penyewaanModel
                ->createRiwayatStatus(
                    $idPenyewaan,
                    $idPetugas,
                    'Aktif',
                    'Dikembalikan',
                    $catatanRiwayat
                );

            if (!$berhasil) {
                throw new RuntimeException(
                    'Riwayat status gagal disimpan.'
                );
            }

            // Menyimpan seluruh perubahan database.
            $this->connection->commit();

            return [
                'success' => true,

                'message' =>
                    $jumlahBelumKembali > 0
                        ? 'Pengembalian sebagian berhasil. '
                            . 'Masih terdapat '
                            . $jumlahBelumKembali
                            . ' unit yang belum dikembalikan.'
                        : 'Seluruh pengembalian peralatan '
                            . 'berhasil diproses.',

                'errors' => [],

                'id_pengembalian' => $idPengembalian,

                'kode_pengembalian' => $kodePengembalian,

                'jumlah_dikembalikan' =>
                    $jumlahDikembalikan,

                'jumlah_hilang' => $jumlahHilang,

                'jumlah_kerusakan' => $jumlahKerusakan,

                'jumlah_hari_terlambat' =>
                    $jumlahHariTerlambat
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

            // Membatalkan seluruh transaksi.
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            // Membersihkan foto pengembalian.
            $this->bersihkanFoto($fotoTersimpan);

            // Mencatat kesalahan sistem.
            error_log(
                'Gagal memproses pengembalian: '
                . $e->getMessage()
            );

            return $this->hasilGagal(
                'Terjadi kesalahan saat memproses pengembalian. '
                . 'Silakan coba kembali.'
            );
        }
    }

    /**
     * Membersihkan foto apabila proses
     * pengembalian gagal disimpan.
     */
    private function bersihkanFoto(
        array $daftarFoto
    ): void {
        foreach ($daftarFoto as $namaFile) {

            try {

                if (!$this->uploadService->hapus($namaFile)) {

                    error_log(
                        'Foto pengembalian gagal dibersihkan: '
                        . $namaFile
                    );
                }

            } catch (Throwable $e) {

                error_log(
                    'Kesalahan pembersihan foto pengembalian: '
                    . $e->getMessage()
                );
            }
        }
    }
        /**
     * Mengambil foto bukti pemeriksaan
     * sebelum penyerahan atau setelah pengembalian.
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

        if ($pemeriksaan === null) {
            return null;
        }

        // Memvalidasi jenis pemeriksaan.
        if (!in_array(
            $pemeriksaan['jenis_pemeriksaan'],
            [
                'Sebelum Penyerahan',
                'Setelah Pengembalian'
            ],
            true
        )) {
            return null;
        }

        // Mengambil nama file foto.
        $namaFile =
            $pemeriksaan['lokasi_foto_bukti'] ?? '';

        if (
            !is_string($namaFile)
            || $namaFile === ''
        ) {
            return null;
        }

        // Mengambil lokasi penyimpanan privat.
        $path = $this->uploadService
            ->getPath(
                $namaFile
            );

        if ($path === null) {
            return null;
        }

        // Memeriksa MIME type file.
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $mime = $finfo->file($path);

        // Memastikan file merupakan gambar
        // dengan format yang diizinkan.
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

        // Mengembalikan informasi foto.
        return [
            'path' => $path,

            'mime' => $mime,

            'nama_file' => $namaFile
        ];
    }
}