@extends('Layouts.App')

@section('content')
    <section class="relative isolate overflow-hidden bg-[#FAF8F4] px-4 py-10 sm:px-6 sm:py-14 lg:px-8 lg:py-20">
        <div aria-hidden="true" class="pointer-events-none absolute -left-32 top-16 -z-10 h-80 w-80 rounded-full border border-[#C5A059]/15"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-40 -right-24 -z-10 h-96 w-96 rounded-full border border-[#C5A059]/15"></div>

        <div class="mx-auto max-w-lg border border-stone-200 bg-white px-6 py-10 shadow-[0_24px_80px_rgba(26,26,26,0.08)] sm:px-12 sm:py-14">
            <header class="space-y-3 text-center">
                <p class="text-[10px] font-semibold uppercase tracking-[0.22em] text-[#9A6B18]">
                    Espace client
                </p>
                <h1 class="font-serif text-3xl text-stone-950 sm:text-4xl">
                    Créer un compte
                </h1>
                <p class="text-sm leading-6 text-stone-500">
                    Créez votre compte avec Google ou par adresse e-mail.
                </p>
            </header>

            {{-- Option 1 : Google --}}
            <a href="{{ route('google.redirect') }}"
               class="mt-8 inline-flex w-full items-center justify-center gap-3 border border-stone-300 px-4 py-3 text-sm font-medium text-stone-700 transition hover:border-stone-500 hover:bg-stone-50">
                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                </svg>
                <span>S’inscrire avec Google</span>
            </a>

            <div class="my-6 flex items-center gap-3">
                <div class="h-px flex-1 bg-stone-200"></div>
                <span class="text-[10px] uppercase tracking-[0.16em] text-stone-400">ou par e-mail</span>
                <div class="h-px flex-1 bg-stone-200"></div>
            </div>

            {{-- Option 2 : Inscription par e-mail --}}
            <form method="POST" action="{{ route('register.submit') }}" class="space-y-5">
                @csrf

                <div class="space-y-2">
                    <label for="name" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-stone-700">
                        Nom complet
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required
                           autocomplete="name"
                           placeholder="Votre nom et prénom"
                           class="w-full border border-stone-200 bg-stone-50 px-4 py-3 text-sm text-stone-900 outline-none transition placeholder:text-stone-400 focus:border-[#C5A059] focus:bg-white focus:ring-4 focus:ring-[#C5A059]/10">
                    @error('name')
                        <p class="text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-2">
                    <label for="email" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-stone-700">
                        Adresse e-mail
                    </label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required
                           autocomplete="email"
                           placeholder="vous@exemple.com"
                           class="w-full border border-stone-200 bg-stone-50 px-4 py-3 text-sm text-stone-900 outline-none transition placeholder:text-stone-400 focus:border-[#C5A059] focus:bg-white focus:ring-4 focus:ring-[#C5A059]/10">
                    @error('email')
                        <p class="text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-2">
                    <label for="phone" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-stone-700">
                        Numéro WhatsApp
                    </label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}" required
                           autocomplete="tel"
                           placeholder="+226 55 98 41 96"
                           class="w-full border border-stone-200 bg-stone-50 px-4 py-3 text-sm text-stone-900 outline-none transition placeholder:text-stone-400 focus:border-[#C5A059] focus:bg-white focus:ring-4 focus:ring-[#C5A059]/10">
                    @error('phone')
                        <p class="text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-2">
                    <label for="password" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-stone-700">
                        Mot de passe
                    </label>
                    <input type="password" id="password" name="password" required
                           autocomplete="new-password"
                           placeholder="Minimum 8 caractères"
                           class="w-full border border-stone-200 bg-stone-50 px-4 py-3 text-sm text-stone-900 outline-none transition placeholder:text-stone-400 focus:border-[#C5A059] focus:bg-white focus:ring-4 focus:ring-[#C5A059]/10">
                    @error('password')
                        <p class="text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-2">
                    <label for="password_confirmation" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-stone-700">
                        Confirmer le mot de passe
                    </label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required
                           autocomplete="new-password"
                           placeholder="Retapez votre mot de passe"
                           class="w-full border border-stone-200 bg-stone-50 px-4 py-3 text-sm text-stone-900 outline-none transition placeholder:text-stone-400 focus:border-[#C5A059] focus:bg-white focus:ring-4 focus:ring-[#C5A059]/10">
                </div>

                <button type="submit"
                        class="w-full bg-[#1A1A1A] px-4 py-3.5 text-[11px] font-semibold uppercase tracking-[0.18em] text-white transition hover:bg-[#9A6B18] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#C5A059]">
                    Créer mon compte par e-mail
                </button>
            </form>

            <p class="mt-8 border-t border-stone-100 pt-5 text-center text-sm text-stone-600">
                Déjà un compte ?
                <a href="{{ route('login') }}" class="font-semibold text-[#8A6218] underline decoration-[#D8B66A] underline-offset-4 transition hover:text-stone-950">
                    Se connecter
                </a>
            </p>
        </div>
    </section>
@endsection
