<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('buku_tamus', function (Blueprint $table): void {
            $table->string('jenis', 15)->default('umum');
            $table->string('instansi', 200)->nullable();
            $table->string('alamat', 500)->nullable();
            $table->string('penerima', 30)->nullable();
            $table->string('penerima_lainnya', 150)->nullable();
            $table->string('nama_wali', 150)->nullable();
            $table->string('kelas_siswa', 50)->nullable();
            $table->string('guardian_signature_file_id')->nullable()->unique();
            $table->string('guardian_signature_status', 15)->nullable();
            $table->unsignedInteger('guardian_signature_size')->nullable();
            $table->char('guardian_signature_sha256', 64)->nullable();
            $table->timestamp('guardian_signature_consent_at')->nullable();
            $table->index(['jenis', 'datang_at', 'id']);
        });
        // Kategori lama cukup menentukan jenis; isi asal tidak dipecah dengan tebakan.
        DB::table('buku_tamus')->where('kategori', 'instansi')->update(['jenis' => 'dinas']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('buku_tamus', function (Blueprint $table): void {
            $table->dropIndex(['jenis', 'datang_at', 'id']);
            $table->dropUnique(['guardian_signature_file_id']);
            $table->dropColumn(['jenis', 'instansi', 'alamat', 'penerima', 'penerima_lainnya', 'nama_wali', 'kelas_siswa',
                'guardian_signature_file_id', 'guardian_signature_status', 'guardian_signature_size', 'guardian_signature_sha256', 'guardian_signature_consent_at']);
        });
    }
};
