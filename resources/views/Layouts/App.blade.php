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

        .scrollbar-hidden {
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        .scrollbar-hidden::-webkit-scrollbar {
            display: none;
        }
    </style>
</head>
<body class="antialiased selection:bg-stone-900 selection:text-white flex flex-col min-h-screen overflow-x-clip">

    {{-- Bandeau supérieur crème fin --}}
    <div class="hidden w-full bg-[#FCF2E6] text-stone-800 text-[11px] tracking-[0.06em] py-1.5 px-4 text-center border-b border-amber-200/50 sm:block">
        <span class="font-medium">{{ $siteName }}</span>
        <span class="mx-1.5 text-stone-400">&middot;</span>
        <span>{{ $siteTagline }}</span>
    </div>

    {{-- Barre supérieure : recherche à gauche, marque au centre, auth + panier + whatsapp à droite --}}
    <header class="bg-white border-b border-stone-200/80 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="h-14 sm:h-16 flex items-center justify-between gap-4">

                <details class="relative shrink-0 sm:hidden">
                    <summary class="flex h-9 w-9 cursor-pointer list-none items-center justify-center text-stone-700">
                        <span class="sr-only">Ouvrir le menu</span>
                        <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </summary>
                    <div class="absolute left-0 top-full z-50 mt-2 w-64 border border-stone-200 bg-white py-2 shadow-lg">
                        <form action="{{ route('home') }}" method="GET" class="border-b border-stone-100 px-3 pb-3">
                            <label for="mobile-catalog-search" class="sr-only">Rechercher dans le catalogue</label>
                            <div class="flex items-center border border-stone-200">
                                <input id="mobile-catalog-search" type="search" name="q" value="{{ request('q') }}"
                                       placeholder="Rechercher une robe"
                                       class="min-w-0 flex-1 border-0 px-3 py-2 text-sm focus:outline-none">
                                <button type="submit" aria-label="Rechercher" class="px-3 text-stone-500">
                                    <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                        <circle cx="11" cy="11" r="7"/>
                                        <path stroke-linecap="round" d="m16 16 4 4"/>
                                    </svg>
                                </button>
                            </div>
                        </form>
                        <nav aria-label="Navigation mobile" class="py-1">
                            <a href="{{ route('home') }}" class="block px-4 py-2.5 text-sm font-medium text-stone-900 hover:bg-stone-50">
                                Nouveautés
                            </a>
                            @foreach($headerCategories as $cat)
                                <a href="{{ route('category.show', $cat->slug) }}"
                                   class="block px-4 py-2.5 text-sm text-stone-700 hover:bg-stone-50">
                                    {{ $cat->name }}
                                </a>
                            @endforeach
                        </nav>
                    </div>
                </details>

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
                <div class="flex-1 md:flex-initial flex justify-center">
                    <a href="{{ route('home') }}" class="font-serif text-lg sm:text-2xl tracking-[0.1em] sm:tracking-[0.18em] uppercase text-stone-950 whitespace-nowrap">
                        {{ $siteName }}
                    </a>
                </div>

                {{-- Actions à droite : Compte + Panier + WhatsApp --}}
                <div class="flex items-center justify-end gap-2 sm:gap-4 w-auto md:min-w-[16rem] text-[11px] sm:text-xs">
                    @guest
                        <a href="{{ route('login') }}"
                           class="hidden sm:inline-block uppercase tracking-[0.08em] text-stone-700 hover:text-primary-brand transition whitespace-nowrap">
                            Connexion
                        </a>
                        <a href="{{ route('login') }}" aria-label="Connexion"
                           class="inline-flex h-9 w-9 items-center justify-center text-stone-700 hover:text-primary-brand sm:hidden">
                            <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <circle cx="12" cy="8" r="3.5"/>
                                <path stroke-linecap="round" d="M5 21a7 7 0 0 1 14 0"/>
                            </svg>
                        </a>
                        <a href="{{ route('register') }}"
                           class="hidden sm:inline-block bg-stone-900 hover:bg-[#C5A059] text-white px-3 py-1.5 uppercase tracking-[0.08em] font-medium transition whitespace-nowrap">
                            Inscription
                        </a>
                    @else
                        @if(auth()->user()->is_admin)
                            <a href="{{ route('admin.dashboard') }}"
                               class="hidden sm:inline-block uppercase tracking-[0.08em] font-semibold text-primary-brand hover:underline whitespace-nowrap">
                                Back-office
                            </a>
                            <a href="{{ route('admin.dashboard') }}" aria-label="Back-office"
                               class="inline-flex h-9 w-9 items-center justify-center text-primary-brand sm:hidden">
                                <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                    <circle cx="12" cy="8" r="3.5"/>
                                    <path stroke-linecap="round" d="M5 21a7 7 0 0 1 14 0"/>
                                </svg>
                            </a>
                            <form method="POST" action="{{ route('admin.logout') }}" class="inline">
                                @csrf
                                <button type="submit" aria-label="Déconnexion"
                                        class="inline-flex h-9 w-9 items-center justify-center text-stone-500 hover:text-red-600 transition sm:h-auto sm:w-auto sm:justify-start">
                                    <span class="hidden sm:inline">Déconnexion</span>
                                    <svg aria-hidden="true" class="h-5 w-5 sm:hidden" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5M15 12H3m9-8h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6"/>
                                    </svg>
                                </button>
                            </form>
                        @else
                            <span class="hidden lg:inline text-stone-700 font-medium truncate max-w-[120px]">
                                {{ auth()->user()->name }}
                            </span>
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                            <button type="submit" aria-label="Déconnexion"
                                    class="inline-flex h-9 w-9 items-center justify-center text-stone-500 hover:text-red-600 transition sm:h-auto sm:w-auto sm:justify-start">
                                <span class="hidden sm:inline">Déconnexion</span>
                                <svg aria-hidden="true" class="h-5 w-5 sm:hidden" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5M15 12H3m9-8h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6"/>
                                </svg>
                                </button>
                            </form>
                        @endif
                    @endguest

                    <a href="{{ route('cart.index') }}"
                       aria-label="Panier ({{ $cartCount }})"
                       class="uppercase tracking-[0.1em] text-stone-800 hover:text-primary-brand transition flex items-center gap-1.5 whitespace-nowrap">
                        <svg aria-hidden="true" class="h-5 w-5 sm:hidden" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14l1 13H4L5 8Z"/>
                            <path stroke-linecap="round" d="M9 8a3 3 0 0 1 6 0"/>
                        </svg>
                        <span class="hidden sm:inline">Panier</span>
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
                 class="hidden h-10 items-center justify-between gap-2 border-t border-stone-100 sm:flex">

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
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-2 gap-x-4 gap-y-5 py-6 text-sm sm:gap-6 sm:py-8 lg:grid-cols-4 lg:gap-8 lg:py-12">
            <div class="col-span-2 min-w-0 space-y-2 lg:col-span-1">
                <div class="font-serif text-lg tracking-[0.14em] uppercase text-stone-950">{{ $siteName }}</div>
                <p class="text-xs text-stone-500 leading-relaxed">
                    {{ $siteTagline }}. Créations soignées pour mariages, cérémonies et soirées.
                </p>
            </div>

            <div class="min-w-0 space-y-2">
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

            <div class="min-w-0 space-y-2">
                <div class="text-xs uppercase tracking-[0.14em] font-semibold text-stone-900">Boutique</div>
                <ul class="space-y-1.5 text-xs text-stone-500">
                    <li>Essayage sur rendez-vous</li>
                    <li>Confection sur-mesure</li>
                    <li>Commande &amp; panier</li>
                </ul>
            </div>

            <div class="col-span-2 min-w-0 space-y-2 lg:col-span-1">
                <div class="text-xs uppercase tracking-[0.14em] font-semibold text-stone-900">Contact</div>
                <p class="text-xs text-stone-500">
                    {{ \App\Models\Setting::get('showroom_address', 'Ouagadougou, Burkina Faso') }}
                </p>
                @if($whatsappRaw !== '')
                    <a href="https://wa.me/{{ $whatsappRaw }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 text-xs font-medium text-[#25D366] hover:underline">
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24">
                            <path d="M20.2 11.6a8.2 8.2 0 0 1-12.1 7.2L4 20l1.2-4A8.2 8.2 0 1 1 20.2 11.6Z"/>
                            <path d="M8.7 7.8c.3-.6.9-.6 1.2-.1l.8 1.3c.2.3.1.7-.2.9l-.5.4c.7 1.2 1.4 1.9 2.6 2.6l.4-.5c.3-.3.6-.4.9-.2l1.3.8c.5.3.5.9-.1 1.2-.8.4-1.7.4-2.6 0-2.4-1.1-4.3-3-5.4-5.4-.4-.9-.4-1.8 0-2.6Z"/>
                        </svg>
                        WhatsApp
                    </a>
                @endif
            </div>
        </div>

        <div class="border-t border-stone-200/70 py-4 text-center text-[11px] text-stone-400 sm:py-5">
            &copy; {{ date('Y') }} {{ $siteName }} — Tous droits réservés.
        </div>
    </footer>

</body>
</html>
