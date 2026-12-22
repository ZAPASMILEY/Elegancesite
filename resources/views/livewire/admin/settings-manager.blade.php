<div class="w-full max-w-none space-y-6">
    @php
        $authUser = auth()->user();
        $rawAvatar = $authUser?->avatar;
        $cleanAvatar = filled($rawAvatar)
            ? ltrim((string) preg_replace('#^(public/|storage/)#', '', (string) $rawAvatar), '/')
            : null;
        $avatarUrl = $cleanAvatar
            ? (\Illuminate\Support\Str::startsWith($cleanAvatar, ['http://', 'https://'])
                ? $cleanAvatar
                : asset('storage/' . $cleanAvatar))
            : null;
        $avatarVersion = md5((string) $cleanAvatar . '|' . (string) $authUser?->updated_at);
    @endphp

    @if(session('status'))
        <div class="border border-emerald-200 bg-emerald-50 text-emerald-900 px-4 py-3 text-xs rounded">
            {{ session('status') }}
        </div>
    @endif

    @if(session('profile_status'))
        <div class="border border-emerald-200 bg-emerald-50 text-emerald-900 px-4 py-3 text-xs rounded">
            {{ session('profile_status') }}
        </div>
    @endif

    @if(session('password_status'))
        <div class="border border-emerald-200 bg-emerald-50 text-emerald-900 px-4 py-3 text-xs rounded">
            {{ session('password_status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 w-full">
        <section class="bg-white border border-stone-200 p-6 space-y-5 w-full">
            <div class="border-b border-stone-100 pb-3">
                <h2 class="text-xs font-semibold uppercase tracking-[0.14em] text-stone-900">
                    Profil administrateur
                </h2>
                <p class="text-xs text-stone-500 mt-0.5">
                    Photo affichée dans l’en-tête du tableau de bord.
                </p>
            </div>

            <form wire:submit="saveProfile" class="space-y-4">
                <div class="flex flex-wrap items-center gap-4">
                    @if(isset($avatarUpload) && $avatarUpload)
                        <img src="{{ $avatarUpload->temporaryUrl() }}"
                             alt="Aperçu avatar"
                             wire:key="avatar-preview-{{ $avatarUpload->getFilename() }}"
                             class="w-16 h-16 rounded-full object-cover border border-[#C5A059] shrink-0">
                    @elseif($avatarUrl)
                        <img src="{{ $avatarUrl }}?v={{ $avatarVersion }}"
                             alt="{{ $authUser?->name ?? 'Admin' }}"
                             wire:key="avatar-saved-{{ $avatarVersion }}"
                             class="w-16 h-16 rounded-full object-cover border border-[#C5A059] shrink-0">
                    @else
                        <div class="w-16 h-16 rounded-full bg-[#1A1A1A] text-[#C5A059] text-lg font-serif flex items-center justify-center shrink-0">
                            {{ strtoupper(mb_substr($authUser?->name ?? 'A', 0, 1)) }}
                        </div>
                    @endif

                    <div class="flex-1 min-w-[200px]">
                        <input type="file"
                               wire:model="avatarUpload"
                               accept=".jpg,.jpeg,.png,.webp,image/*"
                               class="block w-full text-xs text-stone-600 file:mr-3 file:py-1.5 file:px-3 file:border file:border-stone-300 file:bg-stone-50 file:text-xs file:font-medium file:text-stone-800 hover:file:bg-stone-100">
                        @error('avatarUpload')
                            <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] uppercase tracking-[0.12em] text-stone-600 mb-1.5">
                        Nom affiché
                    </label>
                    <input type="text"
                           wire:model="adminName"
                           class="w-full border border-stone-200 px-3.5 py-2 text-sm text-stone-900 focus:outline-none focus:border-stone-500">
                    @error('adminName')
                        <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-1">
                    <button type="submit"
                            wire:loading.attr="disabled"
                            class="bg-[#1A1A1A] hover:bg-[#C5A059] text-white text-xs uppercase tracking-[0.14em] font-semibold px-5 py-2.5 transition disabled:opacity-60">
                        Enregistrer le profil
                    </button>
                </div>
            </form>
        </section>

        <section class="bg-white border border-stone-200 p-6 space-y-5 w-full">
            <div class="border-b border-stone-100 pb-3">
                <h2 class="text-xs font-semibold uppercase tracking-[0.14em] text-stone-900">
                    Changer le mot de passe
                </h2>
                <p class="text-xs text-stone-500 mt-0.5">
                    Minimum 8 caractères.
                </p>
            </div>

            <form wire:submit="updatePassword" class="space-y-4">
                <div>
                    <label class="block text-[11px] uppercase tracking-[0.12em] text-stone-600 mb-1.5">
                        Mot de passe actuel
                    </label>
                    <input type="password"
                           wire:model="currentPassword"
                           autocomplete="current-password"
                           class="w-full border border-stone-200 px-3.5 py-2 text-sm text-stone-900 focus:outline-none focus:border-stone-500">
                    @error('currentPassword')
                        <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-[11px] uppercase tracking-[0.12em] text-stone-600 mb-1.5">
                        Nouveau mot de passe
                    </label>
                    <input type="password"
                           wire:model="newPassword"
                           autocomplete="new-password"
                           class="w-full border border-stone-200 px-3.5 py-2 text-sm text-stone-900 focus:outline-none focus:border-stone-500">
                    @error('newPassword')
                        <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-[11px] uppercase tracking-[0.12em] text-stone-600 mb-1.5">
                        Confirmer le mot de passe
                    </label>
                    <input type="password"
                           wire:model="newPasswordConfirmation"
                           autocomplete="new-password"
                           class="w-full border border-stone-200 px-3.5 py-2 text-sm text-stone-900 focus:outline-none focus:border-stone-500">
                </div>

                <div class="pt-1">
                    <button type="submit"
                            wire:loading.attr="disabled"
                            class="bg-[#1A1A1A] hover:bg-[#C5A059] text-white text-xs uppercase tracking-[0.14em] font-semibold px-5 py-2.5 transition disabled:opacity-60">
                        Mettre à jour le mot de passe
                    </button>
                </div>
            </form>
        </section>
    </div>

    <section class="bg-white border border-stone-200 p-6 space-y-5 w-full">
        <div class="border-b border-stone-100 pb-3">
            <h2 class="text-xs font-semibold uppercase tracking-[0.14em] text-stone-900">
                Identité &amp; paramètres de la boutique
            </h2>
            <p class="text-xs text-stone-500 mt-0.5">
                Toute modification s’applique automatiquement sur la vitrine client.
            </p>
        </div>

        <form wire:submit="saveSettings" class="space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[11px] uppercase tracking-[0.12em] text-stone-600 mb-1.5">
                        Nom du site
                    </label>
                    <input type="text"
                           wire:model="siteName"
                           class="w-full border border-stone-200 px-3.5 py-2 text-sm text-stone-900 focus:outline-none focus:border-stone-500">
                    @error('siteName')
                        <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-[11px] uppercase tracking-[0.12em] text-stone-600 mb-1.5">
                        Devise
                    </label>
                    <input type="text"
                           wire:model="currency"
                           class="w-full border border-stone-200 px-3.5 py-2 text-sm text-stone-900 focus:outline-none focus:border-stone-500">
                    @error('currency')
                        <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label class="block text-[11px] uppercase tracking-[0.12em] text-stone-600 mb-1.5">
                    Slogan (bandeau du haut &amp; pied de page)
                </label>
                <input type="text"
                       wire:model="siteTagline"
                       class="w-full border border-stone-200 px-3.5 py-2 text-sm text-stone-900 focus:outline-none focus:border-stone-500">
                @error('siteTagline')
                    <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[11px] uppercase tracking-[0.12em] text-stone-600 mb-1.5">
                        Couleur principale
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="color" wire:model.live="primaryColor" class="w-10 h-10 border border-stone-200 p-0.5 bg-white cursor-pointer">
                        <input type="text" wire:model.live="primaryColor" class="flex-1 border border-stone-200 px-3 py-2 text-xs text-stone-800">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] uppercase tracking-[0.12em] text-stone-600 mb-1.5">
                        Couleur secondaire
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="color" wire:model.live="secondaryColor" class="w-10 h-10 border border-stone-200 p-0.5 bg-white cursor-pointer">
                        <input type="text" wire:model.live="secondaryColor" class="flex-1 border border-stone-200 px-3 py-2 text-xs text-stone-800">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] uppercase tracking-[0.12em] text-stone-600 mb-1.5">
                        Couleur de fond
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="color" wire:model.live="backgroundColor" class="w-10 h-10 border border-stone-200 p-0.5 bg-white cursor-pointer">
                        <input type="text" wire:model.live="backgroundColor" class="flex-1 border border-stone-200 px-3 py-2 text-xs text-stone-800">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[11px] uppercase tracking-[0.12em] text-stone-600 mb-1.5">
                        Numéro WhatsApp
                    </label>
                    <input type="text"
                           wire:model="whatsappNumber"
                           class="w-full border border-stone-200 px-3.5 py-2 text-sm text-stone-900 focus:outline-none focus:border-stone-500">
                </div>

                <div>
                    <label class="block text-[11px] uppercase tracking-[0.12em] text-stone-600 mb-1.5">
                        Adresse du showroom
                    </label>
                    <input type="text"
                           wire:model="showroomAddress"
                           class="w-full border border-stone-200 px-3.5 py-2 text-sm text-stone-900 focus:outline-none focus:border-stone-500">
                </div>
            </div>
            <label class="flex items-center justify-between gap-4 border border-stone-200 p-4">
    <div>
        <span class="block text-sm font-medium text-stone-900">Autoriser la suppression de compte client</span>
        <span class="block text-xs text-stone-500">Affiche le lien « Mon compte » et autorise DELETE /mon-compte.</span>
    </div>
    <input type="checkbox" wire:model="allowAccountDeletion" class="h-4 w-4 accent-[#C5A059]">
</label>


            <div class="pt-1">
                <button type="submit"
                        wire:loading.attr="disabled"
                        class="bg-[#1A1A1A] hover:bg-[#C5A059] text-white text-xs uppercase tracking-[0.14em] font-semibold px-5 py-2.5 transition disabled:opacity-60">
                    Enregistrer les paramètres
                </button>
            </div>
        </form>
    </section>
</div>
