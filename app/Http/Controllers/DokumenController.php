<?php

namespace App\Http\Controllers;

use App\Models\DokumenPersyaratan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DokumenController extends Controller
{
    /**
     * Preview dokumen privat. Hanya pemilik dokumen, admin, dan kepala
     * sekolah yang memiliki hak akses.
     */
    public function lihat(DokumenPersyaratan $dokumen)
    {
        return $this->serve($dokumen, false);
    }

    /**
     * Unduh dokumen privat dengan nama file yang aman.
     */
    public function unduh(DokumenPersyaratan $dokumen)
    {
        return $this->serve($dokumen, true);
    }

    private function serve(DokumenPersyaratan $dokumen, bool $download)
    {
        $this->authorizeAccess($dokumen);

        $path = $this->resolvePath($dokumen);

        if (! $path) {
            abort(404, 'File dokumen tidak ditemukan pada penyimpanan.');
        }

        $namaFile = $this->safeFilename($dokumen);

        if ($download) {
            return Storage::disk('local')->download($path, $namaFile);
        }

        return Storage::disk('local')->response($path, $namaFile, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function authorizeAccess(DokumenPersyaratan $dokumen): void
    {
        $user = Auth::user();

        if (! $user) {
            abort(403, 'Silakan login terlebih dahulu.');
        }

        if (in_array($user->role, ['admin', 'kepala_sekolah'], true)) {
            return;
        }

        $calonMurid = $user->calonMurid;

        if ($calonMurid && $dokumen->pendaftaran?->calon_murid_id === $calonMurid->id) {
            return;
        }

        abort(403, 'Anda tidak memiliki hak akses untuk melihat dokumen ini.');
    }

    /**
     * Pastikan file berada di disk privat. File lama yang masih ada di disk
     * publik dipindahkan otomatis agar tetap dapat diakses pemiliknya.
     */
    private function resolvePath(DokumenPersyaratan $dokumen): ?string
    {
        $path = $dokumen->path_file;
        $private = Storage::disk('local');

        if ($private->exists($path)) {
            return $path;
        }

        $public = Storage::disk('public');

        if ($public->exists($path)) {
            $private->put($path, $public->get($path));
            $private->setVisibility($path, 'private');

            return $path;
        }

        return null;
    }

    private function safeFilename(DokumenPersyaratan $dokumen): string
    {
        $nama = basename(str_replace(['\\', '/'], '_', (string) $dokumen->nama_file));

        return $nama !== '' ? $nama : 'dokumen-'.$dokumen->id;
    }
}
