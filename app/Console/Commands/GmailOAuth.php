<?php

namespace App\Console\Commands;

use Google\Client as GoogleClient;
use Google\Service\Gmail;
use Illuminate\Console\Command;
use Throwable;

class GmailOAuth extends Command
{
    protected $signature = 'gmail:oauth
        {--code= : Kode otorisasi atau URL callback lengkap dari Google}
        {--activate : Set MAIL_MAILER=gmail-api di .env setelah berhasil}
        {--no-save : Jangan simpan refresh token ke .env (token ditampilkan)}';

    protected $description = 'Hubungkan akun Gmail pengirim ke Gmail API menggunakan OAuth2 (refresh token)';

    public function handle(): int
    {
        $config = (array) config('mail.mailers.gmail-api');
        $clientId = (string) ($config['client_id'] ?? '');
        $clientSecret = (string) ($config['client_secret'] ?? '');

        if ($clientId === '' || $clientSecret === '') {
            $this->error('GMAIL_API_CLIENT_ID dan GMAIL_API_CLIENT_SECRET belum diisi di .env.');
            $this->newLine();
            $this->line('Langkah singkat:');
            $this->line('1. Buka https://console.cloud.google.com/ dan buat/pilih project.');
            $this->line('2. Aktifkan "Gmail API" pada menu APIs & Services > Library.');
            $this->line('3. Atur OAuth consent screen (External), lalu tambahkan akun Gmail pengirim sebagai Test user.');
            $this->line('4. Buat OAuth Client ID tipe "Web application".');
            $this->line('5. Tambahkan Authorized redirect URI: '.(string) ($config['redirect_uri'] ?? ''));
            $this->line('6. Isi GMAIL_API_CLIENT_ID, GMAIL_API_CLIENT_SECRET, dan GMAIL_API_SENDER_EMAIL di .env.');
            $this->line('7. Jalankan kembali: php artisan gmail:oauth');

            return self::FAILURE;
        }

        $client = $this->buatClient($config);
        $kodeInput = $this->option('code');

        if (! $kodeInput) {
            $this->info('Buka tautan berikut di browser, lalu login dengan akun Gmail pengirim:');
            $this->newLine();
            $this->line($client->createAuthUrl());
            $this->newLine();
            $this->line('Setelah menyetujui akses, browser diarahkan ke redirect URI.');
            $this->line('Salin seluruh URL callback (atau hanya parameter code), lalu jalankan:');
            $this->line('php artisan gmail:oauth --code="URL_ATAU_KODE"');
            $this->newLine();
            $this->comment('Aktifkan Gmail API sebagai mailer dengan menambahkan --activate.');
            $this->comment('Pastikan redirect URI di Google Cloud Console sama persis dengan:');
            $this->line((string) ($config['redirect_uri'] ?? ''));

            return self::SUCCESS;
        }

        $kode = $this->ambilKode((string) $kodeInput);

        try {
            $token = $client->fetchAccessTokenWithAuthCode($kode);
        } catch (Throwable $e) {
            $this->error('Gagal menukar kode otorisasi: '.$e->getMessage());

            return self::FAILURE;
        }

        if (isset($token['error'])) {
            $this->error('Google menolak otorisasi: '.($token['error_description'] ?? $token['error']));

            return self::FAILURE;
        }

        $refreshToken = (string) ($token['refresh_token'] ?? '');

        if ($refreshToken === '') {
            $this->error('Google tidak mengirim refresh_token.');
            $this->line('Cabut akses aplikasi di https://myaccount.google.com/permissions lalu ulangi perintah ini.');

            return self::FAILURE;
        }

        $client->setAccessToken($token);

        try {
            $profile = (new Gmail($client))->users->getProfile('me');
            $this->info('Terhubung ke Gmail sebagai: '.$profile->getEmailAddress());
        } catch (Throwable $e) {
            $this->warn('Refresh token diperoleh, tetapi uji Gmail API gagal: '.$e->getMessage());
            $this->line('Pastikan Gmail API sudah diaktifkan dan scope gmail.send disetujui.');
        }

        $sender = (string) ($config['sender_email'] ?? '');

        if ($sender !== '' && isset($profile) && strcasecmp($sender, (string) $profile->getEmailAddress()) !== 0) {
            $this->warn('GMAIL_API_SENDER_EMAIL ('.$sender.') berbeda dengan akun yang diautentikasi ('.$profile->getEmailAddress().').');
            $this->line('Gmail API hanya mengizinkan pengiriman dari akun tersebut atau alias terverifikasi.');
        }

        if ($this->option('no-save')) {
            $this->warn('Refresh token TIDAK disimpan. Simpan nilainya sendiri di tempat aman:');
            $this->line($refreshToken);
        } else {
            $this->simpanEnv('GMAIL_API_REFRESH_TOKEN', $refreshToken);
            $this->info('Refresh token berhasil disimpan ke .env sebagai GMAIL_API_REFRESH_TOKEN.');
        }

        if ($this->option('activate')) {
            $this->simpanEnv('MAIL_MAILER', 'gmail-api');
            $this->info('MAIL_MAILER diubah menjadi gmail-api.');
        }

        $this->callSilently('config:clear');
        $this->newLine();
        $this->line('Uji pengiriman dengan: php artisan pmb:uji-email '.($sender !== '' ? $sender : 'ALAMAT_EMAIL').' --otp');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function buatClient(array $config): GoogleClient
    {
        $client = new GoogleClient;
        $client->setClientId((string) ($config['client_id'] ?? ''));
        $client->setClientSecret((string) ($config['client_secret'] ?? ''));
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        $client->setIncludeGrantedScopes(true);
        $client->setScopes([(string) ($config['scope'] ?? 'https://www.googleapis.com/auth/gmail.send')]);
        $client->setRedirectUri((string) ($config['redirect_uri'] ?? ''));

        return $client;
    }

    private function ambilKode(string $input): string
    {
        if (str_contains($input, 'code=')) {
            parse_str((string) parse_url($input, PHP_URL_QUERY), $query);

            if (! empty($query['code'])) {
                return (string) $query['code'];
            }
        }

        return trim($input);
    }

    private function simpanEnv(string $key, string $value): void
    {
        $path = base_path('.env');

        if (! is_file($path)) {
            $this->warn('File .env tidak ditemukan. Nilai berikut harus disimpan manual:');
            $this->line($key.'='.$value);

            return;
        }

        $contents = (string) file_get_contents($path);
        $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

        if (preg_match($pattern, $contents) === 1) {
            $contents = (string) preg_replace($pattern, $key.'='.$value, $contents, 1);
        } else {
            $contents = rtrim($contents).PHP_EOL.$key.'='.$value.PHP_EOL;
        }

        file_put_contents($path, $contents);
    }
}
