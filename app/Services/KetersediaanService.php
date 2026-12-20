<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Ketersediaan.php';

class KetersediaanService
{
    private Ketersediaan $ketersediaanModel;

    private const MAX_LANGKAH_PENCARIAN = 100000;
    private const MAX_SLOT_RESERVASI = 200;

    private int $jumlahLangkah = 0;

    public function __construct(PDO $connection)
    {
        $this->ketersediaanModel = new Ketersediaan(
            $connection
        );
    }

    /**
     * Memeriksa ketersediaan peralatan berdasarkan
     * jumlah unit dan periode penyewaan.
     */
        public function cekKetersediaan(
        int $idPeralatan,
        string $tanggalMulai,
        string $tanggalSelesai,
        int $jumlah = 1,
        ?int $excludeIdPenyewaan = null
    ): array {
        return $this->periksaKetersediaan(
            $idPeralatan,
            $tanggalMulai,
            $tanggalSelesai,
            $jumlah,
            $excludeIdPenyewaan
        );
    }

    /**
     * Memeriksa kelayakan reservasi setelah
     * pemilihan unit fisik oleh Petugas Gudang.
     */
    public function cekKelayakanAlokasi(
        int $idPeralatan,
        string $tanggalMulai,
        string $tanggalSelesai
    ): array {
        $tanggalSelesai = trim($tanggalSelesai);

        if ($tanggalSelesai < date('Y-m-d')) {
            return $this->hasilGagal(
                'Periode penyewaan telah berakhir.'
            );
        }

        return $this->periksaKetersediaan(
            $idPeralatan,
            $tanggalMulai,
            $tanggalSelesai,
            0,
            null,
            true
        );
    }

    /**
     * Logika utama pemeriksaan ketersediaan
     * peralatan dan kelayakan reservasi.
     */
    private function periksaKetersediaan(
        int $idPeralatan,
        string $tanggalMulai,
        string $tanggalSelesai,
        int $jumlah,
        ?int $excludeIdPenyewaan = null,
        bool $periksaReservasiSaja = false
    ): array {
        $tanggalMulai = trim($tanggalMulai);
        $tanggalSelesai = trim($tanggalSelesai);

       $errors = $this->validasiInput(
            $idPeralatan,
            $tanggalMulai,
            $tanggalSelesai,
            $periksaReservasiSaja ? 1 : $jumlah,
            $periksaReservasiSaja
        );

        if (!empty($errors)) {
            return $this->hasilGagal(
                'Data pengecekan ketersediaan tidak valid.',
                $errors
            );
        }

        try {
            $peralatan =
                $this->ketersediaanModel->getPeralatan(
                    $idPeralatan
                );

            if ($peralatan === null) {
                return $this->hasilGagal(
                    'Peralatan tidak ditemukan.'
                );
            }

            if (
                (int) $peralatan['status_peralatan'] !== 1
                ||
                (int) $peralatan['status_kategori'] !== 1
            ) {
                return $this->hasilGagal(
                    'Peralatan tidak tersedia untuk disewakan.'
                );
            }

            $units =
                $this->ketersediaanModel->getUnitInventaris(
                    $idPeralatan
                );

            $reservasi =
                $this->ketersediaanModel
                    ->getReservasiAktif(
                        $idPeralatan,
                        $excludeIdPenyewaan
                    );

            $alokasi =
                $this->ketersediaanModel
                    ->getAlokasiPenyewaan(
                        $idPeralatan,
                        $excludeIdPenyewaan
                    );

            $belumKembali =
                $this->ketersediaanModel
                    ->getUnitBelumKembali(
                        $idPeralatan
                    );

            $jadwalUnit = [];
            $jumlahUnitLayak = 0;

            /*
             * Membentuk daftar unit yang layak.
             */
            foreach ($units as $unit) {
                if (!$this->unitLayak($unit)) {
                    continue;
                }

                $idUnit = (int) $unit['id_unit'];

                $jadwalUnit[$idUnit] = [];

                $jumlahUnitLayak++;
            }

            /*
             * Mengelompokkan riwayat alokasi
             * berdasarkan detail penyewaan.
             */
            $alokasiPerDetail = [];

            foreach ($alokasi as $item) {
                $idDetail = (int)
                    $item['id_detail_penyewaan'];

                $alokasiPerDetail[$idDetail][] = $item;
            }

            /*
             * Memasukkan jadwal alokasi fisik yang
             * masih berlaku.
             */
            foreach ($alokasi as $item) {
                $idUnit = (int) $item['id_unit'];

                if (!array_key_exists(
                    $idUnit,
                    $jadwalUnit
                )) {
                    continue;
                }

                if (!in_array(
                    $item['status_alokasi'],
                    ['Dipesan', 'Diserahkan'],
                    true
                )) {
                    continue;
                }

                $jadwalUnit[$idUnit][] = [
                    'mulai' => $item['tanggal_mulai'],
                    'selesai' => $item['tanggal_selesai']
                ];
            }

            /*
             * Unit yang terlambat dikembalikan
             * diblokir sampai benar-benar diterima.
             */
            $hariIni = date('Y-m-d');

            foreach ($belumKembali as $item) {
                $idUnit = (int) $item['id_unit'];

                if (
                    $excludeIdPenyewaan !== null
                    &&
                    (int) $item['id_penyewaan']
                        === $excludeIdPenyewaan
                ) {
                    continue;
                }

                if (!array_key_exists(
                    $idUnit,
                    $jadwalUnit
                )) {
                    continue;
                }

                if ($item['tanggal_selesai'] < $hariIni) {
                    $jadwalUnit[$idUnit][] = [
                        'mulai' => $hariIni,
                        'selesai' => '9999-12-31'
                    ];
                } else {
                    $jadwalUnit[$idUnit][] = [
                        'mulai' => $item['tanggal_mulai'],
                        'selesai' => $item['tanggal_selesai']
                    ];
                }
            }

            /*
             * Menghitung reservasi yang belum
             * mendapatkan unit fisik.
             */
            $reservasiBelumDialokasikan = [];

            foreach ($reservasi as $item) {
                $idDetail = (int)
                    $item['id_detail_penyewaan'];

                $jumlahDipesan = (int) $item['jumlah'];

                $alokasiDetail =
                    $alokasiPerDetail[$idDetail] ?? [];

                $jumlahSudahDitangani = 0;

                foreach ($alokasiDetail as $detail) {
                    if (in_array(
                        $detail['status_alokasi'],
                        [
                            'Dipesan',
                            'Diserahkan',
                            'Dikembalikan',
                            'Hilang'
                        ],
                        true
                    )) {
                        $jumlahSudahDitangani++;
                    }
                }

                $sisaReservasi = max(
                    0,
                    $jumlahDipesan
                        - $jumlahSudahDitangani
                );

                if ($sisaReservasi === 0) {
                    continue;
                }

                $reservasiBelumDialokasikan[] = [
                    'mulai' => $item['tanggal_mulai'],
                    'selesai' => $item['tanggal_selesai'],
                    'jumlah' => $sisaReservasi
                ]; 
            }
            
            /*
             * Menyaring reservasi yang berkaitan
             * dengan periode permintaan baru.
             */
            $reservasiTerkait =
                $this->filterReservasiTerkait(
                    $reservasiBelumDialokasikan,
                    $tanggalMulai,
                    $tanggalSelesai
                );

            $reservasiBelumDialokasikan = [];
            $jumlahSlot = 0;

            /*
             * Mengembangkan reservasi terkait
             * menjadi slot penempatan unit.
             */
            foreach ($reservasiTerkait as $item) {
                $jumlahSlot += (int) $item['jumlah'];

                $this->periksaBatasReservasi(
                    $jumlahSlot
                );

                for (
                    $i = 0;
                    $i < (int) $item['jumlah'];
                    $i++
                ) {
                    $reservasiBelumDialokasikan[] = [
                        'mulai' => $item['mulai'],
                        'selesai' => $item['selesai']
                    ];
                }
            }

            /*
             * Mereset penghitung langkah untuk
             * setiap pemeriksaan ketersediaan.
             */
            $this->jumlahLangkah = 0;
                        /*
             * Memeriksa kelayakan reservasi yang sudah ada
             * tanpa menambahkan permintaan penyewaan baru.
             */
            if ($periksaReservasiSaja) {

                $reservasiLayak =
                    $this->periksaPenempatanReservasi(
                        $jadwalUnit,
                        $reservasiBelumDialokasikan
                    );

                return [
                    'success' => true,

                    'tersedia' => $reservasiLayak,

                    'message' => $reservasiLayak
                        ? 'Alokasi unit tidak mengganggu '
                            . 'reservasi penyewaan lainnya.'
                        : 'Pemilihan unit menyebabkan '
                            . 'reservasi lain tidak dapat dipenuhi.',

                    'jumlah_tersedia' => 0,

                    'errors' => []
                ];
            }

            /*
             * Menghitung batas jumlah unit yang
             * bebas dari alokasi fisik tetap.
             */
            $batasKetersediaan = 0;

            foreach ($jadwalUnit as $jadwal) {
                if ($this->periodeBebas(
                    $jadwal,
                    $tanggalMulai,
                    $tanggalSelesai
                )) {
                    $batasKetersediaan++;
                }
            }

            /*
             * Menghitung jumlah maksimum unit
             * yang masih dapat dipesan tanpa
             * mengganggu reservasi sebelumnya.
             */
            $jumlahTersedia =
                $this->hitungJumlahTersedia(
                    $jadwalUnit,
                    $reservasiBelumDialokasikan,
                    $tanggalMulai,
                    $tanggalSelesai,
                    $batasKetersediaan
                );

            $durasi = $this->hitungDurasi(
                $tanggalMulai,
                $tanggalSelesai
            );

            /*
             * Estimasi biaya sewa.
             * Nilai transaksi final nantinya
             * dihitung dan divalidasi kembali.
             */
            $hargaPerHari = (float)
                $peralatan['harga_sewa_per_hari'];

            $totalBiaya = round(
                $hargaPerHari * $jumlah * $durasi,
                2
            );

            $tersedia = $jumlah <= $jumlahTersedia;

            return [
                'success' => true,

                'tersedia' => $tersedia,

                'message' => $tersedia
                    ? 'Peralatan tersedia pada periode '
                        . 'yang dipilih.'
                    : 'Jumlah unit yang tersedia '
                        . 'tidak mencukupi.',

                'id_peralatan' => $idPeralatan,

                'nama_peralatan' =>
                    $peralatan['nama_peralatan'],

                'tanggal_mulai' => $tanggalMulai,

                'tanggal_selesai' => $tanggalSelesai,

                'durasi_hari' => $durasi,

                'jumlah_diminta' => $jumlah,

                'jumlah_unit_fisik' => count($units),

                'jumlah_unit_layak' => $jumlahUnitLayak,

                'jumlah_tersedia' => $jumlahTersedia,

                'harga_sewa_per_hari' =>
                    $hargaPerHari,

                'estimasi_total_biaya' =>
                    $totalBiaya,

                'errors' => []
            ];

        } catch (LengthException $e) {
            error_log(
                'Batas algoritma ketersediaan: '
                . $e->getMessage()
            );

            return $this->hasilGagal(
                'Pemeriksaan ketersediaan belum dapat '
                . 'diselesaikan. Silakan hubungi petugas.'
            );

        } catch (PDOException $e) {
            error_log(
                'KetersediaanService: '
                . $e->getMessage()
            );

            return $this->hasilGagal(
                'Terjadi kesalahan saat memeriksa '
                . 'ketersediaan peralatan.'
            );
        }
    }

    /**
     * Memeriksa apakah dua periode bertabrakan.
     * Batas tanggal bersifat inklusif.
     */
    public function periodeBertabrakan(
        string $mulaiLama,
        string $selesaiLama,
        string $mulaiBaru,
        string $selesaiBaru
    ): bool {
        return $mulaiLama <= $selesaiBaru
            && $selesaiLama >= $mulaiBaru;
    }

    /**
     * Menghitung durasi sewa secara inklusif.
     */
    public function hitungDurasi(
        string $tanggalMulai,
        string $tanggalSelesai
    ): int {
        if (
            !$this->tanggalValid($tanggalMulai)
            ||
            !$this->tanggalValid($tanggalSelesai)
            ||
            $tanggalSelesai < $tanggalMulai
        ) {
            throw new InvalidArgumentException(
                'Periode penyewaan tidak valid.'
            );
        }

        $mulai = new DateTimeImmutable(
            $tanggalMulai
        );

        $selesai = new DateTimeImmutable(
            $tanggalSelesai
        );

        return (int) $mulai
            ->diff($selesai)
            ->days + 1;
    }

    /**
     * Memeriksa kelayakan kondisi dan
     * status operasional unit.
     */
    private function unitLayak(array $unit): bool
    {
        return $unit['status_operasional'] === 'Siap'
            && in_array(
                $unit['kondisi_unit'],
                ['Baik', 'Rusak Ringan'],
                true
            );
    }

    /**
     * Memeriksa apakah sebuah unit bebas
     * sepanjang periode yang diminta.
     */
    private function periodeBebas(
        array $jadwal,
        string $tanggalMulai,
        string $tanggalSelesai
    ): bool {
        foreach ($jadwal as $periode) {
            if ($this->periodeBertabrakan(
                $periode['mulai'],
                $periode['selesai'],
                $tanggalMulai,
                $tanggalSelesai
            )) {
                return false;
            }
        }

        return true;
    }

    /**
     * Memilih reservasi yang memiliki hubungan
     * periode langsung maupun tidak langsung
     * dengan permintaan penyewaan baru.
     */
    private function filterReservasiTerkait(
        array $reservasi,
        string $tanggalMulai,
        string $tanggalSelesai
    ): array {
        $rentangMulai = $tanggalMulai;
        $rentangSelesai = $tanggalSelesai;

        $terpilih = [];

        do {
            $adaPerubahan = false;

            foreach ($reservasi as $index => $item) {
                if (isset($terpilih[$index])) {
                    continue;
                }

                if (!$this->periodeBertabrakan(
                    $item['mulai'],
                    $item['selesai'],
                    $rentangMulai,
                    $rentangSelesai
                )) {
                    continue;
                }

                $terpilih[$index] = $item;

                if ($item['mulai'] < $rentangMulai) {
                    $rentangMulai = $item['mulai'];
                }

                if ($item['selesai'] > $rentangSelesai) {
                    $rentangSelesai = $item['selesai'];
                }

                $adaPerubahan = true;
            }

        } while ($adaPerubahan);

        return array_values($terpilih);
    }

    /**
     * Membatasi jumlah slot yang diproses
     * oleh algoritma pencarian kombinasi.
     */
    private function periksaBatasReservasi(
        int $jumlahSlot
    ): void {
        if ($jumlahSlot > self::MAX_SLOT_RESERVASI) {
            throw new LengthException(
                'Jumlah slot reservasi melebihi '
                . 'batas pemeriksaan algoritma.'
            );
        }
    }

    /**
     * Menghitung langkah pencarian backtracking.
     */
    private function tambahLangkahPencarian(): void
    {
        $this->jumlahLangkah++;

        if (
            $this->jumlahLangkah
                > self::MAX_LANGKAH_PENCARIAN
        ) {
            throw new LengthException(
                'Batas langkah pencarian '
                . 'ketersediaan tercapai.'
            );
        }
    }

    /**
     * Menghitung kapasitas maksimum menggunakan
     * binary search dan pemeriksaan penempatan.
     */
    private function hitungJumlahTersedia(
        array $jadwalUnit,
        array $reservasi,
        string $tanggalMulai,
        string $tanggalSelesai,
        int $batasKetersediaan
    ): int {
        if ($batasKetersediaan <= 0) {
            return 0;
        }

        $bawah = 1;
        $atas = $batasKetersediaan;
        $maksimum = 0;

        while ($bawah <= $atas) {
            $tengah = intdiv(
                $bawah + $atas,
                2
            );

            $this->periksaBatasReservasi(
                count($reservasi) + $tengah
            );

            $permintaan = $reservasi;

            /*
             * Setiap unit yang diminta
             * membutuhkan satu slot penempatan.
             */
            for ($i = 0; $i < $tengah; $i++) {
                $permintaan[] = [
                    'mulai' => $tanggalMulai,
                    'selesai' => $tanggalSelesai
                ];
            }

            /*
             * Menentukan urutan pemeriksaan
             * berdasarkan jumlah kandidat unit.
             */
            foreach ($permintaan as &$item) {
                $jumlahKandidat = 0;

                foreach ($jadwalUnit as $jadwal) {
                    if ($this->periodeBebas(
                        $jadwal,
                        $item['mulai'],
                        $item['selesai']
                    )) {
                        $jumlahKandidat++;
                    }
                }

                $item['jumlah_kandidat'] =
                    $jumlahKandidat;
            }

            unset($item);

            usort(
                $permintaan,
                static function (
                    array $a,
                    array $b
                ): int {
                    $hasil =
                        $a['jumlah_kandidat']
                        <=>
                        $b['jumlah_kandidat'];

                    if ($hasil !== 0) {
                        return $hasil;
                    }

                    $hasil = strcmp(
                        $a['mulai'],
                        $b['mulai']
                    );

                    if ($hasil !== 0) {
                        return $hasil;
                    }

                    return strcmp(
                        $b['selesai'],
                        $a['selesai']
                    );
                }
            );

            $jadwalSimulasi = $jadwalUnit;

            $dapatDitempatkan =
                $this->tempatkanReservasi(
                    $permintaan,
                    $jadwalSimulasi,
                    0
                );

            if ($dapatDitempatkan) {
                $maksimum = $tengah;
                $bawah = $tengah + 1;
            } else {
                $atas = $tengah - 1;
            }
        }

        return $maksimum;
    }

    /**
     * Algoritma backtracking.
     *
     * Mencari kombinasi penempatan reservasi
     * tanpa mengubah alokasi fisik yang sudah ada.
     */
    private function tempatkanReservasi(
        array $permintaan,
        array &$jadwalUnit,
        int $index
    ): bool {
        $this->tambahLangkahPencarian();

        if ($index >= count($permintaan)) {
            return true;
        }

        $item = $permintaan[$index];

        if ($item['jumlah_kandidat'] === 0) {
            return false;
        }

        /*
         * Menghindari pengulangan pemeriksaan
         * pada unit dengan jadwal identik.
         */
        $jadwalDiperiksa = [];

        foreach (array_keys($jadwalUnit) as $idUnit) {
            $jadwal = $jadwalUnit[$idUnit];

            if (!$this->periodeBebas(
                $jadwal,
                $item['mulai'],
                $item['selesai']
            )) {
                continue;
            }

            $signature = serialize($jadwal);

            if (isset(
                $jadwalDiperiksa[$signature]
            )) {
                continue;
            }

            $jadwalDiperiksa[$signature] = true;

            /*
             * Menempatkan reservasi sementara.
             */
            $jadwalUnit[$idUnit][] = [
                'mulai' => $item['mulai'],
                'selesai' => $item['selesai']
            ];

            /*
             * Melanjutkan ke reservasi berikutnya.
             */
            if ($this->tempatkanReservasi(
                $permintaan,
                $jadwalUnit,
                $index + 1
            )) {
                return true;
            }

            /*
             * Backtrack apabila pilihan unit
             * tidak menghasilkan solusi.
             */
            array_pop($jadwalUnit[$idUnit]);
        }

        return false;
    }

    /**
     * Memvalidasi seluruh input pengecekan.
     */
    private function validasiInput(
        int $idPeralatan,
        string $tanggalMulai,
        string $tanggalSelesai,
        int $jumlah,
        bool $izinkanMulaiLampau = false
    ): array {
        $errors = [];

        if ($idPeralatan <= 0) {
            $errors['id_peralatan'] =
                'Peralatan tidak valid.';
        }

        if ($jumlah <= 0) {
            $errors['jumlah'] =
                'Jumlah peralatan minimal 1 unit.';
        }

        if (!$this->tanggalValid($tanggalMulai)) {
            $errors['tanggal_mulai'] =
                'Tanggal mulai tidak valid.';
        }

        if (!$this->tanggalValid($tanggalSelesai)) {
            $errors['tanggal_selesai'] =
                'Tanggal selesai tidak valid.';
        }

        if (
            !$izinkanMulaiLampau
            &&
            !isset($errors['tanggal_mulai'])
            &&
            $tanggalMulai < date('Y-m-d')
        ) {
            $errors['tanggal_mulai'] =
                'Tanggal mulai tidak boleh '
                . 'sebelum hari ini.';
        }

        if (
            !isset($errors['tanggal_mulai'])
            &&
            !isset($errors['tanggal_selesai'])
            &&
            $tanggalSelesai < $tanggalMulai
        ) {
            $errors['tanggal_selesai'] =
                'Tanggal selesai tidak boleh '
                . 'sebelum tanggal mulai.';
        }

        return $errors;
    }

    /**
     * Memvalidasi format dan nilai tanggal.
     */
    private function tanggalValid(
        string $tanggal
    ): bool {
        if (!preg_match(
            '/\A\d{4}-\d{2}-\d{2}\z/',
            $tanggal
        )) {
            return false;
        }

        [$tahun, $bulan, $hari] = array_map(
            'intval',
            explode('-', $tanggal)
        );

        return $tahun >= 1000
            && $tahun <= 9999
            && checkdate(
                $bulan,
                $hari,
                $tahun
            );
    }

    /**
     * Membentuk respons apabila pemeriksaan gagal.
     */
    private function hasilGagal(
        string $message,
        array $errors = []
    ): array {
        return [
            'success' => false,
            'tersedia' => false,
            'message' => $message,
            'jumlah_tersedia' => 0,
            'errors' => $errors
        ];
    }
        /**
     * Memeriksa apakah seluruh slot reservasi terkait
     * dapat ditempatkan pada unit yang masih tersedia.
     */
    private function periksaPenempatanReservasi(
        array $jadwalUnit,
        array $permintaan
    ): bool {
        // Tidak ada reservasi tersisa.
        if (empty($permintaan)) {
            return true;
        }

        // Membatasi jumlah slot yang diperiksa.
        $this->periksaBatasReservasi(
            count($permintaan)
        );

        // Menghitung jumlah kandidat setiap reservasi.
        foreach ($permintaan as &$item) {

            $jumlahKandidat = 0;

            foreach ($jadwalUnit as $jadwal) {

                if ($this->periodeBebas(
                    $jadwal,
                    $item['mulai'],
                    $item['selesai']
                )) {
                    $jumlahKandidat++;
                }
            }

            $item['jumlah_kandidat'] =
                $jumlahKandidat;
        }

        unset($item);

        // Mendahulukan reservasi dengan
        // jumlah kandidat unit paling sedikit.
        usort(
            $permintaan,
            static function (
                array $a,
                array $b
            ): int {
                $hasil =
                    $a['jumlah_kandidat']
                    <=>
                    $b['jumlah_kandidat'];

                if ($hasil !== 0) {
                    return $hasil;
                }

                $hasil = strcmp(
                    $a['mulai'],
                    $b['mulai']
                );

                if ($hasil !== 0) {
                    return $hasil;
                }

                return strcmp(
                    $b['selesai'],
                    $a['selesai']
                );
            }
        );

        // Memeriksa kombinasi penempatan
        // menggunakan algoritma Backtracking.
        return $this->tempatkanReservasi(
            $permintaan,
            $jadwalUnit,
            0
        );
    }
}