<?php

declare(strict_types=1);

class PemeriksaanPhotoUploadService
{
    private string $directory;

    // Ukuran maksimal foto adalah 5 MB.
    private const MAX_SIZE = 5 * 1024 * 1024;

    // Format gambar yang diizinkan.
    private const ALLOWED_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    /**
     * Menentukan lokasi penyimpanan privat
     * foto bukti pemeriksaan peralatan.
     */
    public function __construct()
    {
        $this->directory = dirname(__DIR__, 4)
            . '/hiking_rental_private/bukti_pemeriksaan';
    }

    /**
     * Memvalidasi dan menyimpan foto pemeriksaan.
     */
    public function simpan(array $file): string
    {
        // Memeriksa keberhasilan upload.
        if (
            ($file['error'] ?? null)
            !== UPLOAD_ERR_OK
        ) {
            throw new InvalidArgumentException(
                'Foto bukti pemeriksaan gagal diunggah.'
            );
        }

        // Memeriksa sumber file upload.
        $tmpName = $file['tmp_name'] ?? '';

        if (
            !is_string($tmpName)
            || !is_uploaded_file($tmpName)
        ) {
            throw new InvalidArgumentException(
                'File foto pemeriksaan tidak valid.'
            );
        }

        // Memeriksa ukuran file.
        $size = filesize($tmpName);

        if (
            $size === false
            || $size <= 0
            || $size > self::MAX_SIZE
        ) {
            throw new InvalidArgumentException(
                'Ukuran foto pemeriksaan maksimal 5 MB.'
            );
        }

        // Memeriksa MIME type berdasarkan isi file.
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $mime = $finfo->file($tmpName);

        if (
            !is_string($mime)
            || !isset(self::ALLOWED_TYPES[$mime])
        ) {
            throw new InvalidArgumentException(
                'Foto pemeriksaan harus berformat JPG, PNG, atau WEBP.'
            );
        }

        // Memastikan file merupakan gambar valid.
        $informasiGambar = @getimagesize($tmpName);

        if (
            $informasiGambar === false
            || ($informasiGambar['mime'] ?? '') !== $mime
        ) {
            throw new InvalidArgumentException(
                'File bukan gambar pemeriksaan yang valid.'
            );
        }

        // Membuat direktori penyimpanan
        // apabila belum tersedia.
        if (!is_dir($this->directory)) {
            if (
                !@mkdir(
                    $this->directory,
                    0700,
                    true
                )
                && !is_dir($this->directory)
            ) {
                throw new RuntimeException(
                    'Direktori foto pemeriksaan gagal dibuat.'
                );
            }
        }

        // Memastikan direktori dapat ditulis.
        if (!is_writable($this->directory)) {
            throw new RuntimeException(
                'Direktori foto pemeriksaan tidak dapat ditulis.'
            );
        }

        // Membuat nama file acak.
        $extension = self::ALLOWED_TYPES[$mime];

        do {
            $namaFile = bin2hex(random_bytes(16))
                . '.'
                . $extension;

            $lokasi = $this->directory
                . '/'
                . $namaFile;

        } while (file_exists($lokasi));

        // Menyimpan foto ke direktori privat.
        if (!move_uploaded_file($tmpName, $lokasi)) {
            throw new RuntimeException(
                'Foto bukti pemeriksaan gagal disimpan.'
            );
        }

        return $namaFile;
    }

    /**
     * Mengambil lokasi penyimpanan foto pemeriksaan.
     */
    public function getPath(
        string $namaFile
    ): ?string {
        // Memastikan nama file sesuai format
        // yang dihasilkan oleh sistem.
        if (
            !preg_match(
                '/\A[a-f0-9]{32}\.(jpg|png|webp)\z/',
                $namaFile
            )
        ) {
            return null;
        }

        $path = $this->directory
            . '/'
            . $namaFile;

        // Memastikan file tersedia dan bukan symbolic link.
        if (
            !is_file($path)
            || is_link($path)
            || !is_readable($path)
        ) {
            return null;
        }

        return $path;
    }

    /**
     * Menghapus foto apabila penyimpanan
     * data pemeriksaan ke database gagal.
     */
    public function hapus(
        string $namaFile
    ): bool {
        $path = $this->getPath($namaFile);

        if ($path === null) {
            return false;
        }

        return unlink($path);
    }
}