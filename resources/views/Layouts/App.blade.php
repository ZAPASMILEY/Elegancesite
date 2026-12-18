<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ \App\Models\Setting::get('site_name', 'Élégance Noce') }} — {{ \App\Models\Setting::get('site_tagline', 'Maison de Couture — Mariage & Cérémonie') }}</title>

    <script src="https://cdn.tailwindcss.com"></script>

    @php
        $primaryColor = \App\Models\Setting::get('primary_color', '#C5A059');
        $secondaryColor = \App\Models\Setting::get('secondary_color', '#1A1A1A');
        $backgroundColor = \App\Models\Setting::get('background_color', '#FFFFFF');
        $siteName = \App\Models\Setting::get('site_name', 'Élégance Noce');
        $siteTagline = \App\Models\Setting::get('site_tagline', 'Robes de Mariée, Cérémonie & Soirée');
        $whatsappRaw = preg_replace('/[^0-9]/', '', (string) \App\Models\Setting::get('whatsapp_number', ''));
        $cartCount = collect(session('cart', []))->sum('quantity');
        $headerCategories = \App\Models\Category::where('is_active', true)->orderBy('sort_order')->get();
        $currentCategory = request()->route('slug') ?? request('category');
    @endphp

    <style>
        :root {
            --brand-primary: {{ $primaryColor }};
            --brand-secondary: {{ $secondaryColor }};
            --brand-bg: {{ $backgroundColor }};
        }

        body {
            background-color: var(--brand-bg);
            color: var(--brand-secondary);
        }

        .text-primary-brand {
            color: var(--brand-primary);
        }

        .bg-primary-brand {
            background-color: var(--brand-primary);
        }

        .border-primary-brand {
            border-color: var(--brand-primary);
        }

        .btn-primary {
            background-color: var(--brand-primary);
            color: #FFFFFF;
        }

        .btn-dark-brand {
            background-color: var(--brand-secondary);
            color: #FFFFFF;
        }
    </style>
</head>
<body class="antialiased selection:bg-stone-900 selection:text-white flex flex-col min-h-screen overflow-x-clip">

    {{-- Bandeau supérieur crème fin --}}
    <div class="w-full bg-[#FCF2E6] text-stone-800 text-[11px] tracking-[0.06em] py-1.5 px-4 text-center border-b border-amber-200/50">
        <span class="font-medium">{{ $siteName }}</span>
        <span class="mx-1.5 text-stone-400">&middot;</span>
        <span>{{ $siteTagline }}</span>
    </div>

    {{-- Barre supérieure : recherche à gauche, marque au centre, auth + panier + whatsapp à droite --}}
    <header class="bg-white border-b border-stone-200/80 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="h-14 sm:h-16 flex items-center justify-between gap-4">

                {{-- Recherche à gauche --}}
                <form action="{{ route('home') }}" method="GET" class="hidden md:flex items-center w-52 lg:w-60">
                    <div class="relative w-full">
                        <input type="text"
                               name="q"
                               value="{{ request('q') }}"
                               placeholder="Rechercher..."
                               class="w-full bg-stone-100/80 border border-stone-200/90 rounded-full pl-3.5 pr-8 py-1.5 text-xs text-stone-800 placeholder:text-stone-400 focus:outline-none focus:border-stone-500">
                        <button type="submit"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-stone-500 hover:text-stone-900 text-xs"
                                aria-label="Rechercher">
                            &#128269;
                        </button>
                    </div>
                </form>

                {{-- Marque au centre --}}
                <div class="flex-1 md:flex-initial flex justify-start md:justify-center">
                    <a href="{{ route('home') }}" class="font-serif text-xl sm:text-2xl tracking-[0.18em] uppercase text-stone-950 whitespace-nowrap">
                        {{ $siteName }}
                    </a>
                </div>

                {{-- Actions à droite : Compte + Panier + WhatsApp --}}
                <div class="flex items-center justify-end gap-3 sm:gap-4 w-auto md:min-w-[16rem] text-[11px] sm:text-xs">
                    @guest
                        <a href="{{ route('login') }}"
                           class="uppercase tracking-[0.08em] text-stone-700 hover:text-primary-brand transition whitespace-nowrap">
                            Connexion
                        </a>
                        <a href="{{ route('register') }}"
                           class="hidden sm:inline-block bg-stone-900 hover:bg-[#C5A059] text-white px-3 py-1.5 uppercase tracking-[0.08em] font-medium transition whitespace-nowrap">
                            Inscription
                        </a>
                    @else
                        @if(auth()->user()->is_admin)
                            <a href="{{ route('admin.dashboard') }}"
                               class="uppercase tracking-[0.08em] font-semibold text-primary-brand hover:underline whitespace-nowrap">
                                Back-office
                            </a>
                            <form method="POST" action="{{ route('admin.logout') }}" class="inline">
                                @csrf
                                <button type="submit"
                                        class="uppercase tracking-[0.08em] text-stone-500 hover:text-red-600 transition whitespace-nowrap">
                                    Déconnexion
                                </button>
                            </form>
                        @else
                            <span class="hidden lg:inline text-stone-700 font-medium truncate max-w-[120px]">
                                {{ auth()->user()->name }}
                            </span>
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit"
                                        class="uppercase tracking-[0.08em] text-stone-500 hover:text-red-600 transition whitespace-nowrap">
                                    Déconnexion
                                </button>
                            </form>
                        @endif
                    @endguest

                    <a href="{{ route('cart.index') }}"
                       class="uppercase tracking-[0.1em] text-stone-800 hover:text-primary-brand transition flex items-center gap-1.5 whitespace-nowrap">
                        <span>Panier</span>
                        <span class="inline-flex items-center justify-center min-w-4 h-4 px-1 rounded-full text-[10px] font-semibold bg-stone-900 text-white">
                            {{ $cartCount }}
                        </span>
                    </a>

                    @if($whatsappRaw !== '')
                        <a href="https://wa.me/{{ $whatsappRaw }}" target="_blank"
                           class="hidden sm:inline uppercase tracking-[0.1em] font-medium text-primary-brand hover:underline whitespace-nowrap">
                            WhatsApp
                        </a>
                    @endif
                </div>
            </div>

            {{-- Barre de navigation en haut : NOUVEAUTÉS + catégories centrées --}}
            <div x-data="{
                    scrollNav(dir) {
                        const el = this.$refs.navTrack;
                        if (el) el.scrollBy({ left: dir * 240, behavior: 'smooth' });
                    }
                 }"
                 class="h-10 flex items-center justify-between gap-2 border-t border-stone-100">

                <div class="hidden sm:block w-10 shrink-0"></div>

                <div x-ref="navTrack"
                     class="flex-1 flex items-center justify-start sm:justify-center gap-6 lg:gap-8 overflow-x-auto text-[11px] sm:text-xs uppercase tracking-[0.08em] font-medium py-1">

                    <a href="{{ route('home') }}"
                       class="whitespace-nowrap shrink-0 transition {{ is_null($currentCategory) ? 'text-primary-brand font-semibold' : 'text-primary-brand/80 hover:text-primary-brand' }}">
                        Nouveautés
                    </a>

                    @foreach($headerCategories as $cat)
                        <a href="{{ route('category.show', $cat->slug) }}"
                           class="whitespace-nowrap shrink-0 transition {{ $currentCategory === $cat->slug ? 'text-stone-950 font-semibold underline underline-offset-4' : 'text-stone-900 hover:text-primary-brand' }}">
                            {{ $cat->name }}
                        </a>
                    @endforeach
                </div>

                <div class="hidden sm:flex items-center justify-end gap-2 w-10 shrink-0 text-stone-500 select-none">
                    <button type="button" @click="scrollNav(-1)" class="hover:text-stone-950 px-1 text-sm" aria-label="Défiler à gauche">&lsaquo;</button>
                    <button type="button" @click="scrollNav(1)" class="hover:text-stone-950 px-1 text-sm" aria-label="Défiler à droite">&rsaquo;</button>
                </div>
            </div>

        </div>
    </header>

    {{-- Contenu principal --}}
    <main class="flex-1">
        {{ $slot }}
    </main>

    {{-- Pied de page --}}
    <footer class="bg-stone-50 border-t border-stone-200 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 text-sm">
            <div class="space-y-2">
                <div class="font-serif text-lg tracking-[0.14em] uppercase text-stone-950">{{ $siteName }}</div>
                <p class="text-xs text-stone-500 leading-relaxed">
                    {{ $siteTagline }}. Créations soignées pour mariages, cérémonies et soirées.
                </p>
            </div>

            <div class="space-y-2">
                <div class="text-xs uppercase tracking-[0.14em] font-semibold text-stone-900">Catégories</div>
                <ul class="space-y-1.5 text-xs text-stone-500">
                    @foreach($headerCategories->take(6) as $cat)
                        <li>
                            <a href="{{ route('category.show', $cat->slug) }}" class="hover:text-stone-950">
                                {{ $cat->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="space-y-2">
                <div class="text-xs uppercase tracking-[0.14em] font-semibold text-stone-900">Boutique</div>
                <ul class="space-y-1.5 text-xs text-stone-500">
                    <li>Essayage sur rendez-vous</li>
                    <li>Confection sur-mesure</li>
                    <li>Commande &amp; panier</li>
                </ul>
            </div>

            <div class="space-y-2">
                <div class="text-xs uppercase tracking-[0.14em] font-semibold text-stone-900">Contact</div>
                <p class="text-xs text-stone-500">
                    {{ \App\Models\Setting::get('showroom_address', 'Ouagadougou, Burkina Faso') }}
                </p>
                @if($whatsappRaw !== '')
                    <a href="https://wa.me/{{ $whatsappRaw }}" target="_blank"
                       class="inline-block text-xs font-medium text-primary-brand hover:underline">
                        Contacter sur WhatsApp &rarr;
                    </a>
                @endif
            </div>
        </div>

        <div class="border-t border-stone-200/70 py-5 text-center text-[11px] text-stone-400">
            &copy; {{ date('Y') }} {{ $siteName }} — Tous droits réservés.
        </div>
    </footer>

</body>
</html>
