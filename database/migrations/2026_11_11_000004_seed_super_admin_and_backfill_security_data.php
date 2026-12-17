<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Backfill data keamanan untuk database yang sudah berjalan:
     * - Akun lama dianggap sudah terverifikasi agar tidak terkunci.
     * - Menyiapkan akun Super Admin.
     * - Dokumen berstatus Ditolak dibuka akses unggah ulangnya.
     */
    public function up(): void
    {
        DB::table('users')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);

        DB::table('dokumen_persyaratans')
            ->where('status_dokumen', 'Ditolak')
            ->update(['is_reupload_allowed' => true]);

        $superAdminEmail = 'superadmin@mic.sch.id';
        $superAdmin = DB::table('users')->where('email', $superAdminEmail)->first();

        if (! $superAdmin) {
            DB::table('users')->insert([
                'name' => 'Super Admin PSB MIC',
                'email' => $superAdminEmail,
                'phone' => '081200000001',
                'role' => 'admin',
                'is_super_admin' => true,
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make(env('SUPER_ADMIN_PASSWORD', 'Super#PMB2026!')),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('users')->where('id', $superAdmin->id)->update([
                'role' => 'admin',
                'is_super_admin' => true,
                'is_active' => true,
                'email_verified_at' => $superAdmin->email_verified_at ?? now(),
                'updated_at' => now(),
            ]);
        }

        // Ganti password admin lama yang masih menggunakan password demo lemah.
        $admin = DB::table('users')->where('email', 'admin@mic.sch.id')->first();

        if ($admin && Hash::check('admin123', $admin->password)) {
            DB::table('users')->where('id', $admin->id)->update([
                'password' => Hash::make(env('ADMIN_PASSWORD', 'Admin#PMB2026!')),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('users')->where('email', 'superadmin@mic.sch.id')->delete();
    }
};
