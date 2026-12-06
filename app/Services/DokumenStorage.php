<?php

namespace App\Services;

use App\Models\Dokumen;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class DokumenStorage
{
    public function __construct(private GoogleDriveClient $drive) {}

    /** @param array{judul: string, kategori: string, owner_type: string, owner_id: int|string} $data */
    public function store(UploadedFile $file, array $data, User $actor): Dokumen
    {
        [$contents, $extension, $mime] = $this->contents($file);
        $remoteId = $this->drive->generateId();
        $dokumen = new Dokumen;
        $dokumen->forceFill([
            'siswa_id' => $data['owner_type'] === 'siswa' ? (int) $data['owner_id'] : null,
            'pegawai_id' => $data['owner_type'] === 'pegawai' ? (int) $data['owner_id'] : null,
            'uploaded_by' => $actor->id,
            'judul' => $data['judul'], 'kategori' => $data['kategori'],
            'original_name' => Str::limit(preg_replace('/[\x00-\x1F\x7F\/\\\\]/u', '_', $file->getClientOriginalName()) ?: 'dokumen', 240, ''),
            'disk' => 'google_drive', 'path' => Str::uuid().'.'.$extension,
            'storage_file_id' => $remoteId, 'extension' => $extension, 'mime_type' => $mime,
            'size_bytes' => strlen($contents), 'sha256' => hash('sha256', $contents), 'status' => 'uploading',
        ]);
        // Catat ID sebelum mengunggah agar kegagalan jaringan tetap dapat direkonsiliasi.
        $dokumen->save();
        try {
            $owner = $dokumen->siswa_id !== null ? $dokumen->siswa : $dokumen->pegawai;
            $type = $dokumen->siswa_id !== null ? 'siswa' : 'pegawai';
            if ($owner === null) {
                throw new RuntimeException('Pemilik dokumen tidak ditemukan.');
            }
            $ownerName = $this->archiveName($type === 'siswa' ? $owner->nama : $owner->name, 'Tanpa Nama');
            $number = $this->archiveName($type === 'siswa' ? $owner->nipd : $owner->nuptk, strtoupper($type).'-'.$owner->id);
            $title = $this->archiveName($dokumen->judul, 'Dokumen');
            $this->drive->uploadForOwner($remoteId, $title.'_'.$ownerName.'.'.$extension, $mime, $contents,
                $type, (int) $owner->id, $number.'_'.$ownerName);
            $dokumen->forceFill(['status' => 'ready'])->save();
        } catch (Throwable $exception) {
            $dokumen->forceFill(['status' => 'failed'])->save();
            throw $exception;
        }

        return $dokumen;
    }

    private function archiveName(?string $value, string $fallback): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F\/\\\\<>:"|?*]+/u', '-', $value ?? '');
        $name = trim(preg_replace('/\s+/u', ' ', $name ?? '') ?? '', ' .-_');

        return $name === '' ? $fallback : Str::limit($name, 80, '');
    }

    public function recover(Dokumen $dokumen): void
    {
        $this->drive->download($dokumen->storage_file_id, $dokumen->size_bytes, $dokumen->sha256);
        $dokumen->forceFill(['status' => 'ready'])->save();
    }

    public function download(Dokumen $dokumen): string
    {
        if ($dokumen->disk !== 'google_drive') {
            throw new RuntimeException('Penyimpanan dokumen tidak dikenali.');
        }

        return $this->drive->download($dokumen->storage_file_id, $dokumen->size_bytes, $dokumen->sha256);
    }

    public function permanentlyDelete(Dokumen $dokumen): void
    {
        DB::transaction(function () use ($dokumen): void {
            $current = Dokumen::withTrashed()->whereKey($dokumen->id)->lockForUpdate()->first();
            if ($current === null || ! $current->trashed()) {
                throw ValidationException::withMessages(['document' => 'Dokumen sudah berubah. Muat ulang Sampah sebelum menghapus permanen.']);
            }
            Gate::authorize('forceDelete', $current);
            if ($current->disk !== 'google_drive') {
                throw new RuntimeException('Penyimpanan dokumen tidak dikenali.');
            }
            // Hapus catatan hanya sesudah Drive mengonfirmasi; transaksi ini tidak dapat membatalkan penghapusan di Drive.
            $this->drive->permanentlyDelete($current->storage_file_id);
            if (! $current->forceDelete()) {
                throw new RuntimeException('Catatan dokumen belum dapat dihapus. Periksa hasil penghapusan sebelum mencoba kembali.');
            }
        });
    }

    /** @return array{string, string, string} */
    private function contents(UploadedFile $file): array
    {
        $contents = $file->getContent();
        if ($file->getMimeType() === 'application/pdf') {
            if (! str_starts_with($contents, '%PDF-')) {
                throw ValidationException::withMessages(['file' => 'Isi PDF tidak valid.']);
            }

            return [$contents, 'pdf', 'application/pdf'];
        }
        $dimensions = @getimagesizefromstring($contents);
        if (! $dimensions || $dimensions[0] > 2048 || $dimensions[1] > 2048) {
            throw ValidationException::withMessages(['file' => 'Gambar harus valid dengan dimensi maksimal 2048 × 2048 piksel.']);
        }
        $source = @imagecreatefromstring($contents);
        if ($source === false) {
            throw ValidationException::withMessages(['file' => 'Gambar rusak atau tidak dapat diproses.']);
        }
        $target = false;
        $stream = false;
        try {
            $target = imagecreatetruecolor(imagesx($source), imagesy($source));
            $stream = fopen('php://temp', 'w+b');
            if ($target === false || $stream === false) {
                throw new RuntimeException('Gambar tidak dapat diproses.');
            }
            imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
            imagecopy($target, $source, 0, 0, 0, 0, imagesx($source), imagesy($source));
            // Membuat JPEG baru membuang metadata dan muatan tambahan dari gambar sumber.
            if (! imagejpeg($target, $stream, 90)) {
                throw new RuntimeException('Gambar tidak dapat diproses.');
            }
            rewind($stream);
            $normalized = stream_get_contents($stream);
            if ($normalized === false || strlen($normalized) > 5 * 1024 * 1024) {
                throw ValidationException::withMessages(['file' => 'Hasil pemrosesan gambar melebihi batas 5 MB.']);
            }

            return [$normalized, 'jpg', 'image/jpeg'];
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
            if ($target !== false) {
                imagedestroy($target);
            }
            imagedestroy($source);
        }
    }
}
