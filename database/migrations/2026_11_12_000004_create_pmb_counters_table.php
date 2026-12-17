<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Counter nomor pendaftaran per tahun. Digunakan bersama row lock
     * (SELECT ... FOR UPDATE) agar nomor tidak pernah dibuat ganda saat
     * beberapa siswa submit bersamaan.
     */
    public function up(): void
    {
        Schema::create('pmb_counters', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        // Inisialisasi counter dari nomor pendaftaran yang sudah ada.
        $tahun = (int) config('pmb.tahun_penerimaan', date('Y'));
        $prefix = 'PSB-'.$tahun.'-';

        $lastNumber = 0;
        DB::table('pendaftarans')
            ->where('nomor_pendaftaran', 'like', $prefix.'%')
            ->pluck('nomor_pendaftaran')
            ->each(function ($nomor) use (&$lastNumber) {
                if (preg_match('/PSB-\d{4}-(\d+)$/', (string) $nomor, $matches)) {
                    $lastNumber = max($lastNumber, (int) $matches[1]);
                }
            });

        DB::table('pmb_counters')->insertOrIgnore([
            'tahun' => $tahun,
            'last_number' => $lastNumber,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pmb_counters');
    }
};
