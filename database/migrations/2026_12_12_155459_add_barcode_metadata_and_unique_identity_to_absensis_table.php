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
        // Riwayat duplikat harus ditinjau, bukan dihapus otomatis demi memasang indeks.
        if (DB::table('absensis')->select('logbook_id', 'siswa_id')->groupBy('logbook_id', 'siswa_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Ada duplikasi absensi per logbook/siswa. Tinjau sebelum migrasi barcode; tidak ada data yang dihapus.');
        }

        Schema::table('absensis', function (Blueprint $table) {
            $table->string('scan_method', 16)->nullable();
            $table->uuid('scanner_device')->nullable();
            $table->foreignId('scanner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scanned_at')->nullable();
            $table->unique(['logbook_id', 'siswa_id'], 'absensis_logbook_siswa_unique');
        });
        Schema::table('logbooks', function (Blueprint $table) {
            $table->index(['kelas_id', 'tanggal', 'kategori'], 'logbooks_class_date_session_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('logbooks', function (Blueprint $table) {
            $table->dropIndex('logbooks_class_date_session_index');
        });
        // MySQL dapat mengganti indeks FK lama dengan indeks unik yang memiliki awalan sama.
        if (! Schema::hasIndex('absensis', 'absensis_logbook_id_foreign')) {
            Schema::table('absensis', function (Blueprint $table) {
                $table->index('logbook_id', 'absensis_logbook_id_foreign');
            });
        }
        Schema::table('absensis', function (Blueprint $table) {
            $table->dropForeign(['scanner_user_id']);
            $table->dropUnique('absensis_logbook_siswa_unique');
            $table->dropColumn(['scan_method', 'scanner_device', 'scanner_user_id', 'scanned_at']);
        });
    }
};
