<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    use HasFactory;

    protected $fillable = ['logbook_id', 'siswa_id', 'status', 'keterangan', 'scan_method', 'scanner_device', 'scanner_user_id', 'scanned_at'];

    protected function casts(): array
    {
        return ['scanned_at' => 'datetime'];
    }

    public function scanMethodLabel(): string
    {
        return match ($this->scan_method) {
            'manual' => 'Manual',
            'face' => 'Wajah',
            'barcode' => 'Barcode',
            default => preg_match('/\APresensi wajah [0-2][0-9]:[0-5][0-9]:[0-5][0-9]\z/', $this->keterangan ?? '') ? 'Wajah' : 'Belum diketahui',
        };
    }

    public function logbook()
    {
        return $this->belongsTo(Logbook::class);
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }
}
