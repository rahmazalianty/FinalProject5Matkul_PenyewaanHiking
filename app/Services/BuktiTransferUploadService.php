<?php

declare(strict_types=1);

class BuktiTransferUploadService
{
    private string $directory;

    private const MAX_SIZE = 5 * 1024 * 1024;

    private const ALLOWED_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    /**
     * Menentukan lokasi penyimpanan privat.
     */
    public function __construct()
    {
        $this->directory = dirname(__DIR__, 4)
            . '/hiking_rental_private/bukti_transfer';
    }

    /**
     * Memvalidasi dan menyimpan bukti transfer.
     */
    public function simpan(array $file): string
    {
        // Memeriksa keberhasilan upload.
        if (
            ($file['error'] ?? null)
            !== UPLOAD_ERR_OK
        ) {
            throw new InvalidArgumentException(
                'Bukti transfer wajib diunggah.'
            );
        }

        $tmpName = $file['tmp_name'] ?? '';

        if (
            !is_string($tmpName)
            || !is_uploaded_file($tmpName)
        ) {
            throw new InvalidArgumentException(
                'File bukti transfer tidak valid.'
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
                'Ukuran bukti transfer maksimal 5 MB.'
            );
        }

        // Memeriksa tipe MIME berdasarkan isi file.
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $mime = $finfo->file($tmpName);

        if (
            !is_string($mime)
            || !isset(self::ALLOWED_TYPES[$mime])
        ) {
            throw new InvalidArgumentException(
                'Bukti transfer harus berformat JPG, PNG, atau WEBP.'
            );
        }

        // Memastikan file merupakan gambar.
        $informasiGambar = @getimagesize($tmpName);

        if (
            $informasiGambar === false
            || ($informasiGambar['mime'] ?? '') !== $mime
        ) {
            throw new InvalidArgumentException(
                'File bukti transfer bukan gambar yang valid.'
            );
        }

        // Membuat direktori jika belum tersedia.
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
                    'Direktori bukti transfer gagal dibuat.'
                );
            }
        }

        if (!is_writable($this->directory)) {
            throw new RuntimeException(
                'Direktori penyimpanan tidak dapat ditulis.'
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

        // Menyimpan file.
        if (!move_uploaded_file($tmpName, $lokasi)) {
            throw new RuntimeException(
                'Bukti transfer gagal disimpan.'
            );
        }

        return $namaFile;
    }

    /**
     * Mengambil lokasi file bukti transfer.
     */
    public function getPath(
        string $namaFile
    ): ?string {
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

        if (!is_file($path) || is_link($path)) {
            return null;
        }

        return $path;
    }

    /**
     * Menghapus file apabila penyimpanan
     * pembayaran ke database gagal.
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