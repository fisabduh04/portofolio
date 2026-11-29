<?php

namespace Database\Factories;

use App\Models\Dokumen;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Dokumen> */
class DokumenFactory extends Factory
{
    public function definition(): array
    {
        return [
            'siswa_id' => Siswa::factory(), 'uploaded_by' => User::factory(),
            'judul' => 'Dokumen uji', 'kategori' => 'lainnya', 'original_name' => 'dokumen.pdf',
            'disk' => 'google_drive', 'path' => Str::uuid().'.pdf',
            'storage_file_id' => 'test_'.Str::random(24),
            'extension' => 'pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 9,
            'sha256' => hash('sha256', '%PDF-test'), 'status' => 'ready',
        ];
    }
}
