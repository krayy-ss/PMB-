<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PmbMoveDocumentsToPrivateStorage extends Command
{
    protected $signature = 'pmb:dokumen-privat';

    protected $description = 'Pindahkan dokumen pendaftaran dari disk publik ke disk privat (storage/app/private)';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');

        if (! $public->exists('dokumen')) {
            $this->info('Tidak ada direktori dokumen pada disk publik. Tidak ada yang dipindahkan.');

            return self::SUCCESS;
        }

        $files = $public->allFiles('dokumen');

        if (empty($files)) {
            $this->info('Direktori dokumen publik kosong.');

            return self::SUCCESS;
        }

        $dipindahkan = 0;

        foreach ($files as $file) {
            if (! $private->exists($file)) {
                $private->put($file, $public->get($file));
                $private->setVisibility($file, 'private');
            }

            $public->delete($file);
            $dipindahkan++;
        }

        $this->info("Berhasil memindahkan {$dipindahkan} file dokumen ke disk privat.");

        return self::SUCCESS;
    }
}
