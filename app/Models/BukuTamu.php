<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class BukuTamu extends Model
{
    /** @use HasFactory<\Database\Factories\BukuTamuFactory> */
    use HasFactory;

    public const TYPES = ['dinas' => 'Buku Tamu Dinas', 'umum' => 'Buku Tamu Umum', 'bk' => 'Buku Tamu Bimbingan Konseling'];

    public const RECIPIENTS = ['kepala_sekolah' => 'Kepala Sekolah', 'waka_kurikulum' => 'Waka Kurikulum',
        'waka_humas' => 'Waka Humas', 'waka_sarpras' => 'Waka Sarpras', 'waka_kesiswaan' => 'Waka Kesiswaan',
        'guru_bk' => 'Guru BK', 'lainnya' => 'Lainnya'];

    public const CATEGORIES = ['wali' => 'Wali Siswa', 'instansi' => 'Instansi', 'alumni' => 'Alumni', 'mitra' => 'Mitra / Perusahaan', 'umum' => 'Umum', 'siswa' => 'Siswa'];

    public const STATUSES = ['menunggu' => 'Menunggu petugas', 'diterima' => 'Sedang berkunjung', 'selesai' => 'Selesai'];

    public const EDITABLE = ['nama', 'kategori', 'telepon', 'asal', 'tujuan', 'pegawai_id', 'keperluan', 'jumlah_orang', 'catatan_petugas',
        'instansi', 'alamat', 'penerima', 'penerima_lainnya', 'nama_wali', 'kelas_siswa'];

    protected $attributes = ['jenis' => 'umum'];

    protected $fillable = self::EDITABLE;

    protected $hidden = ['submission_key', 'photo_file_id', 'photo_sha256', 'signature_file_id', 'signature_sha256',
        'guardian_signature_file_id', 'guardian_signature_sha256'];

    protected static function booted(): void
    {
        static::creating(function (self $visit): void {
            $visit->public_id ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return ['datang_at' => 'datetime', 'diterima_at' => 'datetime', 'keluar_at' => 'datetime',
            'consent_at' => 'datetime', 'photo_consent_at' => 'datetime', 'signature_consent_at' => 'datetime', 'guardian_signature_consent_at' => 'datetime',
            'jumlah_orang' => 'integer', 'version' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** @return array<string, string> */
    public static function categoriesFor(string $type): array
    {
        return match ($type) {
            'dinas' => ['instansi' => self::CATEGORIES['instansi']],
            'bk' => ['siswa' => self::CATEGORIES['siswa']],
            default => array_diff_key(self::CATEGORIES, array_flip(['instansi', 'siswa'])),
        };
    }

    public function reference(): string
    {
        return 'BT-'.strtoupper(str_replace('-', '', $this->public_id));
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(BukuTamuLog::class)->orderByDesc('id');
    }
}
