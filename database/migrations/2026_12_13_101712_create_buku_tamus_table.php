<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('buku_tamus', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->uuid('submission_key')->unique();
            $table->string('nama', 150);
            $table->string('kategori', 30);
            $table->string('telepon', 25)->nullable();
            $table->string('asal', 200)->nullable();
            $table->string('tujuan', 150);
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawais')->restrictOnDelete();
            $table->text('keperluan');
            $table->unsignedSmallInteger('jumlah_orang')->default(1);
            $table->string('sumber', 15);
            $table->string('status', 15)->default('menunggu');
            $table->unsignedInteger('version')->default(0);
            $table->text('catatan_petugas')->nullable();
            $table->timestamp('datang_at');
            $table->timestamp('diterima_at')->nullable();
            $table->timestamp('keluar_at')->nullable();
            $table->timestamp('consent_at');
            $table->timestamp('photo_consent_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('completed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('photo_file_id')->nullable()->unique();
            $table->string('photo_status', 15)->nullable();
            $table->unsignedInteger('photo_size')->nullable();
            $table->char('photo_sha256', 64)->nullable();
            $table->timestamps();
            $table->index(['datang_at', 'id']);
            $table->index(['status', 'datang_at']);
        });
        Schema::create('buku_tamu_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('buku_tamu_id')->constrained('buku_tamus')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('action', 30);
            $table->json('changes')->nullable();
            $table->timestamp('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buku_tamu_logs');
        Schema::dropIfExists('buku_tamus');
    }
};
