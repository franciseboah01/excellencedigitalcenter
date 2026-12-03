<?php

namespace App\Services;

use App\Mail\VerificationCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class VerificationEmailSender
{
    public function send(User $user, string $code, string $purpose): void
    {
        $mailable = new VerificationCodeMail(
            $user->name,
            $code,
            $purpose,
        );

        if (config('queue.default', 'sync') !== 'sync') {
            Mail::to($user->email)->queue($mailable);

            return;
        }

        Mail::to($user->email)->send($mailable);
    }
}
