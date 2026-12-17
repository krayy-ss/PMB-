<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Izinkan nilai baru dulu (nilai lama masih ada)
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->enum('jalur_pendidikan', ['MTs MIC', 'MA MIC', 'MADIN MIC', 'Tahfidz MIC'])->nullable()->change();
        });

        // 2. Pindahkan data lama ke nama baru
        DB::table('pendaftarans')
            ->where('jalur_pendidikan', 'MADIN MIC')
            ->update(['jalur_pendidikan' => 'Tahfidz MIC']);

        // 3. Hapus nilai lama dari daftar pilihan
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->enum('jalur_pendidikan', ['MTs MIC', 'MA MIC', 'Tahfidz MIC'])->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->enum('jalur_pendidikan', ['MTs MIC', 'MA MIC', 'MADIN MIC', 'Tahfidz MIC'])->nullable()->change();
        });

        DB::table('pendaftarans')
            ->where('jalur_pendidikan', 'Tahfidz MIC')
            ->update(['jalur_pendidikan' => 'MADIN MIC']);

        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->enum('jalur_pendidikan', ['MTs MIC', 'MA MIC', 'MADIN MIC'])->nullable()->change();
        });
    }
};
