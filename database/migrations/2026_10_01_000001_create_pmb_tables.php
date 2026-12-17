<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Calon Murid
        Schema::create('calon_murids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nama_lengkap');
            $table->string('nisn', 20)->nullable();
            $table->string('nik', 20)->nullable();
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->enum('jenis_kelamin', ['Laki-laki', 'Perempuan'])->nullable();
            $table->string('agama', 30)->default('Islam');
            $table->text('alamat')->nullable();
            $table->string('asal_sekolah')->nullable();
            $table->timestamps();
        });

        // 2. Data Orang Tua / Wali
        Schema::create('orang_tua_walis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calon_murid_id')->constrained('calon_murids')->cascadeOnDelete();
            // Data Ayah
            $table->string('nama_ayah')->nullable();
            $table->string('pekerjaan_ayah')->nullable();
            $table->string('tempat_lahir_ayah')->nullable();
            $table->date('tanggal_lahir_ayah')->nullable();
            $table->string('no_hp_ayah', 20)->nullable();
            // Data Ibu
            $table->string('nama_ibu')->nullable();
            $table->string('pekerjaan_ibu')->nullable();
            $table->string('tempat_lahir_ibu')->nullable();
            $table->date('tanggal_lahir_ibu')->nullable();
            $table->string('no_hp_ibu', 20)->nullable();
            // Data Wali
            $table->string('nama_wali')->nullable();
            $table->string('no_hp_wali', 20)->nullable();
            $table->timestamps();
        });

        // 3. Pendaftaran
        // ATURAN PENTING: Menggunakan istilah 'jalur_pendidikan', BUKAN 'jurusan' atau 'pilihan_jurusan'.
        Schema::create('pendaftarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calon_murid_id')->constrained('calon_murids')->cascadeOnDelete();
            $table->string('nomor_pendaftaran')->nullable()->unique();
            $table->dateTime('tanggal_pendaftaran')->nullable();
            $table->enum('jalur_pendidikan', ['MTs MIC', 'MA MIC', 'MADIN MIC'])->nullable();
            $table->enum('status_pendaftaran', [
                'Draft',
                'Menunggu Verifikasi',
                'Dokumen Belum Lengkap',
                'Dokumen Lengkap',
                'Dalam Proses Seleksi',
                'Selesai',
            ])->default('Draft');
            $table->enum('status_kelengkapan', [
                'Belum Lengkap',
                'Menunggu Verifikasi',
                'Dokumen Lengkap',
                'Perlu Perbaikan',
            ])->default('Belum Lengkap');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        // 4. Dokumen Persyaratan
        Schema::create('dokumen_persyaratans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_id')->constrained('pendaftarans')->cascadeOnDelete();
            $table->enum('jenis_dokumen', [
                'Pas Foto',
                'Akta Kelahiran',
                'Kartu Keluarga (KK)',
                'Ijazah/SKL',
                'Transkrip Nilai',
            ]);
            $table->string('nama_file');
            $table->string('path_file');
            $table->dateTime('tanggal_upload');
            $table->enum('status_dokumen', [
                'Belum Upload',
                'Menunggu Verifikasi',
                'Disetujui',
                'Ditolak',
            ])->default('Menunggu Verifikasi');
            $table->text('alasan_penolakan')->nullable();
            $table->timestamps();
        });

        // 5. Seleksi
        Schema::create('seleksis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_id')->constrained('pendaftarans')->cascadeOnDelete();
            $table->dateTime('jadwal_seleksi')->nullable();
            $table->string('lokasi_ruang')->nullable();
            $table->decimal('nilai', 5, 2)->nullable();
            $table->text('catatan_seleksi')->nullable();
            $table->enum('status_kelulusan', [
                'Belum Seleksi',
                'Dalam Proses Seleksi',
                'Diterima',
                'Ditolak',
            ])->default('Belum Seleksi');
            $table->timestamps();
        });

        // 6. Laporan
        Schema::create('laporans', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_laporan');
            $table->string('jenis_laporan');
            $table->string('periode');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        // 7. Notifikasi
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul');
            $table->text('pesan');
            $table->string('tautan')->nullable();
            $table->boolean('status_dibaca')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('laporans');
        Schema::dropIfExists('seleksis');
        Schema::dropIfExists('dokumen_persyaratans');
        Schema::dropIfExists('pendaftarans');
        Schema::dropIfExists('orang_tua_walis');
        Schema::dropIfExists('calon_murids');
    }
};
