<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Normalisasi nomor pendaftaran lama yang masih memakai prefix PMB-
     * menjadi PSB-. Jika nomor tujuan sudah dipakai, nomor dialokasikan
     * ke urutan PSB berikutnya agar tidak terjadi duplikasi.
     */
    public function up(): void
    {
        $rows = DB::table('pendaftarans')
            ->whereNotNull('nomor_pendaftaran')
            ->where('nomor_pendaftaran', 'like', 'PMB-%')
            ->get(['id', 'nomor_pendaftaran']);

        foreach ($rows as $row) {
            $tahun = substr($row->nomor_pendaftaran, 4, 4);

            $nomorBaru = 'PSB-'.$tahun.'-'.str_pad(
                (string) ($this->nomorTerakhir($tahun) + 1),
                3,
                '0',
                STR_PAD_LEFT
            );

            DB::table('pendaftarans')
                ->where('id', $row->id)
                ->update(['nomor_pendaftaran' => $nomorBaru]);

            $this->sinkronkanCounter($tahun);
        }
    }

    /**
     * Tidak dibalik otomatis: nomor PSB- juga dipakai oleh data baru,
     * sehingga rollback berisiko menimpa nomor pendaftaran yang sah.
     */
    public function down(): void
    {
        //
    }

    private function nomorTerakhir(string $tahun): int
    {
        return (int) DB::table('pendaftarans')
            ->where('nomor_pendaftaran', 'like', 'PSB-'.$tahun.'-%')
            ->pluck('nomor_pendaftaran')
            ->map(fn ($nomor) => (int) substr($nomor, 9))
            ->max();
    }

    private function sinkronkanCounter(string $tahun): void
    {
        $terakhir = $this->nomorTerakhir($tahun);

        $counter = DB::table('pmb_counters')->where('tahun', (int) $tahun)->first();

        if ($counter) {
            if ((int) $counter->last_number < $terakhir) {
                DB::table('pmb_counters')->where('tahun', (int) $tahun)->update([
                    'last_number' => $terakhir,
                    'updated_at' => now(),
                ]);
            }

            return;
        }

        DB::table('pmb_counters')->insert([
            'tahun' => (int) $tahun,
            'last_number' => $terakhir,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
