<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jenjang pendidikan sebelumnya diperlukan untuk memvalidasi kesesuaian
     * ijazah dengan jalur pendidikan yang dipilih.
     */
    public function up(): void
    {
        Schema::table('calon_murids', function (Blueprint $table) {
            $table->string('jenjang_pendidikan_sebelumnya', 30)
                ->nullable()
                ->after('asal_sekolah');
        });

        // Backfill data lama berdasarkan nama sekolah asal (best effort).
        DB::table('calon_murids')
            ->select(['id', 'asal_sekolah'])
            ->orderBy('id')
            ->get()
            ->each(function ($row) {
                $sekolah = strtolower((string) $row->asal_sekolah);
                $jenjang = 'Lainnya';

                if (str_contains($sekolah, 'smp') || str_contains($sekolah, 'mts')) {
                    $jenjang = 'SMP/MTs';
                } elseif (str_contains($sekolah, 'sma') || str_contains($sekolah, 'smk') || preg_match('/\bma\b/', $sekolah)) {
                    $jenjang = 'SMA/MA/SMK';
                } elseif (str_contains($sekolah, 'sd') || str_contains($sekolah, 'mi')) {
                    $jenjang = 'SD/MI';
                }

                DB::table('calon_murids')->where('id', $row->id)->update([
                    'jenjang_pendidikan_sebelumnya' => $jenjang,
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('calon_murids', function (Blueprint $table) {
            $table->dropColumn('jenjang_pendidikan_sebelumnya');
        });
    }
};
