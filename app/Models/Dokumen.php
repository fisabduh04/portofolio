<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Dokumen extends Model
{
    /** @use HasFactory<\Database\Factories\DokumenFactory> */
    use HasFactory;

    use SoftDeletes;

    public const CATEGORIES = [
        'foto' => 'Foto / gambar',
        'ijazah' => 'Ijazah',
        'identitas' => 'Identitas',
        'sertifikat' => 'Sertifikat',
        'lainnya' => 'Dokumen lainnya',
    ];

    public const STUDENT_NAMES = [
        'kartu_keluarga' => ['label' => 'Kartu Keluarga', 'category' => 'identitas'],
        'akta_kelahiran' => ['label' => 'Akta Kelahiran', 'category' => 'identitas'],
        'ijazah_smp' => ['label' => 'Ijazah SMP / MTs', 'category' => 'ijazah'],
        'skl' => ['label' => 'Surat Keterangan Lulus', 'category' => 'ijazah'],
        'kip' => ['label' => 'Kartu Indonesia Pintar (KIP)', 'category' => 'identitas'],
        'pas_foto' => ['label' => 'Pas Foto', 'category' => 'foto'],
        'sertifikat' => ['label' => 'Sertifikat', 'category' => 'sertifikat'],
        'lainnya' => ['label' => 'Lainnya', 'category' => 'lainnya'],
    ];

    protected $fillable = ['judul', 'kategori'];

    protected $hidden = ['path', 'storage_file_id', 'sha256'];

    protected static function booted(): void
    {
        static::creating(function (Dokumen $dokumen): void {
            $dokumen->public_id ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return ['size_bytes' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
