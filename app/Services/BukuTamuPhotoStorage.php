<?php

namespace App\Services;

use App\Models\BukuTamu;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class BukuTamuPhotoStorage
{
    public function __construct(private GoogleDriveClient $drive) {}

    public function normalize(UploadedFile $file): string
    {
        $contents = $file->getContent();
        $dimensions = @getimagesizefromstring($contents);
        if (! $dimensions || $dimensions[0] > 2048 || $dimensions[1] > 2048 || strlen($contents) > 2 * 1024 * 1024) {
            throw ValidationException::withMessages(['foto' => 'Foto maksimal 2 MB dan 2048 × 2048 piksel.']);
        }
        $source = @imagecreatefromstring($contents);
        if ($source === false) {
            throw ValidationException::withMessages(['foto' => 'Foto tidak dapat diproses.']);
        }
        $target = imagecreatetruecolor(imagesx($source), imagesy($source));
        try {
            imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
            imagecopy($target, $source, 0, 0, 0, 0, imagesx($source), imagesy($source));
            ob_start();
            try {
                // JPEG baru membuang EXIF, nama berkas asli, dan muatan tambahan dari foto sumber.
                if (! imagejpeg($target, null, 85)) {
                    throw new RuntimeException('Foto tidak dapat diproses.');
                }
                $normalized = (string) ob_get_contents();
            } finally {
                ob_end_clean();
            }
            if (strlen($normalized) > 2 * 1024 * 1024) {
                throw ValidationException::withMessages(['foto' => 'Hasil foto melebihi 2 MB. Pilih foto lebih kecil.']);
            }

            return $normalized;
        } finally {
            imagedestroy($target);
            imagedestroy($source);
        }
    }

    public function store(BukuTamu $visit, string $contents): void
    {
        try {
            $id = $this->drive->generateId();
            // Simpan ID sebelum jaringan dipanggil; respons ambigu tetap dapat diperiksa tanpa unggahan ganda.
            $visit->forceFill(['photo_file_id' => $id, 'photo_status' => 'uploading',
                'photo_size' => strlen($contents), 'photo_sha256' => hash('sha256', $contents)])->save();
            $this->drive->uploadGuestPhoto($id, $visit->reference().'.jpg', $contents);
            $visit->forceFill(['photo_status' => 'ready'])->save();
        } catch (RuntimeException $exception) {
            $visit->forceFill(['photo_status' => 'failed'])->save();
            Log::warning('Dokumentasi buku tamu belum tersimpan', ['visit_id' => $visit->public_id, 'exception_type' => $exception::class]);
        }
    }

    public function download(BukuTamu $visit): string
    {
        if (! $visit->photo_file_id || ! $visit->photo_size || ! $visit->photo_sha256) {
            throw new RuntimeException('Dokumentasi foto belum tersedia.');
        }

        return $this->drive->download($visit->photo_file_id, $visit->photo_size, $visit->photo_sha256);
    }
}
