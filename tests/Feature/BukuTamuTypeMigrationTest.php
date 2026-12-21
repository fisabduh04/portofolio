<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(Tests\TestCase::class);

it('classifies legacy visits without guessing institution addresses or replacing stored signatures', function () {
    Schema::create('buku_tamus', function (Blueprint $table): void {
        $table->id();
        $table->string('kategori');
        $table->string('asal');
        $table->string('tujuan');
        $table->string('signature_file_id')->nullable();
        $table->timestamp('datang_at');
    });
    DB::table('buku_tamus')->insert([
        ['id' => 1, 'kategori' => 'instansi', 'asal' => 'Instansi dan alamat lama', 'tujuan' => 'Penerima lama', 'signature_file_id' => 'stored-signature', 'datang_at' => now()],
        ['id' => 2, 'kategori' => 'wali', 'asal' => 'Wilayah lama', 'tujuan' => 'Guru', 'signature_file_id' => null, 'datang_at' => now()],
    ]);
    $migration = require database_path('migrations/2026_12_21_103645_add_visit_types_to_buku_tamus_table.php');

    $migration->up();

    $this->assertDatabaseHas('buku_tamus', ['id' => 1, 'jenis' => 'dinas', 'asal' => 'Instansi dan alamat lama',
        'tujuan' => 'Penerima lama', 'signature_file_id' => 'stored-signature', 'instansi' => null, 'alamat' => null]);
    $this->assertDatabaseHas('buku_tamus', ['id' => 2, 'jenis' => 'umum', 'asal' => 'Wilayah lama']);
    $this->assertDatabaseCount('buku_tamus', 2);
    $migration->down();
    expect(Schema::hasColumn('buku_tamus', 'jenis'))->toBeFalse();
    $this->assertDatabaseHas('buku_tamus', ['id' => 1, 'signature_file_id' => 'stored-signature']);
});
