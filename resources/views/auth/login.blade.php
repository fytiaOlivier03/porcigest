@extends('layouts.app')
@section('titre', 'Connexion')
@section('contenu')
<div class="login-shell">
    <div class="login-theme-toggle">
        @include('components.theme-toggle')
    </div>
    <section class="login-hero">
        <div class="flex items-center gap-3 text-2xl font-bold">
            <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-white/10">P</span>
            PorciGest
        </div>
        <div class="relative z-10 max-w-xl">
            <p class="text-sm font-semibold uppercase tracking-[.2em] text-brand-100">Gestion porcine</p>
            <h1 class="mt-4 mb-4 text-5xl leading-tight text-white">Pilotez vos lots avec clarté.</h1>
            <p class="text-lg leading-8 text-white/70">Suivez les stocks d’aliment, les campagnes, les performances zootechniques et les finances de votre exploitation.</p>
        </div>
        <p class="relative z-10 text-sm text-white/55">Plateforme de gestion d’élevage · PorciGest</p>
    </section>

    <section class="login-main">
        <div class="w-full max-w-md">
            <div class="mb-8 lg:hidden">
                <a class="flex items-center gap-3 text-xl font-bold tracking-tight text-brand-900" href="{{ url('/') }}">
                    <span class="brand-mark bg-brand-900">
                        <svg class="brand-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5.5 9 4 5l5 2.1A9 9 0 0 1 12 6.5c1.1 0 2.1.2 3 .6L20 5l-1.5 5a7.5 7.5 0 0 1 1 3.8 6 6 0 0 1-6 6H10a6 6 0 0 1-6-6A7.5 7.5 0 0 1 5.5 9Z"/><ellipse cx="12" cy="14" rx="3" ry="2"/><path d="M10.8 14v.1m2.4-.1v.1"/></svg>
                    </span>
                    PorciGest
                </a>
            </div>
            <div class="mb-7">
                <p class="page-eyebrow">Espace sécurisé</p>
                <h1 class="mb-2">Bienvenue</h1>
                <p class="mb-0">Connectez-vous pour accéder à votre exploitation.</p>
            </div>

            @if ($errors->any())
                <div class="ko" role="alert">
                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            @if (session('status'))
                <p class="ok" role="status">{{ session('status') }}</p>
            @endif

            <div class="login-card">
                <form method="post" action="{{ route('login.attempt') }}" class="space-y-5">
                    @csrf
                    <label class="block">
                        E-mail
                        <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
                    </label>
                    <label class="block">
                        Mot de passe
                        <div class="password-field">
                            <input id="login-password" type="password" name="password" required autocomplete="current-password">
                            <x-password-visibility-toggle input-id="login-password" />
                        </div>
                    </label>
                    <label class="!flex items-center gap-2 font-normal">
                        <input class="mt-0 h-4 w-4" type="checkbox" name="remember" value="1">
                        Se souvenir de moi
                    </label>
                    <button type="submit" class="w-full">Se connecter</button>
                </form>
                <p class="mb-0 mt-5 border-t border-slate-100 pt-4 text-center text-sm">
                    Pas encore de compte ?
                    <a class="font-semibold text-brand-700 hover:text-brand-900" href="{{ route('register') }}">Créer un compte</a>
                </p>
            </div>
            <p class="mt-6 text-center text-xs text-slate-500">PorciGest · Gestion claire, élevage maîtrisé.</p>
        </div>
    </section>
</div>
@endsection
