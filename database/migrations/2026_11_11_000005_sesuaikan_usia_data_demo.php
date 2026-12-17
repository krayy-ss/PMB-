<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Selaraskan tanggal lahir data demo agar memenuhi batas usia jalur.
     * Migration ini bersifat historis; aturan usia aktif saat ini memakai
     * rumus Tahun Penerimaan - Tahun Lahir.
     */
    public function up(): void
    {
        $penyesuaian = [
            'fauzan@gmail.com' => ['2011-05-14', '2013-05-14'],
            'aisyah@gmail.com' => ['2008-09-19', '2010-09-19'],
            'rizky@gmail.com' => ['2010-01-25', '2012-01-25'],
            'nurul@gmail.com' => ['2011-12-05', '2013-12-05'],
            'farhan@gmail.com' => ['2008-07-11', '2010-07-11'],
        ];

        foreach ($penyesuaian as $email => [$lama, $baru]) {
            $userId = DB::table('users')->where('email', $email)->value('id');

            if (! $userId) {
                continue;
            }

            DB::table('calon_murids')
                ->where('user_id', $userId)
                ->whereDate('tanggal_lahir', $lama)
                ->update([
                    'tanggal_lahir' => $baru,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Data demo tidak dikembalikan otomatis.
    }
};
