@extends('Layouts.App')

@section('content')
    <section class="bg-[#FAF8F4] px-4 py-12 sm:py-16">
        <div class="mx-auto max-w-2xl space-y-8 border border-stone-200 bg-white p-6 shadow-sm sm:p-10">
            <header class="border-b border-stone-100 pb-5">
                <p class="text-[10px] font-semibold uppercase tracking-[0.22em] text-[#9A6B18]">Espace client</p>
                <h1 class="mt-1 font-serif text-3xl text-stone-950">Mon compte</h1>
                <p class="mt-2 text-sm text-stone-600">
                    {{ $user->name }} — {{ $user->email }} — {{ $user->phone }}
                </p>
            </header>

            @if (session('status'))
                <div class="border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            <div class="border border-red-200 bg-red-50/50 p-6 space-y-4">
                <h2 class="font-serif text-xl text-red-900">Supprimer mon compte</h2>
                <p class="text-sm text-red-800 leading-6">
                    Cette action est irréversible : votre profil, vos préférences et l’accès à votre espace client seront supprimés.
                </p>

                <form method="POST" action="{{ route('account.destroy') }}" class="space-y-4">
                    @csrf
                    @method('DELETE')

                    @if (filled($user->password))
                        <div class="space-y-1.5">
                            <label for="password" class="block text-xs font-semibold uppercase tracking-[0.12em] text-stone-700">
                                Mot de passe actuel <span class="text-red-600">*</span>
                            </label>
                            <input type="password" id="password" name="password" required
                                   class="w-full border border-stone-300 bg-white px-4 py-2.5 text-sm outline-none focus:border-red-600">
                            @error('password')
                                <p class="text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                    @else
                        <div class="space-y-1.5">
                            <label for="confirmation_text" class="block text-xs font-semibold uppercase tracking-[0.12em] text-stone-700">
                                Tapez <span class="font-mono text-red-700">SUPPRIMER</span> <span class="text-red-600">*</span>
                            </label>
                            <input type="text" id="confirmation_text" name="confirmation_text" required
                                   placeholder="SUPPRIMER"
                                   class="w-full border border-stone-300 bg-white px-4 py-2.5 text-sm outline-none focus:border-red-600">
                            @error('confirmation_text')
                                <p class="text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <label class="flex items-start gap-2.5 text-xs text-stone-700">
                        <input type="checkbox" name="confirm_delete" value="1" required class="mt-0.5 accent-red-700">
                        <span>Je comprends que la suppression de mon compte est définitive.</span>
                    </label>
                    @error('confirm_delete')
                        <p class="text-xs text-red-700">{{ $message }}</p>
                    @enderror

                    <button type="submit"
                            class="bg-red-700 px-5 py-3 text-xs font-semibold uppercase tracking-[0.16em] text-white transition hover:bg-red-800">
                        Supprimer définitivement mon compte
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection
