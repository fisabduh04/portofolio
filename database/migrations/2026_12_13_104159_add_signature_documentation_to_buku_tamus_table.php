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
        Schema::table('buku_tamus', function (Blueprint $table) {
            $table->string('signature_file_id')->nullable()->unique();
            $table->string('signature_status', 15)->nullable();
            $table->unsignedInteger('signature_size')->nullable();
            $table->char('signature_sha256', 64)->nullable();
            $table->timestamp('signature_consent_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('buku_tamus', function (Blueprint $table) {
            $table->dropUnique(['signature_file_id']);
            $table->dropColumn(['signature_file_id', 'signature_status', 'signature_size', 'signature_sha256', 'signature_consent_at']);
        });
    }
};
