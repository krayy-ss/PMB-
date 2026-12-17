<?php

namespace App\Mail\Transport;

use Google\Client as GoogleClient;
use Google\Service\Gmail;
use Google\Service\Gmail\Message as GmailMessage;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;
use Throwable;

class GmailApiTransport extends AbstractTransport
{
    public function __construct(
        private readonly GoogleClient $client,
        private readonly string $senderEmail,
        private readonly string $senderName,
        private readonly string $refreshToken,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->senderEmail === '') {
            throw new TransportException('Alamat GMAIL_API_SENDER_EMAIL belum diisi.');
        }

        if ($this->refreshToken === '') {
            throw new TransportException('GMAIL_API_REFRESH_TOKEN belum diisi. Jalankan php artisan gmail:oauth.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());

        // Gmail API hanya mengizinkan From dari akun yang diautentikasi
        // (atau alias yang sudah diverifikasi pada akun tersebut).
        $email->getHeaders()->remove('From');
        $email->from(new Address($this->senderEmail, $this->senderName));

        try {
            if (! $this->client->getAccessToken()) {
                $this->client->fetchAccessTokenWithRefreshToken($this->refreshToken);
            }

            $raw = rtrim(strtr(base64_encode($email->toString()), '+/', '-_'), '=');

            $gmail = new Gmail($this->client);
            $gmail->users_messages->send('me', new GmailMessage(['raw' => $raw]));
        } catch (Throwable $e) {
            throw new TransportException(
                'Gmail API gagal mengirim email: '.$e->getMessage(),
                0,
                $e
            );
        }
    }

    public function __toString(): string
    {
        return 'gmail-api';
    }
}
