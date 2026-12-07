<?php

namespace Tests\Feature\Security;

use App\Mail\VerificationCodeMail;
use App\Models\AuthVerificationCode;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailjetTransportTest extends TestCase
{
    public function test_mailjet_https_transport_sends_verification_code_over_port_443(): void
    {
        Http::fake([
            'https://api.mailjet.com/v3.1/send' => Http::response([
                'Messages' => [
                    ['Status' => 'success'],
                ],
            ], 200),
        ]);

        config([
            'mail.default' => 'mailjet',
            'mail.mailers.mailjet.key' => 'test-api-key',
            'mail.mailers.mailjet.secret' => 'test-secret-key',
            'mail.from.address' => 'contact.excellencedigital.ci@gmail.com',
            'mail.from.name' => 'Excellence Digital Center',
        ]);

        Mail::mailer('mailjet')
            ->to('admin@excellencedc.com')
            ->send(new VerificationCodeMail(
                recipientName: 'Admin EDC',
                code: '654321',
                purpose: AuthVerificationCode::PURPOSE_ADMIN_LOGIN,
            ));

        Http::assertSent(function (Request $request): bool {
            $body = $request->data();
            $message = $body['Messages'][0] ?? [];

            return $request->url() === 'https://api.mailjet.com/v3.1/send'
                && ($message['From']['Email'] ?? '') === 'contact.excellencedigital.ci@gmail.com'
                && ($message['To'][0]['Email'] ?? '') === 'admin@excellencedc.com'
                && str_contains((string) ($message['HTMLPart'] ?? ''), '654321');
        });
    }
}
