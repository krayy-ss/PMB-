<?php

namespace Database\Seeders;

use App\Models\CalonMurid;
use App\Models\OrangTuaWali;
use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PesertaDemoSeeder extends Seeder
{
    /**
     * Membuat akun calon murid demo yang siap dipakai untuk login.
     *
     * Jalankan dengan:
     * php artisan db:seed --class=PesertaDemoSeeder
     */
    public function run(): void
    {
        $password = env('PESERTA_DEMO_PASSWORD', 'Peserta#2026!');

        $peserta = [
            [
                'name' => 'Peserta Demo Satu',
                'email' => 'peserta1@demo.mic.sch.id',
                'phone' => '081900000001',
                'nisn' => '9990000001',
                'nik' => '3273000000000001',
                'tempat_lahir' => 'Bandung',
                'tanggal_lahir' => '2013-04-10',
                'jenis_kelamin' => 'Laki-laki',
                'alamat' => 'Jl. Demo Peserta No. 1, Bandung',
                'asal_sekolah' => 'SDIT Demo Bandung',
                'jenjang_pendidikan_sebelumnya' => 'SD/MI',
                'jalur_pendidikan' => 'MTs MIC',
                'nama_ayah' => 'Ayah Peserta Demo Satu',
                'nama_ibu' => 'Ibu Peserta Demo Satu',
            ],
            [
                'name' => 'Peserta Demo Dua',
                'email' => 'peserta2@demo.mic.sch.id',
                'phone' => '081900000002',
                'nisn' => '9990000002',
                'nik' => '3273000000000002',
                'tempat_lahir' => 'Cimahi',
                'tanggal_lahir' => '2010-08-15',
                'jenis_kelamin' => 'Perempuan',
                'alamat' => 'Jl. Demo Peserta No. 2, Cimahi',
                'asal_sekolah' => 'SMP Demo Cimahi',
                'jenjang_pendidikan_sebelumnya' => 'SMP/MTs',
                'jalur_pendidikan' => 'MA MIC',
                'nama_ayah' => 'Ayah Peserta Demo Dua',
                'nama_ibu' => 'Ibu Peserta Demo Dua',
            ],
            [
                'name' => 'Peserta Demo Tiga',
                'email' => 'peserta3@demo.mic.sch.id',
                'phone' => '081900000003',
                'nisn' => '9990000003',
                'nik' => '3273000000000003',
                'tempat_lahir' => 'Garut',
                'tanggal_lahir' => '2012-02-20',
                'jenis_kelamin' => 'Laki-laki',
                'alamat' => 'Jl. Demo Peserta No. 3, Garut',
                'asal_sekolah' => 'MI Demo Garut',
                'jenjang_pendidikan_sebelumnya' => 'SD/MI',
                'jalur_pendidikan' => 'Tahfidz MIC',
                'nama_ayah' => 'Ayah Peserta Demo Tiga',
                'nama_ibu' => 'Ibu Peserta Demo Tiga',
            ],
        ];

        foreach ($peserta as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'role' => 'calon_murid',
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'password' => Hash::make($password),
                    'failed_login_attempts' => 0,
                    'locked_until' => null,
                ]
            );

            $calonMurid = CalonMurid::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nama_lengkap' => $data['name'],
                    'nisn' => $data['nisn'],
                    'nik' => $data['nik'],
                    'tempat_lahir' => $data['tempat_lahir'],
                    'tanggal_lahir' => $data['tanggal_lahir'],
                    'jenis_kelamin' => $data['jenis_kelamin'],
                    'agama' => 'Islam',
                    'no_hp' => $data['phone'],
                    'alamat' => $data['alamat'],
                    'asal_sekolah' => $data['asal_sekolah'],
                    'jenjang_pendidikan_sebelumnya' => $data['jenjang_pendidikan_sebelumnya'],
                ]
            );

            OrangTuaWali::updateOrCreate(
                ['calon_murid_id' => $calonMurid->id],
                [
                    'nama_ayah' => $data['nama_ayah'],
                    'pekerjaan_ayah' => 'Karyawan Swasta',
                    'status_ayah' => 'Hidup',
                    'no_hp_ayah' => '081900000011',
                    'nama_ibu' => $data['nama_ibu'],
                    'pekerjaan_ibu' => 'Ibu Rumah Tangga',
                    'status_ibu' => 'Hidup',
                    'no_hp_ibu' => '081900000012',
                ]
            );

            Pendaftaran::updateOrCreate(
                ['calon_murid_id' => $calonMurid->id],
                [
                    'tanggal_pendaftaran' => null,
                    'jalur_pendidikan' => $data['jalur_pendidikan'],
                    'status_pendaftaran' => 'Draft',
                    'status_kelengkapan' => 'Belum Lengkap',
                    'catatan' => 'Akun demo. Silakan lengkapi dokumen dan kirim pendaftaran.',
                ]
            );
        }
    }
}
