<?php

namespace App\Http\Controllers;

use App\Services\EmailVerificationCodeService;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthVerificationController extends Controller
{
    public function verifyNotice(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->hasVerifiedEmail()) {
            return $user->hasPhone()
                ? redirect()->route('home')
                : redirect()->route('phone.complete');
        }

        return view('auth.verify-email', [
            'user' => $user,
        ]);
    }

    public function verifyCode(Request $request, EmailVerificationCodeService $codeService): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Veuillez saisir le code à 6 chiffres.',
            'code.digits' => 'Le code doit contenir exactement 6 chiffres.',
        ]);

        $user = $request->user();

        if ($user->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        if (! $codeService->verifyCode($user, $validated['code'])) {
            return back()->withErrors([
                'code' => 'Code invalide, expiré ou trop de tentatives. Demandez un nouveau code.',
            ]);
        }

        if (blank($user->phone)) {
            return redirect()
                ->route('phone.complete')
                ->with('status', 'Adresse e-mail confirmée. Veuillez renseigner votre numéro WhatsApp.');
        }

        return redirect()
            ->route('home')
            ->with('status', 'Votre adresse e-mail est confirmée.');
    }

    public function resendCode(Request $request, EmailVerificationCodeService $codeService): RedirectResponse
    {
        $user = $request->user();

        if ($user->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        $codeService->sendCode($user);

        return back()->with('status', 'Un nouveau code de confirmation a été envoyé à votre adresse e-mail.');
    }

    public function verifyEmail(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        $user = $request->user();

        if (blank($user->phone)) {
            return redirect()
                ->route('phone.complete')
                ->with('status', 'Adresse e-mail vérifiée. Veuillez renseigner votre numéro WhatsApp.');
        }

        return redirect()
            ->route('home')
            ->with('status', 'Votre adresse e-mail est vérifiée.');
    }

    public function resendEmail(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        $user->sendEmailVerificationNotification();

        return back()->with('status', 'Un nouveau lien de vérification a été envoyé.');
    }

    public function showPhoneForm(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        if (filled($user->phone)) {
            return redirect()->route('home');
        }

        return view('auth.complete-phone', [
            'user' => $user,
        ]);
    }

    public function savePhone(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:8', 'max:30', Rule::unique('users', 'phone')->ignore($user->id)],
        ], [
            'phone.required' => 'Le numéro WhatsApp est obligatoire.',
            'phone.unique' => 'Ce numéro WhatsApp est déjà associé à un compte.',
        ]);

        $digits = preg_replace('/\D+/', '', $validated['phone']);
        if (strlen($digits) === 8) {
            $digits = '226' . $digits;
        }

        $user->forceFill([
            'phone' => '+' . $digits,
        ])->save();

        return redirect()
            ->route('home')
            ->with('status', 'Numéro WhatsApp enregistré.');
    }
}
