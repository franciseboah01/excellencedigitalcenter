<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

class MailjetHttpTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $secretKey,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->apiKey === '' || $this->secretKey === '') {
            throw new TransportException('Clés API Mailjet manquantes (MAIL_USERNAME / MAIL_PASSWORD).');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $fromList = $email->getFrom();
        $from = $fromList[0] ?? new Address(
            (string) config('mail.from.address', 'no-reply@excellencedc.com'),
            (string) config('mail.from.name', 'Excellence Digital Center'),
        );

        $formatAddresses = static fn (array $addresses): array => array_map(
            static fn (Address $address): array => [
                'Email' => $address->getAddress(),
                'Name' => $address->getName() !== '' ? $address->getName() : $address->getAddress(),
            ],
            $addresses,
        );

        $payloadMessage = [
            'From' => [
                'Email' => $from->getAddress(),
                'Name' => $from->getName() !== '' ? $from->getName() : $from->getAddress(),
            ],
            'To' => $formatAddresses($email->getTo()),
            'Subject' => (string) $email->getSubject(),
        ];

        if ($email->getCc() !== []) {
            $payloadMessage['Cc'] = $formatAddresses($email->getCc());
        }

        if ($email->getBcc() !== []) {
            $payloadMessage['Bcc'] = $formatAddresses($email->getBcc());
        }

        $replyTo = $email->getReplyTo();
        if ($replyTo !== []) {
            $payloadMessage['ReplyTo'] = [
                'Email' => $replyTo[0]->getAddress(),
                'Name' => $replyTo[0]->getName() !== '' ? $replyTo[0]->getName() : $replyTo[0]->getAddress(),
            ];
        }

        $htmlBody = $email->getHtmlBody();
        if (is_string($htmlBody) && $htmlBody !== '') {
            $payloadMessage['HTMLPart'] = $htmlBody;
        }

        $textBody = $email->getTextBody();
        if (is_string($textBody) && $textBody !== '') {
            $payloadMessage['TextPart'] = $textBody;
        }

        $response = Http::withBasicAuth($this->apiKey, $this->secretKey)
            ->timeout(15)
            ->acceptJson()
            ->post('https://api.mailjet.com/v3.1/send', [
                'Messages' => [$payloadMessage],
            ]);

        if (! $response->successful()) {
            throw new TransportException(
                "Erreur API Mailjet HTTP {$response->status()}: ".$response->body(),
            );
        }

        $firstStatus = $response->json('Messages.0.Status');
        if ($firstStatus !== null && $firstStatus !== 'success') {
            throw new TransportException(
                'Mailjet a refusé l’envoi : '.$response->body(),
            );
        }
    }

    public function __toString(): string
    {
        return 'mailjet+https';
    }
}
