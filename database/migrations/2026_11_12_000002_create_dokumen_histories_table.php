<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyimpan riwayat versi dokumen yang diganti / diverifikasi ulang.
     * File versi lama diarsipkan pada disk privat.
     */
    public function up(): void
    {
        Schema::create('dokumen_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dokumen_persyaratan_id')
                ->constrained('dokumen_persyaratans')
                ->cascadeOnDelete();
            $table->string('jenis_dokumen');
            $table->string('nama_file');
            $table->string('path_file');
            $table->string('status_dokumen', 30)->nullable();
            $table->text('catatan')->nullable();
            $table->string('aksi', 50)->default('unggah_ulang');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['dokumen_persyaratan_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_histories');
    }
};
