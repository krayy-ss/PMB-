<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Ganti password demo lama yang lemah pada akun Kepala Sekolah.
     */
    public function up(): void
    {
        $kepsek = DB::table('users')->where('email', 'kepsek@mic.sch.id')->first();

        if ($kepsek && Hash::check('kepsek123', $kepsek->password)) {
            DB::table('users')->where('id', $kepsek->id)->update([
                'password' => Hash::make(env('KEPSEK_PASSWORD', 'Kepsek#PMB2026!')),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Password lama yang lemah tidak dipulihkan.
    }
};
