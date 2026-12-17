<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tahun ajaran / tahun penerimaan disimpan di database agar dapat diubah
     * oleh Super Admin tanpa mengubah file konfigurasi atau melakukan deploy.
     */
    public function up(): void
    {
        Schema::create('tahun_ajarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->string('nama')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        $tahunAwal = (int) config('pmb.tahun_penerimaan', date('Y'));

        DB::table('tahun_ajarans')->insertOrIgnore([
            'tahun' => $tahunAwal,
            'nama' => $this->namaTahunAjaran($tahunAwal),
            'is_active' => true,
            'keterangan' => 'Dibuat otomatis dari konfigurasi awal aplikasi.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tahun_ajarans');
    }

    private function namaTahunAjaran(int $tahun): string
    {
        return $tahun.'/'.($tahun + 1);
    }
};
