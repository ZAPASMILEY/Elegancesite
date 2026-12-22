<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ \App\Models\Setting::get('site_name', 'Élégance Noce') }} — {{ \App\Models\Setting::get('site_tagline', 'Maison de Couture — Mariage & Cérémonie') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>

    @php
        $primaryColor = \App\Models\Setting::get('primary_color', '#C5A059');
        $secondaryColor = \App\Models\Setting::get('secondary_color', '#1A1A1A');
        $backgroundColor = \App\Models\Setting::get('background_color', '#FFFFFF');
        $siteName = \App\Models\Setting::get('site_name', 'Élégance Noce');
        $siteTagline = \App\Models\Setting::get('site_tagline', 'Robes de Mariée, Cérémonie & Soirée');
        $whatsappRaw = preg_replace('/[^0-9]/', '', (string) \App\Models\Setting::get('whatsapp_number', ''));

        $showroomAddress = trim((string) \App\Models\Setting::get('showroom_address', '8CRG+MVX, rue 17.491, Pissy, Ouagadougou'));
        if ($showroomAddress === '') {
            $showroomAddress = '8CRG+MVX, rue 17.491, Pissy, Ouagadougou';
        }
        $defaultMapsUrl = 'https://maps.app.goo.gl/jPAqzmys5wvpBq7Q9';
        $customMapsUrl = trim((string) \App\Models\Setting::get('showroom_maps_url', $defaultMapsUrl));
        $mapsUrl = preg_match('#^https?://#i', $customMapsUrl) ? $customMapsUrl : $defaultMapsUrl;

        $contactPhone = trim((string) \App\Models\Setting::get('contact_phone', ''));
        $contactPhoneDigits = preg_replace('/[^0-9+]/', '', $contactPhone);
        $contactEmail = trim((string) \App\Models\Setting::get('contact_email', ''));

        $cartCount = collect(session('cart', []))->sum('quantity');
        $headerCategories = \App\Models\Category::query()
            ->where('is_active', true)
            ->with(['products' => fn ($query) => $query
                ->where('is_active', true)
                ->whereHas('media', fn ($mediaQuery) => $mediaQuery
                    ->where('type', 'image')
                    ->whereNotNull('file_path'))
                ->with('media')
                ->limit(1)])
            ->orderBy('sort_order')
            ->get();
        $currentCategory = request()->route('slug') ?? request('category');

        $hasAccountRoute = \Illuminate\Support\Facades\Route::has('account.edit');
        $hasPhoneRoute = \Illuminate\Support\Facades\Route::has('phone.complete');
        $allowAccountDeletion = filter_var(
            \App\Models\Setting::get('allow_account_deletion', true),
            FILTER_VALIDATE_BOOLEAN
        );
        $canAccessClientAccount = $hasAccountRoute && $allowAccountDeletion;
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
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }

        .font-serif {
            font-family: 'Cormorant Garamond', Georgia, serif;
        }

        .text-primary-brand { color: var(--brand-primary); }
        .bg-primary-brand { background-color: var(--brand-primary); }
        .border-primary-brand { border-color: var(--brand-primary); }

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
    <div class="hidden w-full bg-[#FCF2E6] text-stone-800 text-[11px] tracking-[0.08em] py-1.5 px-4 text-center border-b border-amber-200/50 sm:block">
        <span class="font-medium">{{ $siteName }}</span>
        <span class="mx-1.5 text-stone-400">&middot;</span>
        <span>{{ $siteTagline }}</span>
    </div>

    {{-- Header principal --}}
    <header class="bg-white border-b border-stone-200/80 sticky top-0 z-40">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="h-14 sm:h-16 flex items-center justify-between gap-4">

                {{-- Drawer mobile --}}
                <details class="relative shrink-0 sm:hidden">
                    <summary class="flex h-9 w-9 cursor-pointer list-none items-center justify-center text-stone-700">
                        <span class="sr-only">Ouvrir le menu</span>
                        <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </summary>
                    <div class="fixed inset-0 z-50 sm:hidden">
                        <button type="button"
                                aria-label="Fermer le menu"
                                onclick="this.closest('details').open = false"
                                class="absolute inset-0 h-full w-full bg-stone-950/45 backdrop-blur-[2px]"></button>
                        <aside aria-label="Menu des catégories"
                               class="absolute inset-y-0 left-0 flex w-[min(88vw,22rem)] max-w-full flex-col border-r border-stone-200 bg-white shadow-2xl">
                            <div class="flex items-center justify-between gap-4 border-b border-stone-200 bg-[#FCF2E6] px-5 py-4">
                                <div class="min-w-0">
                                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-500">Explorer nos collections</p>
                                    <p class="mt-1 truncate font-serif text-lg uppercase tracking-[0.12em] text-stone-950">{{ $siteName }}</p>
                                </div>
                                <button type="button"
                                        aria-label="Fermer le menu"
                                        onclick="this.closest('details').open = false"
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-stone-600 transition hover:bg-white/70 hover:text-stone-950">
                                    <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/>
                                    </svg>
                                </button>
                            </div>

                            @guest
                                <div class="grid grid-cols-2 gap-2 border-b border-stone-100 px-4 py-4">
                                    <a href="{{ route('login') }}" class="rounded-sm border border-stone-300 px-3 py-2.5 text-center text-xs font-semibold uppercase tracking-[0.08em] text-stone-800">
                                        Connexion
                                    </a>
                                    <a href="{{ route('register') }}" class="rounded-sm bg-stone-900 px-3 py-2.5 text-center text-xs font-semibold uppercase tracking-[0.08em] text-white">
                                        Créer un compte
                                    </a>
                                </div>
                            @else
                                <div class="space-y-2.5 border-b border-stone-100 px-5 py-4">
                                    <div>
                                        <p class="text-xs text-stone-500">Bonjour,</p>
                                        <p class="mt-0.5 truncate text-sm font-semibold text-stone-900">{{ auth()->user()->name }}</p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        @if(auth()->user()->is_admin)
                                            <a href="{{ route('admin.dashboard') }}" class="rounded-sm border border-stone-300 px-3 py-1.5 font-medium text-primary-brand">
                                                Back-office
                                            </a>
                                            <form method="POST" action="{{ route('admin.logout') }}" class="inline">
                                                @csrf
                                                <button type="submit" class="rounded-sm border border-stone-200 px-3 py-1.5 text-stone-700 hover:text-red-600">
                                                    Déconnexion
                                                </button>
                                            </form>
                                        @else
                                            @if($canAccessClientAccount)
                                                <a href="{{ route('account.edit') }}" class="rounded-sm border border-stone-300 px-3 py-1.5 font-medium text-stone-800">
                                                    Mon compte
                                                </a>
                                            @endif
                                            @if($hasPhoneRoute && blank(auth()->user()->phone))
                                                <a href="{{ route('phone.complete') }}" class="rounded-sm border border-amber-300 bg-amber-50 px-3 py-1.5 font-medium text-amber-900">
                                                    Ajouter WhatsApp
                                                </a>
                                            @endif
                                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                                @csrf
                                                <button type="submit" class="rounded-sm border border-stone-200 px-3 py-1.5 text-stone-700 hover:text-red-600">
                                                    Déconnexion
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endguest

                            <form action="{{ route('home') }}" method="GET" class="border-b border-stone-100 px-4 py-4">
                                <label for="mobile-catalog-search" class="sr-only">Rechercher dans le catalogue</label>
                                <div class="flex items-center rounded-sm border border-stone-200 bg-stone-50">
                                    <input id="mobile-catalog-search" type="search" name="q" value="{{ request('q') }}"
                                           placeholder="Rechercher une robe"
                                           class="min-w-0 flex-1 border-0 bg-transparent px-3 py-3 text-sm focus:outline-none">
                                    <button type="submit" aria-label="Rechercher" class="px-3 text-stone-500">
                                        <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                            <circle cx="11" cy="11" r="7"/>
                                            <path stroke-linecap="round" d="m16 16 4 4"/>
                                        </svg>
                                    </button>
                                </div>
                            </form>

                            <nav aria-label="Navigation mobile" class="flex-1 overflow-y-auto px-4 pb-6">
                                <p class="px-1 pb-2 pt-4 text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-500">Catégories</p>
                                <a href="{{ route('home') }}" class="flex min-h-14 items-center justify-between border-b border-stone-100 px-1 text-sm font-semibold text-stone-900 transition hover:text-primary-brand">
                                    <span>Nouveautés</span>
                                    <svg aria-hidden="true" class="h-4 w-4 text-stone-400" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/>
                                    </svg>
                                </a>
                                @foreach($headerCategories as $cat)
                                    @php
                                        $menuProduct = $cat->products->first();
                                        $menuImage = $menuProduct?->media->first(
                                            fn ($media) => $media->type === 'image' && filled($media->file_path)
                                        );
                                    @endphp
                                    <a href="{{ route('category.show', $cat->slug) }}"
                                       class="flex min-h-20 items-center justify-between gap-4 border-b border-stone-100 py-2.5 pl-1 pr-0.5 text-stone-800 transition hover:text-primary-brand">
                                        <span class="min-w-0">
                                            <span class="block text-sm font-medium">{{ $cat->name }}</span>
                                            <span class="mt-1 block text-[11px] text-stone-500">Voir la collection</span>
                                        </span>
                                        @if($menuImage)
                                            <img src="{{ asset('storage/'.ltrim($menuImage->file_path, '/')) }}"
                                                 alt=""
                                                 loading="lazy"
                                                 class="h-16 w-14 shrink-0 rounded-sm object-cover object-center">
                                        @else
                                            <span aria-hidden="true" class="flex h-16 w-14 shrink-0 items-center justify-center rounded-sm bg-stone-100 text-stone-300">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M6 4v16m12-16v16M4 20h16"/>
                                                </svg>
                                            </span>
                                        @endif
                                    </a>
                                @endforeach
                            </nav>
                        </aside>
                    </div>
                </details>

                {{-- Recherche à gauche (desktop) --}}
                <form action="{{ route('home') }}" method="GET" class="hidden md:flex items-center w-56 lg:w-64">
                    <div class="relative w-full">
                        <input type="text"
                               name="q"
                               value="{{ request('q') }}"
                               placeholder="Rechercher par couleur ou nom..."
                               class="w-full bg-stone-100/90 border border-stone-200/80 rounded-full pl-3.5 pr-8 py-1.5 text-xs text-stone-800 placeholder:text-stone-400 focus:outline-none focus:border-stone-500">
                        <button type="submit"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-stone-500 hover:text-stone-900"
                                aria-label="Rechercher">
                            <svg aria-hidden="true" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <circle cx="11" cy="11" r="7"/>
                                <path stroke-linecap="round" d="m16 16 4 4"/>
                            </svg>
                        </button>
                    </div>
                </form>

                {{-- Marque au centre --}}
                <div class="flex-1 md:flex-initial flex justify-center">
                    <a href="{{ route('home') }}" class="font-serif text-xl sm:text-[26px] font-medium tracking-[0.14em] sm:tracking-[0.26em] uppercase text-stone-950 whitespace-nowrap">
                        {{ $siteName }}
                    </a>
                </div>

                {{-- Actions à droite --}}
                <div class="flex items-center justify-end gap-2 sm:gap-4 w-auto md:min-w-[16rem] text-[11px] sm:text-xs">
                    @guest
                        <a href="{{ route('login') }}"
                           class="hidden sm:inline-block uppercase tracking-[0.1em] text-stone-700 hover:text-stone-950 transition whitespace-nowrap">
                            Connexion
                        </a>
                        <a href="{{ route('login') }}" aria-label="Connexion"
                           class="inline-flex h-9 w-9 items-center justify-center text-stone-700 hover:text-primary-brand sm:hidden">
                            <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <circle cx="12" cy="8" r="3.5"/>
                                <path stroke-linecap="round" d="M5 21a7 7 0 0 1 14 0"/>
                            </svg>
                        </a>
                    @else
                        @if(auth()->user()->is_admin)
                            <a href="{{ route('admin.dashboard') }}"
                               class="hidden sm:inline-block uppercase tracking-[0.1em] font-semibold text-primary-brand hover:underline whitespace-nowrap">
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
                            @if($hasPhoneRoute && blank(auth()->user()->phone))
                                <a href="{{ route('phone.complete') }}"
                                   class="hidden sm:inline-block rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-[10px] font-medium text-amber-900 whitespace-nowrap">
                                    WhatsApp requis
                                </a>
                            @endif

                            @if($canAccessClientAccount)
                                <a href="{{ route('account.edit') }}"
                                   class="hidden lg:inline text-stone-700 hover:text-primary-brand font-medium truncate max-w-[130px] transition">
                                    {{ auth()->user()->name }}
                                </a>
                            @else
                                <span class="hidden lg:inline text-stone-700 font-medium truncate max-w-[120px]">
                                    {{ auth()->user()->name }}
                                </span>
                            @endif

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
                        <a href="https://wa.me/{{ $whatsappRaw }}" target="_blank" rel="noopener noreferrer"
                           class="hidden sm:inline uppercase tracking-[0.1em] font-medium text-primary-brand hover:underline whitespace-nowrap">
                            WhatsApp
                        </a>
                    @endif
                </div>
            </div>

            {{-- Barre de navigation catégories (scroll vanilla, sans dépendance Alpine) --}}
            <div class="hidden h-10 items-center justify-between gap-2 border-t border-stone-100 sm:flex">
                <div class="w-10 shrink-0"></div>

                <div id="header-nav-track"
                     class="scrollbar-hidden flex-1 flex items-center justify-start lg:justify-center gap-6 lg:gap-8 overflow-x-auto text-[11px] uppercase tracking-[0.14em] font-medium py-1">
                    <a href="{{ route('home') }}"
                       class="whitespace-nowrap shrink-0 transition {{ is_null($currentCategory) ? 'text-stone-950 font-semibold underline decoration-1 underline-offset-4' : 'text-stone-600 hover:text-stone-950' }}">
                        Nouveautés
                    </a>

                    @foreach($headerCategories as $cat)
                        <a href="{{ route('category.show', $cat->slug) }}"
                           class="whitespace-nowrap shrink-0 transition {{ $currentCategory === $cat->slug ? 'text-stone-950 font-semibold underline decoration-1 underline-offset-4' : 'text-stone-600 hover:text-stone-950' }}">
                            {{ $cat->name }}
                        </a>
                    @endforeach
                </div>

                <div class="flex items-center justify-end gap-1.5 w-10 shrink-0 text-stone-400 select-none">
                    <button type="button" data-nav-scroll="-1" class="hover:text-stone-950 px-1 text-base" aria-label="Défiler à gauche">&lsaquo;</button>
                    <button type="button" data-nav-scroll="1" class="hover:text-stone-950 px-1 text-base" aria-label="Défiler à droite">&rsaquo;</button>
                </div>
            </div>
        </div>
    </header>

    {{-- Messages flash globaux --}}
    @if (session('status'))
        <div class="mx-auto mt-4 w-full max-w-[1440px] px-4 sm:px-6 lg:px-8">
            <div role="status" class="border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="mx-auto mt-4 w-full max-w-[1440px] px-4 sm:px-6 lg:px-8">
            <div role="alert" class="border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ session('error') }}
            </div>
        </div>
    @endif

    {{-- Contenu principal --}}
    <main class="flex-1">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    {{-- Pied de page --}}
    <footer class="bg-stone-50 border-t border-stone-200 mt-16">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-2 gap-x-4 gap-y-5 py-6 text-sm sm:gap-6 sm:py-8 lg:grid-cols-4 lg:gap-8 lg:py-12">
            <div class="col-span-2 min-w-0 space-y-2 lg:col-span-1">
                <div class="font-serif text-lg tracking-[0.18em] uppercase text-stone-950">{{ $siteName }}</div>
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
                    <li><a href="{{ route('cart.index') }}" class="hover:text-stone-950">Commande &amp; panier</a></li>
                    @auth
                        @if(! auth()->user()->is_admin && $canAccessClientAccount)
                            <li><a href="{{ route('account.edit') }}" class="hover:text-stone-950">Mon compte</a></li>
                        @endif
                    @endauth
                </ul>
            </div>

            <div class="col-span-2 min-w-0 space-y-2 lg:col-span-1">
                <div class="text-xs uppercase tracking-[0.14em] font-semibold text-stone-900">Contact</div>
                <p class="text-xs text-stone-500 leading-relaxed">
                    <a href="{{ $mapsUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-start gap-1.5 hover:text-stone-950 underline decoration-stone-300 underline-offset-4 transition">
                        <svg aria-hidden="true" class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none">
                            <path d="M12 2.25a6.75 6.75 0 0 0-6.75 6.75c0 4.86 5.45 10.67 6.18 11.41a.8.8 0 0 0 1.14 0c.73-.74 6.18-6.55 6.18-11.41A6.75 6.75 0 0 0 12 2.25Z" fill="#EA4335"/>
                            <path d="M12 2.25v19.41a.8.8 0 0 0 .57-.25c.73-.74 6.18-6.55 6.18-11.41A6.75 6.75 0 0 0 12 2.25Z" fill="#FBBC05" opacity=".35"/>
                            <circle cx="12" cy="9" r="2.55" fill="#FFFFFF"/>
                            <circle cx="12" cy="9" r="1.45" fill="#4285F4"/>
                        </svg>
                        <span>{{ $showroomAddress }}</span>
                    </a>
                </p>
                <div class="flex flex-col gap-1.5 pt-0.5 text-xs">
                    @if($contactPhone !== '')
                        <a href="tel:{{ $contactPhoneDigits }}"
                           class="text-stone-600 hover:text-stone-950 transition">
                            Tél. : {{ $contactPhone }}
                        </a>
                    @endif

                    @if($contactEmail !== '')
                        <a href="mailto:{{ $contactEmail }}"
                           class="text-stone-600 hover:text-stone-950 transition break-all">
                            {{ $contactEmail }}
                        </a>
                    @endif

                    @if($whatsappRaw !== '')
                        <a href="https://wa.me/{{ $whatsappRaw }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 font-medium text-[#25D366] hover:underline">
                            <svg aria-hidden="true" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24">
                                <path d="M20.2 11.6a8.2 8.2 0 0 1-12.1 7.2L4 20l1.2-4A8.2 8.2 0 1 1 20.2 11.6Z"/>
                                <path d="M8.7 7.8c.3-.6.9-.6 1.2-.1l.8 1.3c.2.3.1.7-.2.9l-.5.4c.7 1.2 1.4 1.9 2.6 2.6l.4-.5c.3-.3.6-.4.9-.2l1.3.8c.5.3.5.9-.1 1.2-.8.4-1.7.4-2.6 0-2.4-1.1-4.3-3-5.4-5.4-.4-.9-.4-1.8 0-2.6Z"/>
                            </svg>
                            WhatsApp
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="border-t border-stone-200/70 py-4 text-center text-[11px] text-stone-400 sm:py-5">
            &copy; {{ date('Y') }} {{ $siteName }} — Tous droits réservés.
        </div>
    </footer>

    <script>
        document.querySelectorAll('[data-nav-scroll]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const track = document.getElementById('header-nav-track');
                const dir = Number(btn.getAttribute('data-nav-scroll') || 1);
                track?.scrollBy({ left: dir * 240, behavior: 'smooth' });
            });
        });
    </script>
</body>
</html>
