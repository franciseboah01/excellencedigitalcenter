<?php

namespace App\Services;

use App\Mail\VerificationCodeMail;
use App\Models\AuthVerificationCode;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class VerificationEmailSender
{
    public function send(User $user, string $code, string $purpose): void
    {
        $mailer = (string) config('mail.default', 'log');
        $smtpHost = (string) config('mail.mailers.smtp.host', '');
        $username = (string) config('mail.mailers.smtp.username', '');
        $password = (string) config('mail.mailers.smtp.password', '');

        // On shared hosts (e.g. Alwaysdata) where web workers drop outbound SMTP,
        // use Mailjet's HTTPS Send API v3.1 directly with the same API/Secret keys.
        if (
            $mailer === 'smtp'
            && str_contains(strtolower($smtpHost), 'mailjet.com')
            && $username !== ''
            && $password !== ''
        ) {
            $this->sendViaMailjetApi($user, $code, $purpose, $username, $password);

            return;
        }

        Mail::to($user->email)->send(new VerificationCodeMail(
            $user->name,
            $code,
            $purpose,
        ));
    }

    private function sendViaMailjetApi(
        User $user,
        string $code,
        string $purpose,
        string $apiKey,
        string $secretKey,
    ): void {
        $isPasswordReset = $purpose === AuthVerificationCode::PURPOSE_PASSWORD_RESET;
        $subject = $isPasswordReset
            ? 'Code de réinitialisation de mot de passe — EDC'
            : 'Vérification de votre adresse e-mail — EDC';

        $html = view('emails.verification-code', [
            'recipientName' => $user->name,
            'code' => $code,
            'isPasswordReset' => $isPasswordReset,
        ])->render();

        $text = $isPasswordReset
            ? "Bonjour {$user->name},\n\nVotre code de réinitialisation de mot de passe EDC est : {$code}\nCe code est valable 15 minutes."
            : "Bonjour {$user->name},\n\nVotre code de vérification d'adresse e-mail EDC est : {$code}\nCe code est valable 15 minutes.";

        $fromAddress = (string) config('mail.from.address', 'no-reply@excellencedc.com');
        $fromName = (string) config('mail.from.name', 'Excellence Digital Center');

        $response = Http::withBasicAuth($apiKey, $secretKey)
            ->timeout(15)
            ->acceptJson()
            ->post('https://api.mailjet.com/v3.1/send', [
                'Messages' => [
                    [
                        'From' => [
                            'Email' => $fromAddress,
                            'Name' => $fromName,
                        ],
                        'To' => [
                            [
                                'Email' => $user->email,
                                'Name' => $user->name,
                            ],
                        ],
                        'Subject' => $subject,
                        'TextPart' => $text,
                        'HTMLPart' => $html,
                    ],
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Mailjet API error ('.$response->status().'): '.$response->body()
            );
        }
    }
}
