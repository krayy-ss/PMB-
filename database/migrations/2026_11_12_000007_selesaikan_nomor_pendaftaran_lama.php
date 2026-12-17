<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Menyelesaikan sisa nomor PMB- yang tidak ikut ternormalisasi pada
     * migrasi sebelumnya karena nomor PSB tujuan sudah terpakai.
     */
    public function up(): void
    {
        $rows = DB::table('pendaftarans')
            ->whereNotNull('nomor_pendaftaran')
            ->where('nomor_pendaftaran', 'like', 'PMB-%')
            ->get(['id', 'nomor_pendaftaran']);

        foreach ($rows as $row) {
            $tahun = substr($row->nomor_pendaftaran, 4, 4);

            $terakhir = (int) DB::table('pendaftarans')
                ->where('nomor_pendaftaran', 'like', 'PSB-'.$tahun.'-%')
                ->pluck('nomor_pendaftaran')
                ->map(fn ($nomor) => (int) substr($nomor, 9))
                ->max();

            $nomorBaru = 'PSB-'.$tahun.'-'.str_pad(
                (string) ($terakhir + 1),
                3,
                '0',
                STR_PAD_LEFT
            );

            DB::table('pendaftarans')
                ->where('id', $row->id)
                ->update(['nomor_pendaftaran' => $nomorBaru]);
        }

        foreach (DB::table('pendaftarans')
            ->where('nomor_pendaftaran', 'like', 'PSB-%')
            ->pluck('nomor_pendaftaran')
            ->groupBy(fn ($nomor) => substr($nomor, 4, 4)) as $tahun => $nomorList) {
            $terakhir = (int) $nomorList
                ->map(fn ($nomor) => (int) substr($nomor, 9))
                ->max();

            $counter = DB::table('pmb_counters')->where('tahun', (int) $tahun)->first();

            if ($terakhir > 0 && (! $counter || (int) $counter->last_number < $terakhir)) {
                DB::table('pmb_counters')->updateOrInsert(
                    ['tahun' => (int) $tahun],
                    ['last_number' => $terakhir, 'updated_at' => now(), 'created_at' => now()]
                );
            }
        }
    }

    public function down(): void
    {
        //
    }
};
