<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Admin — {{ \App\Models\Setting::get('site_name', 'Élégance Noce') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#FAF8F5] text-[#1A1A1A] min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-white border border-stone-200 p-8 space-y-6">
        <div class="text-center space-y-1 border-b border-stone-100 pb-5">
            <p class="text-[10px] uppercase tracking-[0.22em] text-[#C5A059] font-semibold">Espace privé</p>
            <h1 class="font-serif text-2xl tracking-[0.12em] uppercase text-stone-950">
                {{ \App\Models\Setting::get('site_name', 'Élégance Noce') }}
            </h1>
            <p class="text-xs text-stone-500">Connexion à l’administration</p>
        </div>

        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-3">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('admin.login.submit') }}" method="POST" class="space-y-4">
            @csrf

            <div class="space-y-1">
                <label class="block text-[11px] uppercase tracking-wider text-stone-600">Adresse e-mail</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="w-full border border-stone-300 px-3 py-2.5 text-xs focus:outline-none focus:border-[#C5A059]">
            </div>

            <div class="space-y-1">
                <label class="block text-[11px] uppercase tracking-wider text-stone-600">Mot de passe</label>
                <input type="password" name="password" required
                       class="w-full border border-stone-300 px-3 py-2.5 text-xs focus:outline-none focus:border-[#C5A059]">
            </div>

            <label class="inline-flex items-center gap-2 text-xs text-stone-600 cursor-pointer">
                <input type="checkbox" name="remember" class="rounded border-stone-300">
                <span>Se souvenir de moi</span>
            </label>

            <button type="submit"
                    class="w-full bg-[#1A1A1A] hover:bg-[#C5A059] text-white text-xs uppercase tracking-[0.16em] font-semibold py-3 transition">
                Se connecter
            </button>
        </form>

        <div class="text-center pt-2">
            <a href="{{ route('home') }}" class="text-xs text-stone-500 hover:text-stone-900 underline">
                &larr; Retour à la boutique
            </a>
        </div>
    </div>

</body>
</html>
