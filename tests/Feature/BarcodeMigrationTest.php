<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(Tests\TestCase::class);

it('stops before changing schema when legacy attendance contains duplicate identities', function () {
    Schema::create('absensis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('logbook_id');
        $table->unsignedBigInteger('siswa_id');
    });
    DB::table('absensis')->insert([['logbook_id' => 1, 'siswa_id' => 2], ['logbook_id' => 1, 'siswa_id' => 2]]);
    $migration = require database_path('migrations/2026_12_12_155459_add_barcode_metadata_and_unique_identity_to_absensis_table.php');
    expect(fn () => $migration->up())->toThrow(RuntimeException::class, 'Ada duplikasi absensi');
    $this->assertDatabaseCount('absensis', 2);
    expect(Schema::hasColumn('absensis', 'scan_method'))->toBeFalse();
});

it('enforces per-logbook deduplication while allowing the next attendance session and rolls back cleanly', function () {
    Schema::create('users', fn (Blueprint $table) => $table->id());
    Schema::create('logbooks', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('kelas_id');
        $table->date('tanggal');
        $table->string('kategori');
    });
    Schema::create('absensis', function (Blueprint $table) {
        $table->id();
        $table->foreignId('logbook_id')->constrained('logbooks')->cascadeOnDelete();
        $table->unsignedBigInteger('siswa_id');
    });
    $migration = require database_path('migrations/2026_12_12_155459_add_barcode_metadata_and_unique_identity_to_absensis_table.php');
    $migration->up();
    DB::table('logbooks')->insert([
        ['id' => 1, 'kelas_id' => 1, 'tanggal' => '2026-10-01', 'kategori' => 'piket_masuk'],
        ['id' => 2, 'kelas_id' => 1, 'tanggal' => '2026-10-01', 'kategori' => 'piket_pulang'],
    ]);
    DB::table('absensis')->insertOrIgnore([
        ['logbook_id' => 1, 'siswa_id' => 2], ['logbook_id' => 1, 'siswa_id' => 2], ['logbook_id' => 2, 'siswa_id' => 2],
    ]);
    $this->assertDatabaseCount('absensis', 2);
    $migration->down();
    $this->assertDatabaseCount('absensis', 2);
    expect(Schema::hasColumn('absensis', 'scan_method'))->toBeFalse();
});
