<x-layouts.app>
    <div class="py-12 px-4">
        <form method="POST" action="{{ route('register.submit') }}" class="max-w-md mx-auto bg-white border border-stone-200 p-6 space-y-4">
            @csrf
            <h1 class="font-serif text-2xl text-[#1A1A1A]">Créer un compte client</h1>

            <div>
                <label class="block text-[11px] uppercase tracking-wider text-stone-600 mb-1">Nom complet *</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full border border-stone-200 px-3 py-2 text-xs focus:outline-none focus:border-[#C5A059]">
                @error('name') <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-[11px] uppercase tracking-wider text-stone-600 mb-1">Adresse e-mail *</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       placeholder="cliente@exemple.com"
                       class="w-full border border-stone-200 px-3 py-2 text-xs focus:outline-none focus:border-[#C5A059]">
                @error('email') <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-[11px] uppercase tracking-wider text-stone-600 mb-1">Numéro de téléphone (WhatsApp / Appel) *</label>
                <input type="tel" name="phone" value="{{ old('phone') }}" required
                       placeholder="Ex: 70 12 34 56 ou +22670123456"
                       class="w-full border border-stone-200 px-3 py-2 text-xs focus:outline-none focus:border-[#C5A059]">
                @error('phone') <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-[11px] uppercase tracking-wider text-stone-600 mb-1">Mot de passe *</label>
                <input type="password" name="password" required
                       class="w-full border border-stone-200 px-3 py-2 text-xs focus:outline-none focus:border-[#C5A059]">
                @error('password') <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-[11px] uppercase tracking-wider text-stone-600 mb-1">Confirmer le mot de passe *</label>
                <input type="password" name="password_confirmation" required
                       class="w-full border border-stone-200 px-3 py-2 text-xs focus:outline-none focus:border-[#C5A059]">
            </div>

            <button type="submit" class="w-full bg-[#1A1A1A] hover:bg-[#C5A059] text-white text-xs uppercase tracking-wider font-semibold py-2.5 transition">
                Créer mon compte
            </button>

            <p class="text-xs text-center text-stone-500 pt-2">
                Déjà un compte ?
                <a href="{{ route('login') }}" class="text-[#C5A059] hover:underline">Se connecter</a>
            </p>
        </form>
    </div>
</x-layouts.app>
