<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom untuk verifikasi email (OTP & tautan verifikasi).
     * Kode OTP disimpan dalam bentuk hash, bukan teks asli.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('verification_code')->nullable()->after('email_verified_at');
            $table->timestamp('verification_code_expires_at')->nullable()->after('verification_code');
            $table->timestamp('verification_sent_at')->nullable()->after('verification_code_expires_at');
            $table->unsignedTinyInteger('verification_attempts')->default(0)->after('verification_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'verification_code',
                'verification_code_expires_at',
                'verification_sent_at',
                'verification_attempts',
            ]);
        });
    }
};
