<?php

namespace App\Mail;

use App\Models\AuthVerificationCode;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerificationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $recipientName,
        public readonly string $code,
        public readonly string $purpose,
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->purpose) {
            AuthVerificationCode::PURPOSE_PASSWORD_RESET => 'Code de réinitialisation de mot de passe — EDC',
            AuthVerificationCode::PURPOSE_ADMIN_LOGIN => 'Code de connexion Administration / Formateur — EDC',
            default => 'Vérification de votre adresse e-mail — EDC',
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verification-code',
            with: [
                'isPasswordReset' => $this->purpose === AuthVerificationCode::PURPOSE_PASSWORD_RESET,
                'isAdminLogin' => $this->purpose === AuthVerificationCode::PURPOSE_ADMIN_LOGIN,
            ],
        );
    }
}
