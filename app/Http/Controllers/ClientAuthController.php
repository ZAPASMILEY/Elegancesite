<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ClientAuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.client-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'login' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string'],
        ]);

        $rawLogin = trim((string) $request->input('login'));
        $isEmail = str_contains($rawLogin, '@');

        $field = $isEmail ? 'email' : 'phone';
        $value = $isEmail ? mb_strtolower($rawLogin) : $this->normalizePhone($rawLogin);

        // true = cookie "remember_me" activé pour rester connecté automatiquement
        if (! $value || ! Auth::attempt([$field => $value, 'password' => $request->input('password')], true)) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Identifiants invalides (e-mail/téléphone ou mot de passe).']);
        }

        $request->session()->regenerate();

        $user = Auth::user();
        if (! $user->is_admin && ! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return redirect()->intended(route('home'));
    }

    public function showRegisterForm(): View
    {
        return view('auth.client-register');
    }

    public function register(Request $request): RedirectResponse
    {
        $normalizedPhone = $this->normalizePhone($request->input('phone'));
        $normalizedEmail = filled($request->input('email'))
            ? mb_strtolower(trim((string) $request->input('email')))
            : null;

        $request->merge([
            'email' => $normalizedEmail,
            'phone' => $normalizedPhone,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'email',
                'max:190',
                Rule::unique('users', 'email'),
            ],
            'phone' => [
                'required',
                'string',
                'min:8',
                'max:30',
                Rule::unique('users', 'phone'),
            ],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'email.required' => 'L’adresse e-mail est obligatoire.',
            'phone.required' => 'Le numéro de téléphone est obligatoire pour vous contacter.',
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'is_admin' => false,
        ]);

        event(new Registered($user));

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('verification.notice')
            ->with('status', 'Un lien de confirmation a été envoyé à votre adresse e-mail.');
    }

    public function verificationNotice(): View|RedirectResponse
    {
        if (auth()->user()->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        return view('auth.verify-email');
    }

    public function verifyEmail(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()->route('home')
            ->with('status', 'Votre adresse e-mail a été confirmée.');
    }

    public function resendVerificationEmail(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        $user->sendEmailVerificationNotification();

        return back()->with('status', 'Un nouveau lien de confirmation a été envoyé.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function normalizePhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if (! $digits) {
            return null;
        }

        if (strlen($digits) === 8) {
            return '+226'.$digits;
        }

        if (str_starts_with($digits, '00')) {
            return '+'.substr($digits, 2);
        }

        return '+'.$digits;
    }
}
