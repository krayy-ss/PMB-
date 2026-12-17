<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Simpan tahun penerimaan pada setiap pendaftaran sebagai snapshot.
     *
     * Dengan begitu, perubahan tahun ajaran aktif oleh Super Admin tidak
     * mengubah usia, nomor pendaftaran, atau laporan data lama.
     */
    public function up(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->unsignedSmallInteger('tahun_penerimaan')
                ->nullable()
                ->after('nomor_pendaftaran')
                ->index();
        });

        $tahunAwal = (int) config('pmb.tahun_penerimaan', date('Y'));

        DB::table('pendaftarans')
            ->select(['id', 'nomor_pendaftaran'])
            ->orderBy('id')
            ->get()
            ->each(function ($pendaftaran) use ($tahunAwal) {
                $tahun = $tahunAwal;

                if (preg_match('/^(?:PSB|PMB)-(\d{4})-\d+$/', (string) $pendaftaran->nomor_pendaftaran, $cocok)) {
                    $tahun = (int) $cocok[1];
                }

                DB::table('pendaftarans')
                    ->where('id', $pendaftaran->id)
                    ->update(['tahun_penerimaan' => $tahun]);
            });
    }

    public function down(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->dropColumn('tahun_penerimaan');
        });
    }
};
