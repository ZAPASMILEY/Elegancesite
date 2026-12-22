<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class EmailVerificationCodeService
{
    public function sendCode(User $user): void
    {
        $code = (string) random_int(100000, 999999);

        $user->forceFill([
            'email_verification_code_hash' => Hash::make($code),
            'email_verification_expires_at' => now()->addMinutes(15),
            'email_verification_attempts' => 0,
        ])->save();

        Mail::raw(
            "Bonjour {$user->name},\n\n"
            . "Votre code de confirmation Élégance Noce est : {$code}\n"
            . "Il expire dans 15 minutes.\n\n"
            . "Si vous n'êtes pas à l'origine de cette inscription, ignorez ce message.",
            function ($message) use ($user) {
                $message->to($user->email)
                    ->subject('Code de confirmation — Élégance Noce');
            }
        );
    }

    public function verifyCode(User $user, string $code): bool
    {
        if (blank($user->email_verification_code_hash) || ! $user->email_verification_expires_at) {
            return false;
        }

        if (now()->greaterThan($user->email_verification_expires_at)) {
            return false;
        }

        if ($user->email_verification_attempts >= 5) {
            return false;
        }

        $user->increment('email_verification_attempts');

        if (! Hash::check(trim($code), $user->email_verification_code_hash)) {
            return false;
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'email_verification_code_hash' => null,
            'email_verification_expires_at' => null,
            'email_verification_attempts' => 0,
        ])->save();

        return true;
    }
}
