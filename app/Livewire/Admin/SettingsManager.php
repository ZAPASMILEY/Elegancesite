<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('Layouts.Admin')]
class SettingsManager extends Component
{
    use WithFileUploads;

    public $avatarUpload = null;

    public string $adminName = '';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public string $siteName = '';

    public string $currency = '';

    public string $siteTagline = '';

    public string $primaryColor = '#C5A059';

    public string $secondaryColor = '#1A1A1A';

    public string $backgroundColor = '#FAF8F5';

    public string $whatsappNumber = '';

    public string $showroomAddress = '';

    public bool $allowAccountDeletion = true;

    public function mount(): void
    {
        $this->adminName = (string) auth()->user()->name;
        $this->siteName = (string) Setting::get('site_name', 'Élégance Noce');
        $this->currency = (string) Setting::get('currency', 'FCFA');
        $this->siteTagline = (string) Setting::get('site_tagline', '');
        $this->primaryColor = (string) Setting::get('primary_color', '#C5A059');
        $this->secondaryColor = (string) Setting::get('secondary_color', '#1A1A1A');
        $this->backgroundColor = (string) Setting::get('background_color', '#FAF8F5');
        $this->whatsappNumber = (string) Setting::get('whatsapp_number', '');
        $this->showroomAddress = (string) Setting::get('showroom_address', '');
        $this->allowAccountDeletion = filter_var(
            Setting::get('allow_account_deletion', true),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    public function saveProfile(): void
    {
        $this->validate([
            'adminName' => ['required', 'string', 'max:255'],
            'avatarUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'adminName.required' => 'Le nom affiché est obligatoire.',
            'avatarUpload.image' => 'Le fichier doit être une image valide.',
            'avatarUpload.mimes' => 'Formats acceptés : JPG, JPEG, PNG ou WEBP.',
            'avatarUpload.max' => 'La photo ne doit pas dépasser 5 Mo.',
        ]);

        $user = auth()->user();
        $user->name = trim($this->adminName);

        if ($this->avatarUpload) {
            $avatarPath = $this->avatarUpload->store('avatars', 'public');

            if (! is_string($avatarPath)) {
                throw new \RuntimeException('Impossible d’enregistrer la photo de profil.');
            }

            $user->avatar = $avatarPath;
            $this->avatarUpload = null;
        }

        $user->save();
        session()->flash('profile_status', 'Profil mis à jour.');
    }

    public function updatePassword(): void
    {
        $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:8'],
            'newPasswordConfirmation' => ['required', 'same:newPassword'],
        ], [
            'newPassword.min' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.',
            'newPasswordConfirmation.same' => 'La confirmation ne correspond pas au nouveau mot de passe.',
        ]);

        $user = auth()->user();

        if (! Hash::check($this->currentPassword, $user->password)) {
            $this->addError('currentPassword', 'Le mot de passe actuel est incorrect.');

            return;
        }

        $user->password = Hash::make($this->newPassword);
        $user->save();

        $this->reset('currentPassword', 'newPassword', 'newPasswordConfirmation');
        session()->flash('password_status', 'Mot de passe mis à jour.');
    }

    public function saveSettings(): void
    {
        $this->validate([
            'siteName' => ['required', 'string', 'max:150'],
            'currency' => ['required', 'string', 'max:12'],
            'siteTagline' => ['nullable', 'string', 'max:255'],
            'primaryColor' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondaryColor' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'backgroundColor' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'whatsappNumber' => ['nullable', 'string', 'max:40'],
            'showroomAddress' => ['nullable', 'string', 'max:255'],
            'allowAccountDeletion' => ['boolean'],
        ], [
            'siteName.required' => 'Le nom du site est obligatoire.',
            'currency.required' => 'La devise est obligatoire.',
            '*.regex' => 'La couleur doit être au format hexadécimal, par exemple #C5A059.',
        ]);

        $settings = [
            'site_name' => ['value' => trim($this->siteName), 'group' => 'general', 'type' => 'text'],
            'currency' => ['value' => trim($this->currency), 'group' => 'general', 'type' => 'text'],
            'site_tagline' => ['value' => trim($this->siteTagline), 'group' => 'general', 'type' => 'text'],
            'primary_color' => ['value' => $this->primaryColor, 'group' => 'theme', 'type' => 'color'],
            'secondary_color' => ['value' => $this->secondaryColor, 'group' => 'theme', 'type' => 'color'],
            'background_color' => ['value' => $this->backgroundColor, 'group' => 'theme', 'type' => 'color'],
            'whatsapp_number' => ['value' => trim($this->whatsappNumber), 'group' => 'contact', 'type' => 'text'],
            'showroom_address' => ['value' => trim($this->showroomAddress), 'group' => 'contact', 'type' => 'text'],
            'allow_account_deletion' => ['value' => $this->allowAccountDeletion ? '1' : '0', 'group' => 'clients', 'type' => 'boolean'],
        ];

        foreach ($settings as $key => $attributes) {
            Setting::updateOrCreate(['key' => $key], $attributes);
        }

        session()->flash('status', 'Paramètres de la boutique enregistrés.');
    }

    public function render(): View
    {
        return view('livewire.admin.settings-manager');
    }
}
