<x-layouts.app>
    <div class="py-12 px-4">
        <form method="POST" action="{{ route('login.submit') }}" class="max-w-md mx-auto bg-white border border-stone-200 p-6 space-y-4">
            @csrf
            <h1 class="font-serif text-2xl text-[#1A1A1A]">Connexion client</h1>

            <div>
                <label class="block text-[11px] uppercase tracking-wider text-stone-600 mb-1">E-mail ou numéro de téléphone</label>
                <input type="text" name="login" value="{{ old('login') }}" required autofocus
                       placeholder="Ex: cliente@exemple.com ou 70 12 34 56"
                       class="w-full border border-stone-200 px-3 py-2 text-xs focus:outline-none focus:border-[#C5A059]">
                @error('login') <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-[11px] uppercase tracking-wider text-stone-600 mb-1">Mot de passe</label>
                <input type="password" name="password" required
                       class="w-full border border-stone-200 px-3 py-2 text-xs focus:outline-none focus:border-[#C5A059]">
            </div>

            <label class="inline-flex items-center gap-2 text-xs text-stone-600">
                <input type="checkbox" name="remember" class="rounded border-stone-300">
                <span>Rester connecté(e)</span>
            </label>

            <button type="submit" class="w-full bg-[#1A1A1A] hover:bg-[#C5A059] text-white text-xs uppercase tracking-wider font-semibold py-2.5 transition">
                Se connecter
            </button>

            <p class="text-xs text-center text-stone-500 pt-2">
                Pas encore de compte ?
                <a href="{{ route('register') }}" class="text-[#C5A059] hover:underline">Créer un compte</a>
            </p>
        </form>
    </div>
</x-layouts.app>
