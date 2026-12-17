<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * NISN dan NIK tidak boleh dipakai oleh pendaftar lain.
     * Unique index ditambahkan hanya jika data lama tidak mengandung duplikat
     * agar migrasi tetap aman pada database yang sudah berjalan.
     */
    public function up(): void
    {
        $duplikatNisn = DB::table('calon_murids')
            ->select('nisn')
            ->whereNotNull('nisn')
            ->groupBy('nisn')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        $duplikatNik = DB::table('calon_murids')
            ->select('nik')
            ->whereNotNull('nik')
            ->groupBy('nik')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        Schema::table('calon_murids', function (Blueprint $table) use ($duplikatNisn, $duplikatNik) {
            if (! $duplikatNisn) {
                $table->unique('nisn');
            }

            if (! $duplikatNik) {
                $table->unique('nik');
            }
        });
    }

    public function down(): void
    {
        Schema::table('calon_murids', function (Blueprint $table) {
            $table->dropUnique(['nisn']);
            $table->dropUnique(['nik']);
        });
    }
};
