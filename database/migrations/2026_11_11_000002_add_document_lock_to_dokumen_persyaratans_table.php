<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom penguncian dokumen.
     *
     * - is_reupload_allowed = false  -> dokumen terkunci (tidak bisa diubah siswa)
     * - is_reupload_allowed = true   -> admin telah membuka akses unggah ulang
     * - catatan_admin                -> catatan admin saat membuka akses unggah ulang
     */
    public function up(): void
    {
        Schema::table('dokumen_persyaratans', function (Blueprint $table) {
            $table->boolean('is_reupload_allowed')->default(false)->after('status_dokumen');
            $table->text('catatan_admin')->nullable()->after('alasan_penolakan');
        });
    }

    public function down(): void
    {
        Schema::table('dokumen_persyaratans', function (Blueprint $table) {
            $table->dropColumn(['is_reupload_allowed', 'catatan_admin']);
        });
    }
};
