<x-layouts.app>
    <div class="py-12 px-4">
        <div class="max-w-md mx-auto bg-white border border-stone-200 p-6 space-y-5">
            <h1 class="font-serif text-2xl text-[#1A1A1A]">Confirmez votre adresse e-mail</h1>

            @if(session('status'))
                <p class="border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-800">
                    {{ session('status') }}
                </p>
            @endif

            <p class="text-sm text-stone-600">
                Un lien de confirmation a été envoyé à
                <strong class="text-stone-900">{{ auth()->user()->email }}</strong>.
                Cliquez sur ce lien pour activer votre compte.
            </p>

            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit"
                        class="w-full bg-[#1A1A1A] hover:bg-[#C5A059] text-white text-xs uppercase tracking-wider font-semibold py-2.5 transition">
                    Renvoyer le lien de confirmation
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="text-center">
                @csrf
                <button type="submit" class="text-xs text-stone-500 hover:text-stone-900 underline">
                    Se déconnecter
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
