@extends('Layouts.App')

@section('content')
    <div class="py-12 px-4">
        <div class="max-w-md mx-auto bg-white border border-stone-200 p-6 space-y-5">
            <h1 class="font-serif text-2xl text-[#1A1A1A]">Confirmez votre adresse e-mail</h1>

            @if(session('status'))
                <p class="border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-800">
                    {{ session('status') }}
                </p>
            @endif

            <p class="text-sm text-stone-600">
                Un code de confirmation à 6 chiffres a été envoyé à
                <strong class="text-stone-900">{{ auth()->user()->email }}</strong>.
                Saisissez-le ci-dessous pour activer votre compte.
            </p>

            <form method="POST" action="{{ route('verification.code.verify') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="code" class="block text-xs uppercase tracking-wider text-stone-600 mb-1.5">
                        Code de confirmation (6 chiffres)
                    </label>
                    <input id="code"
                           type="text"
                           name="code"
                           inputmode="numeric"
                           autocomplete="one-time-code"
                           maxlength="6"
                           required
                           autofocus
                           placeholder="123456"
                           class="w-full border border-stone-300 px-3 py-2.5 text-center tracking-[0.35em] text-base font-semibold focus:outline-none focus:border-stone-900">
                    @error('code')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                        class="w-full bg-[#C5A059] hover:bg-[#1A1A1A] text-white text-xs uppercase tracking-wider font-semibold py-2.5 transition">
                    Valider le code
                </button>
            </form>

            <form method="POST" action="{{ route('verification.code.resend') }}">
                @csrf
                <button type="submit"
                        class="w-full border border-stone-300 hover:border-stone-900 text-stone-800 text-xs uppercase tracking-wider font-semibold py-2.5 transition">
                    Renvoyer un nouveau code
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
@endsection
