<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection();
        $version = preg_replace('/^5\.5\.5-/', '', $connection->getServerVersion());
        $minimum = str_contains(strtolower($version), 'mariadb') ? '10.2.1' : '8.0.16';
        if ($connection->getDriverName() !== 'mysql' || version_compare($version, $minimum, '<')) {
            throw new RuntimeException('Arsip dokumen memerlukan MySQL 8.0.16+ atau MariaDB 10.2.1+ untuk menjaga aturan satu pemilik.');
        }

        Schema::create('dokumens', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('siswa_id')->nullable()->constrained('siswas')->restrictOnDelete();
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawais')->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('judul', 150);
            $table->string('kategori', 50);
            $table->string('original_name');
            $table->string('disk', 32)->default('google_drive');
            $table->string('path');
            $table->string('storage_file_id')->unique();
            $table->string('extension', 10);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64);
            $table->string('status', 20)->default('uploading');
            $table->foreignId('deleted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['disk', 'path']);
            $table->index(['siswa_id', 'kategori', 'created_at']);
            $table->index(['pegawai_id', 'kategori', 'created_at']);
            $table->index(['deleted_at', 'status', 'created_at']);
        });

        DB::statement('ALTER TABLE dokumens ADD CONSTRAINT dokumens_exactly_one_owner CHECK ((siswa_id IS NOT NULL AND pegawai_id IS NULL) OR (siswa_id IS NULL AND pegawai_id IS NOT NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumens');
    }
};
