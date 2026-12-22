<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — {{ \App\Models\Setting::get('site_name', 'Élégance Noce') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @livewireStyles
</head>
<body class="bg-[#FAF8F5] text-[#1A1A1A] antialiased min-h-screen flex items-start overflow-x-clip">

    {{-- Overlay mobile quand la sidebar est ouverte --}}
    <div id="admin-sidebar-backdrop"
         onclick="toggleAdminSidebar(false)"
         class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div>

    {{-- Sidebar gauche statique (repliable / ouvrable) --}}
    <aside id="admin-sidebar"
           class="fixed lg:static inset-y-0 left-0 z-40 w-60 bg-[#1A1A1A] text-stone-200 flex flex-col shrink-0 transition-all duration-200 -translate-x-full lg:translate-x-0">
        <div class="px-4 py-5 border-b border-white/10 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] uppercase tracking-[0.22em] text-[#C5A059] font-semibold">Back-office</p>
                <p class="font-serif text-lg tracking-[0.08em] text-white mt-0.5 truncate">
                    {{ \App\Models\Setting::get('site_name', 'Élégance Noce') }}
                </p>
            </div>

            <button type="button"
                    onclick="toggleAdminSidebar()"
                    title="Fermer le menu"
                    aria-label="Fermer le menu"
                    class="w-8 h-8 rounded flex items-center justify-center text-stone-300 hover:text-white hover:bg-white/10 transition shrink-0">
                &times;
            </button>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 text-xs">
            <a href="{{ route('admin.dashboard') }}"
               class="block px-3.5 py-2.5 rounded transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#C5A059] text-[#1A1A1A] font-semibold' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                Tableau de bord
            </a>
            <a href="{{ route('admin.categories') }}"
               class="block px-3.5 py-2.5 rounded transition {{ request()->routeIs('admin.categories') ? 'bg-[#C5A059] text-[#1A1A1A] font-semibold' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                Catégories
            </a>
            <a href="{{ route('admin.products') }}"
               class="block px-3.5 py-2.5 rounded transition {{ request()->routeIs('admin.products') ? 'bg-[#C5A059] text-[#1A1A1A] font-semibold' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                Produits &amp; Médias
            </a>
            <a href="{{ route('admin.promotions') }}"
               class="block px-3.5 py-2.5 rounded transition {{ request()->routeIs('admin.promotions') ? 'bg-[#C5A059] text-[#1A1A1A] font-semibold' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                Promotions
            </a>
            <a href="{{ route('admin.hero-slides') }}"
   class="... {{ request()->routeIs('admin.hero-slides') ? 'bg-[#C5A059] text-stone-950' : 'text-stone-200 hover:bg-white/10' }}">
    Diaporama Hero
</a>

            <a href="{{ route('admin.orders') }}"
               class="block px-3.5 py-2.5 rounded transition {{ request()->routeIs('admin.orders') ? 'bg-[#C5A059] text-[#1A1A1A] font-semibold' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                Commandes &amp; RDV
            </a>
            <a href="{{ route('admin.settings') }}"
               class="block px-3.5 py-2.5 rounded transition {{ request()->routeIs('admin.settings') ? 'bg-[#C5A059] text-[#1A1A1A] font-semibold' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                Paramètres &amp; Profil
            </a>
        </nav>

        <div class="p-4 border-t border-white/10 space-y-2">
            <a href="{{ route('home') }}" target="_blank" rel="noopener"
               class="block text-center text-xs uppercase tracking-wider text-stone-300 hover:text-white border border-white/20 py-2 rounded transition">
                Voir le site &nearr;
            </a>

            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit"
                        class="w-full text-center text-xs uppercase tracking-wider text-amber-300 hover:text-white hover:bg-white/10 py-2 rounded transition">
                    Déconnexion
                </button>
            </form>
        </div>
    </aside>

    {{-- Contenu principal pleine largeur --}}
    <div class="w-full flex-1 flex flex-col min-w-0 min-h-screen">
        <header class="h-16 bg-white border-b border-stone-200 flex items-center justify-between px-4 sm:px-6">
            <div class="flex items-center gap-3">
                <button id="admin-toggle-btn"
                        type="button"
                        onclick="toggleAdminSidebar()"
                        class="px-3 py-1.5 rounded border border-stone-300 text-xs font-medium text-stone-700 hover:bg-stone-100 transition flex items-center gap-1.5">
                    <span id="admin-toggle-icon">&#9776;</span>
                    <span id="admin-toggle-label">Menu</span>
                </button>

                <h1 class="text-sm font-semibold uppercase tracking-[0.12em] text-stone-800">
                    Administration
                </h1>
            </div>

            <div class="flex items-center gap-4">
                @auth
                    <div class="flex items-center gap-2.5">
                        @if(filled(auth()->user()->avatar))
                            <img src="{{ asset('storage/' . ltrim(auth()->user()->avatar, '/')) }}"
                                 alt="{{ auth()->user()->name }}"
                                 class="w-8 h-8 rounded-full object-cover border border-[#C5A059]">
                        @else
                            <div class="w-8 h-8 rounded-full bg-[#1A1A1A] text-[#C5A059] text-xs font-serif flex items-center justify-center">
                                {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                            </div>
                        @endif
                        <span class="hidden sm:inline text-xs text-stone-700 font-medium">
                            {{ auth()->user()->name }}
                        </span>
                    </div>
                @endauth

                <span class="text-xs text-stone-400">
                    {{ now()->format('d/m/Y') }}
                </span>
            </div>
        </header>

        <main class="flex-1 w-full p-4 sm:p-6">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts

    <script>
        (function () {
            const STORAGE_KEY = 'elegance_admin_sidebar_closed';
            const sidebar = document.getElementById('admin-sidebar');
            const backdrop = document.getElementById('admin-sidebar-backdrop');
            const label = document.getElementById('admin-toggle-label');
            const icon = document.getElementById('admin-toggle-icon');

            function isDesktop() {
                return window.innerWidth >= 1024;
            }

            function applyState(closed) {
                if (!sidebar) return;

                if (isDesktop()) {
                    sidebar.classList.remove('-translate-x-full', 'translate-x-0');
                    backdrop?.classList.add('hidden');
                    sidebar.classList.toggle('hidden', closed);
                    if (label) label.textContent = closed ? 'Ouvrir' : 'Fermer';
                    if (icon) icon.innerHTML = closed ? '&#9776;' : '&lsaquo;';
                } else {
                    sidebar.classList.remove('hidden');
                    sidebar.classList.toggle('-translate-x-full', closed);
                    sidebar.classList.toggle('translate-x-0', !closed);
                    backdrop?.classList.toggle('hidden', closed);
                    if (label) label.textContent = closed ? 'Menu' : 'Fermer';
                    if (icon) icon.innerHTML = closed ? '&#9776;' : '&times;';
                }
            }

            window.toggleAdminSidebar = function (forceClosed = null) {
                const currentClosed = localStorage.getItem(STORAGE_KEY) === '1';
                const nextClosed = typeof forceClosed === 'boolean' ? forceClosed : !currentClosed;
                localStorage.setItem(STORAGE_KEY, nextClosed ? '1' : '0');
                applyState(nextClosed);
            };

            if (localStorage.getItem(STORAGE_KEY) === null && !isDesktop()) {
                localStorage.setItem(STORAGE_KEY, '1');
            }

            applyState(localStorage.getItem(STORAGE_KEY) === '1');
            window.addEventListener('resize', () => applyState(localStorage.getItem(STORAGE_KEY) === '1'));
        })();
    </script>
</body>
</html>
