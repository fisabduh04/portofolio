<?php

namespace App\Services;

use App\Models\BukuTamu;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use JsonException;
use RuntimeException;

class BukuTamuSignatureStorage
{
    public function __construct(private GoogleDriveClient $drive) {}

    public function render(string $payload, string $field = 'signature'): string
    {
        $error = [$field => 'Tanda tangan tidak valid atau kosong. Hapus lalu gambar ulang di area tanda tangan.'];
        if (strlen($payload) > 100000) {
            throw ValidationException::withMessages($error);
        }
        try {
            $strokes = json_decode($payload, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages($error);
        }
        if (! is_array($strokes) || ! array_is_list($strokes) || count($strokes) < 1 || count($strokes) > 24) {
            throw ValidationException::withMessages($error);
        }
        $count = 0;
        $length = 0.0;
        foreach ($strokes as $stroke) {
            if (! is_array($stroke) || ! array_is_list($stroke) || count($stroke) < 2) {
                throw ValidationException::withMessages($error);
            }
            $previous = null;
            foreach ($stroke as $point) {
                if (++$count > 2000 || ! is_array($point) || ! array_is_list($point) || count($point) !== 2
                    || ! (is_int($point[0]) || is_float($point[0])) || ! (is_int($point[1]) || is_float($point[1]))
                    || ! is_finite((float) $point[0]) || ! is_finite((float) $point[1])
                    || $point[0] < 0 || $point[0] > 800 || $point[1] < 0 || $point[1] > 240) {
                    throw ValidationException::withMessages($error);
                }
                if ($previous !== null) {
                    $length += hypot($point[0] - $previous[0], $point[1] - $previous[1]);
                }
                $previous = $point;
            }
        }
        if ($length < 12) {
            throw ValidationException::withMessages($error);
        }
        $canvas = imagecreatetruecolor(800, 240);
        if ($canvas === false) {
            throw new RuntimeException('Area tanda tangan tidak dapat dibuat.');
        }
        try {
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            $ink = imagecolorallocate($canvas, 15, 23, 42);
            imagesetthickness($canvas, 3);
            imageantialias($canvas, true);
            // Hanya koordinat terbatas yang digambar ulang; gambar/data URL dari browser tidak pernah dipercaya.
            foreach ($strokes as $stroke) {
                for ($index = 1; $index < count($stroke); $index++) {
                    imageline($canvas, (int) round($stroke[$index - 1][0]), (int) round($stroke[$index - 1][1]),
                        (int) round($stroke[$index][0]), (int) round($stroke[$index][1]), $ink);
                }
            }
            ob_start();
            try {
                if (! imagepng($canvas, null, 6)) {
                    throw new RuntimeException('Tanda tangan tidak dapat dibuat.');
                }

                return (string) ob_get_contents();
            } finally {
                ob_end_clean();
            }
        } finally {
            imagedestroy($canvas);
        }
    }

    public function store(BukuTamu $visit, string $contents, bool $guardian = false): void
    {
        $prefix = $guardian ? 'guardian_signature' : 'signature';
        try {
            $id = $this->drive->generateId();
            $visit->forceFill([$prefix.'_file_id' => $id, $prefix.'_status' => 'uploading',
                $prefix.'_size' => strlen($contents), $prefix.'_sha256' => hash('sha256', $contents)])->save();
            $this->drive->uploadGuestSignature($id, $visit->reference().($guardian ? '_tanda-tangan-wali.png' : '_tanda-tangan.png'), $contents);
            $visit->forceFill([$prefix.'_status' => 'ready'])->save();
        } catch (RuntimeException $exception) {
            $visit->forceFill([$prefix.'_status' => 'failed'])->save();
            Log::warning('Tanda tangan buku tamu belum tersimpan', ['visit_id' => $visit->public_id, 'exception_type' => $exception::class]);
        }
    }

    public function download(BukuTamu $visit, bool $guardian = false): string
    {
        $prefix = $guardian ? 'guardian_signature' : 'signature';
        if (! $visit->{$prefix.'_file_id'} || ! $visit->{$prefix.'_size'} || ! $visit->{$prefix.'_sha256'}) {
            throw new RuntimeException('Dokumentasi tanda tangan belum tersedia.');
        }

        return $this->drive->download($visit->{$prefix.'_file_id'}, $visit->{$prefix.'_size'}, $visit->{$prefix.'_sha256'});
    }
}
