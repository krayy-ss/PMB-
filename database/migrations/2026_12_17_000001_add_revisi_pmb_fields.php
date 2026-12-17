<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Revisi PSB MIC:
     * - NPSN sekolah asal (8 digit, disimpan sebagai string)
     * - Status penerima bantuan pendidikan (multi-pilih, JSON) + keterangan lainnya
     * - Jenis dokumen Ijazah/SKL (Ijazah atau SKL)
     * - Penyelarasan label "Transkrip Nilai" menjadi "Nilai Rapor Terakhir"
     *
     * Migrasi ini idempotent karena sebagian kolom sudah tersedia pada database
     * yang berjalan dan data lama tidak boleh hilang.
     */
    public function up(): void
    {
        $tambahNpsn = ! Schema::hasColumn('calon_murids', 'npsn');
        $tambahBantuan = ! Schema::hasColumn('calon_murids', 'bantuan_pendidikan');
        $tambahBantuanLainnya = ! Schema::hasColumn('calon_murids', 'bantuan_pendidikan_lainnya');

        if ($tambahNpsn || $tambahBantuan || $tambahBantuanLainnya) {
            Schema::table('calon_murids', function (Blueprint $table) use ($tambahNpsn, $tambahBantuan, $tambahBantuanLainnya) {
                if ($tambahNpsn) {
                    $table->string('npsn', 8)->nullable()->after('asal_sekolah');
                }

                if ($tambahBantuan) {
                    $table->longText('bantuan_pendidikan')->nullable()->after('npsn');
                }

                if ($tambahBantuanLainnya) {
                    $table->string('bantuan_pendidikan_lainnya', 255)->nullable()->after('bantuan_pendidikan');
                }
            });
        }

        $tambahJenisIjazah = ! Schema::hasColumn('dokumen_persyaratans', 'jenis_ijazah_skl');
        $tambahCatatanAdmin = ! Schema::hasColumn('dokumen_persyaratans', 'catatan_admin');
        $tambahReupload = ! Schema::hasColumn('dokumen_persyaratans', 'is_reupload_allowed');

        if ($tambahJenisIjazah || $tambahCatatanAdmin || $tambahReupload) {
            Schema::table('dokumen_persyaratans', function (Blueprint $table) use ($tambahJenisIjazah, $tambahCatatanAdmin, $tambahReupload) {
                if ($tambahJenisIjazah) {
                    $table->string('jenis_ijazah_skl', 10)->nullable()->after('jenis_dokumen');
                }

                if ($tambahCatatanAdmin) {
                    $table->text('catatan_admin')->nullable()->after('alasan_penolakan');
                }

                if ($tambahReupload) {
                    $table->boolean('is_reupload_allowed')->default(false)->after('status_dokumen');
                }
            });
        }

        // Perbarui definisi enum agar mendukung label baru tanpa menghapus
        // nilai lama. Data lama berlabel "Transkrip Nilai" tetap dipertahankan
        // dan ditampilkan sebagai "Nilai Rapor Terakhir" melalui alias model.
        Schema::table('dokumen_persyaratans', function (Blueprint $table) {
            $table->enum('jenis_dokumen', [
                'Pas Foto',
                'Akta Kelahiran',
                'Kartu Keluarga (KK)',
                'Ijazah/SKL',
                'Nilai Rapor Terakhir',
                'Transkrip Nilai',
            ])->change();
        });
    }

    public function down(): void
    {
        // Sengaja tidak menghapus kolom atau mengubah data kembali:
        // kolom dapat sudah ada sebelum migrasi ini dan normalisasi label
        // tidak boleh menghilangkan keterangan yang sudah diisi pengguna.
    }
};
