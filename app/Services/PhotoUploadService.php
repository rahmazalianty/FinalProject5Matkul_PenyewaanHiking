<?php

declare(strict_types=1);

class PhotoUploadService
{
    private const MAX_SIZE = 2 * 1024 * 1024;

    private const UPLOAD_PATH = 'uploads/peralatan/';

    private const ALLOWED_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    private string $uploadDirectory;

    public function __construct()
    {
        $this->uploadDirectory =
            dirname(__DIR__, 2)
            . '/public/'
            . self::UPLOAD_PATH;
    }

    /**
     * Memvalidasi dan menyimpan foto peralatan.
     */
    public function upload(?array $file): array
    {
        // Foto bersifat opsional.
        if (
            $file === null
            || ($file['error'] ?? null)
                === UPLOAD_ERR_NO_FILE
        ) {
            return [
                'success' => true,
                'message' => 'Tidak ada foto yang diunggah.',
                'lokasi_foto' => null
            ];
        }

        // Memeriksa struktur data upload.
        if (
            !isset(
                $file['error'],
                $file['tmp_name'],
                $file['size']
            )
            || !is_int($file['error'])
            || !is_string($file['tmp_name'])
            || !is_int($file['size'])
        ) {
            return $this->gagal(
                'Data upload foto tidak valid.'
            );
        }

        // Memeriksa kesalahan upload PHP.
        if (
            $file['error'] === UPLOAD_ERR_INI_SIZE
            || $file['error'] === UPLOAD_ERR_FORM_SIZE
        ) {
            return $this->gagal(
                'Ukuran foto melebihi batas upload.'
            );
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return $this->gagal(
                'Foto gagal diunggah. Silakan coba kembali.'
            );
        }

        // Memastikan file berasal dari HTTP upload.
        $temporaryFile = $file['tmp_name'];

        if (!is_uploaded_file($temporaryFile)) {
            return $this->gagal(
                'File upload tidak valid.'
            );
        }

        // Memeriksa ukuran file aktual.
        $fileSize = filesize($temporaryFile);

        if ($fileSize === false || $fileSize <= 0) {
            return $this->gagal(
                'File foto kosong atau tidak dapat dibaca.'
            );
        }

        if ($fileSize > self::MAX_SIZE) {
            return $this->gagal(
                'Ukuran foto maksimal 2 MB.'
            );
        }

        // Memeriksa MIME type berdasarkan isi file.
        $fileInfo = new finfo(FILEINFO_MIME_TYPE);

        $mimeType = $fileInfo->file($temporaryFile);

        if (
            $mimeType === false
            || !isset(self::ALLOWED_TYPES[$mimeType])
        ) {
            return $this->gagal(
                'Format foto harus JPG, JPEG, PNG, atau WEBP.'
            );
        }

        // Memeriksa informasi gambar.
        $imageInfo = @getimagesize($temporaryFile);

        if (
            $imageInfo === false
            || ($imageInfo['mime'] ?? '') !== $mimeType
            || $imageInfo[0] <= 0
            || $imageInfo[1] <= 0
        ) {
            return $this->gagal(
                'File bukan gambar yang valid.'
            );
        }

        // Memeriksa folder penyimpanan.
        if (
            !is_dir($this->uploadDirectory)
            || !is_writable($this->uploadDirectory)
        ) {
            error_log(
                'PhotoUploadService: Folder tidak tersedia.'
            );

            return $this->gagal(
                'Folder penyimpanan foto tidak tersedia.'
            );
        }

        // Ekstensi ditentukan berdasarkan MIME type.
        $extension = self::ALLOWED_TYPES[$mimeType];

        // Membuat nama file acak sepanjang 32 karakter.
        do {
            $fileName = bin2hex(random_bytes(16))
                . '.'
                . $extension;

            $destination =
                $this->uploadDirectory . $fileName;

        } while (file_exists($destination));

        // Menyimpan file gambar.
        if (
            !move_uploaded_file(
                $temporaryFile,
                $destination
            )
        ) {
            return $this->gagal(
                'Foto gagal disimpan.'
            );
        }

        return [
            'success' => true,
            'message' => 'Foto berhasil diunggah.',
            'lokasi_foto' =>
                self::UPLOAD_PATH . $fileName
        ];
    }

    /**
     * Memeriksa format lokasi foto yang dikelola sistem.
     */
    public function isValidPath(
        ?string $lokasiFoto
    ): bool {
        if ($lokasiFoto === null) {
            return false;
        }

        return preg_match(
            '/\Auploads\/peralatan\/[a-f0-9]{32}\.(jpg|png|webp)\z/',
            $lokasiFoto
        ) === 1;
    }

    /**
     * Menghapus file foto yang dikelola sistem.
     */
    public function delete(
        ?string $lokasiFoto
    ): bool {
        // Tidak ada foto yang perlu dihapus.
        if ($lokasiFoto === null || $lokasiFoto === '') {
            return true;
        }

        // Mencegah penghapusan file di luar folder.
        if (!$this->isValidPath($lokasiFoto)) {
            return false;
        }

        $fileName = basename($lokasiFoto);

        $filePath =
            $this->uploadDirectory . $fileName;

        // Menolak symbolic link.
        if (is_link($filePath)) {
            return false;
        }

        // File sudah tidak tersedia.
        if (!file_exists($filePath)) {
            return true;
        }

        if (!is_file($filePath)) {
            return false;
        }

        // Menghapus file fisik.
        if (!@unlink($filePath)) {
            error_log(
                'PhotoUploadService: Foto gagal dihapus.'
            );

            return false;
        }

        return true;
    }

    /**
     * Menyeragamkan respons kegagalan upload.
     */
    private function gagal(
        string $message
    ): array {
        return [
            'success' => false,
            'message' => $message,
            'lokasi_foto' => null
        ];
    }
}