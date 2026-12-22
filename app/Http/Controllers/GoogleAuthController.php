<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            Log::warning('Google sign-in failed.', [
                'exception' => $exception::class,
            ]);

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'La connexion avec Google a échoué. Veuillez réessayer.']);
        }

        $email = $googleUser->getEmail();
        $googleId = $googleUser->getId();
        $googleProfile = $googleUser->getRaw();

        if (
            ! is_string($email)
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ! is_string($googleId)
            || $googleId === ''
            || ($googleProfile['email_verified'] ?? false) !== true
        ) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Google n’a pas confirmé l’adresse e-mail de ce compte.']);
        }

        $user = User::query()
            ->where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            if ($user->google_id !== null && $user->google_id !== $googleId) {
                return redirect()
                    ->route('login')
                    ->withErrors(['email' => 'Ce compte est déjà associé à un autre compte Google.']);
            }

            $user->forceFill([
                'google_id' => $googleId,
                'avatar' => $googleUser->getAvatar(),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        } else {
            $user = User::create([
                'name' => $googleUser->getName() ?: Str::before($email, '@'),
                'email' => $email,
                'google_id' => $googleId,
                'avatar' => $googleUser->getAvatar(),
                'password' => Hash::make(Str::random(64)),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        return redirect()->intended(route('home'));
    }
}
