<?php

namespace Database\Factories;

use App\Models\BukuTamu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BukuTamu>
 */
class BukuTamuFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jenis' => 'umum', 'penerima' => 'lainnya', 'penerima_lainnya' => 'Tata Usaha',
            'submission_key' => fake()->uuid(), 'nama' => fake()->name(), 'kategori' => 'umum',
            'telepon' => '081234567890', 'asal' => 'Masyarakat', 'tujuan' => 'Tata Usaha',
            'keperluan' => 'Mengurus administrasi', 'jumlah_orang' => 1,
            'sumber' => 'mandiri', 'status' => 'menunggu', 'datang_at' => now(), 'consent_at' => now(),
        ];
    }
}
