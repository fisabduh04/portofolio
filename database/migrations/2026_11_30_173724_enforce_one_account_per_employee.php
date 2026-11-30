<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('users')->select('pegawai_id')->whereNotNull('pegawai_id')->groupBy('pegawai_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new LogicException('Batasan akun dibatalkan: satu pegawai masih terhubung ke beberapa akun.');
        }
        Schema::table('users', function (Blueprint $table): void {
            $table->unique('pegawai_id', 'users_pegawai_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_pegawai_id_unique');
        });
    }
};
