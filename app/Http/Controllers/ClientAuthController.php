<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\EmailVerificationCodeService;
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
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Identifiants invalides.']);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();

        if ($user->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        if (! $user->hasPhone()) {
            return redirect()->route('phone.complete');
        }

        return redirect()->intended(route('home'));
    }

    public function showRegisterForm(): View
    {
        return view('auth.client-register');
    }

    public function register(Request $request, EmailVerificationCodeService $codeService): RedirectResponse
    {
        $validated = $request->validate([
            'name'                  => ['required', 'string', 'max:120'],
            'email'                 => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'phone'                 => ['required', 'string', 'min:8', 'max:30', Rule::unique('users', 'phone')],
            'password'              => ['required', 'confirmed', Password::min(8)],
            'password_confirmation' => ['required'],
        ], [
            'name.required'                  => 'Le nom complet est obligatoire.',
            'email.required'                 => 'L’adresse e-mail est obligatoire.',
            'email.email'                    => 'Veuillez saisir une adresse e-mail valide.',
            'email.unique'                   => 'Cette adresse e-mail est déjà utilisée.',
            'phone.required'                 => 'Le numéro WhatsApp est obligatoire.',
            'phone.min'                      => 'Le numéro WhatsApp doit contenir au moins 8 chiffres.',
            'phone.unique'                   => 'Ce numéro WhatsApp est déjà associé à un compte.',
            'password.required'              => 'Le mot de passe est obligatoire.',
            'password.min'                   => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed'             => 'La confirmation du mot de passe ne correspond pas.',
            'password_confirmation.required' => 'Veuillez confirmer votre mot de passe.',
        ]);

        // Normalisation Burkina Faso (8 chiffres -> +226...)
        $digits = preg_replace('/\D+/', '', $validated['phone']);
        if (strlen($digits) === 8) {
            $digits = '226' . $digits;
        }

        $user = User::create([
            'name'              => trim($validated['name']),
            'email'             => strtolower(trim($validated['email'])),
            'phone'             => '+' . $digits,
            'password'          => Hash::make($validated['password']),
            'is_admin'          => false,
            'email_verified_at' => null,
        ]);

        // Envoi immédiat du code de confirmation à 6 chiffres lors de l'inscription
        $codeService->sendCode($user);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('verification.notice')
            ->with('status', 'Compte créé ! Un code de confirmation à 6 chiffres a été envoyé à votre adresse e-mail.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
