<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountController extends Controller
{
    private function deletionEnabled(): bool
    {
        return filter_var(
            Setting::get('allow_account_deletion', true),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    public function edit(Request $request): View
    {
        return view('client.profile', [
            'user' => $request->user(),
            'deletionEnabled' => $this->deletionEnabled(),
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        if (! $this->deletionEnabled()) {
            return redirect()
                ->route('account.edit')
                ->with('error', 'La suppression de compte est temporairement désactivée.');
        }

        /** @var User $user */
        $user = $request->user();

        if (filled($user->password)) {
            $request->validate([
                'password' => ['required', 'current_password'],
                'confirm_delete' => ['accepted'],
            ], [
                'password.required' => 'Veuillez saisir votre mot de passe pour confirmer.',
                'password.current_password' => 'Le mot de passe saisi est incorrect.',
                'confirm_delete.accepted' => 'Veuillez confirmer la suppression de votre compte.',
            ]);
        } else {
            $request->validate([
                'confirmation_text' => ['required', 'in:SUPPRIMER'],
                'confirm_delete' => ['accepted'],
            ], [
                'confirmation_text.required' => 'Tapez SUPPRIMER pour confirmer.',
                'confirmation_text.in' => 'Vous devez taper exactement SUPPRIMER.',
                'confirm_delete.accepted' => 'Veuillez confirmer la suppression de votre compte.',
            ]);
        }

        DB::transaction(function () use ($user): void {
            $user->delete();
        });

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('home')
            ->with('status', 'Votre compte Élégance Noce a bien été supprimé.');
    }
}
