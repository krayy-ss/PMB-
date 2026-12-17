<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orang_tua_walis', function (Blueprint $table) {
            // Ayah
            $table->string('penghasilan_ayah', 100)->nullable();
            $table->string('status_ayah', 20)->default('Hidup');
            // Ibu
            $table->string('penghasilan_ibu', 100)->nullable();
            $table->string('status_ibu', 20)->default('Hidup');
            // Wali (disamakan dengan ayah/ibu)
            $table->string('pekerjaan_wali')->nullable();
            $table->string('tempat_lahir_wali')->nullable();
            $table->date('tanggal_lahir_wali')->nullable();
            $table->string('penghasilan_wali', 100)->nullable();
            $table->string('status_wali', 20)->default('Hidup');
        });
    }

    public function down(): void
    {
        Schema::table('orang_tua_walis', function (Blueprint $table) {
            $table->dropColumn([
                'penghasilan_ayah', 'status_ayah',
                'penghasilan_ibu', 'status_ibu',
                'pekerjaan_wali', 'tempat_lahir_wali', 'tanggal_lahir_wali',
                'penghasilan_wali', 'status_wali',
            ]);
        });
    }
};
