@extends('layouts.app')
@section('titre', 'Créer un compte')
@section('contenu')
<div class="login-shell">
    <div class="login-theme-toggle">
        @include('components.theme-toggle')
    </div>
    <section class="login-main lg:col-span-2">
        <div class="w-full max-w-md">
            <a class="mb-8 inline-flex items-center gap-3 text-xl font-bold tracking-tight text-brand-900" href="{{ route('login') }}">
                <span class="brand-mark bg-brand-900">
                    <svg class="brand-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5.5 9 4 5l5 2.1A9 9 0 0 1 12 6.5c1.1 0 2.1.2 3 .6L20 5l-1.5 5a7.5 7.5 0 0 1 1 3.8 6 6 0 0 1-6 6H10a6 6 0 0 1-6-6A7.5 7.5 0 0 1 5.5 9Z"/><ellipse cx="12" cy="14" rx="3" ry="2"/><path d="M10.8 14v.1m2.4-.1v.1"/></svg>
                </span>
                PorciGest
            </a>

            <div class="mb-7">
                <p class="page-eyebrow">Demande d’accès</p>
                <h1 class="mb-2">Créer un compte</h1>
                <p class="mb-0">Choisissez votre exploitation. Son administrateur devra approuver votre demande avant que votre compte soit activé.</p>
            </div>

            @if ($errors->any())
                <div class="ko" role="alert">
                    <p class="mb-2 font-semibold text-red-900">Vérifiez les informations saisies.</p>
                    <ul class="m-0 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <div class="login-card">
                <form method="post" action="{{ route('registration.store') }}" class="grid gap-5">
                    @csrf
                    <label>
                        Nom complet
                        <input type="text" name="name" value="{{ old('name') }}" maxlength="100" autocomplete="name" required>
                    </label>
                    <label>
                        Adresse e-mail
                        <input type="email" name="email" value="{{ old('email') }}" maxlength="150" autocomplete="email" required>
                    </label>
                    <label>
                        Exploitation
                        <select name="exploitation_id" required>
                            <option value="">Choisissez votre exploitation</option>
                            @foreach ($exploitations as $exploitation)
                                <option value="{{ $exploitation->id }}" @selected((string) old('exploitation_id') === (string) $exploitation->id)>
                                    {{ $exploitation->nom }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Mot de passe
                        <div class="password-field">
                            <input id="registration-password" type="password" name="password" minlength="8" autocomplete="new-password" required>
                            <x-password-visibility-toggle input-id="registration-password" />
                        </div>
                    </label>
                    <label>
                        Confirmer le mot de passe
                        <div class="password-field">
                            <input id="registration-password-confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required>
                            <x-password-visibility-toggle input-id="registration-password-confirmation" />
                        </div>
                    </label>
                    <button type="submit" class="w-full" @disabled($exploitations->isEmpty())>Envoyer la demande</button>
                </form>
            </div>

            <p class="mb-0 mt-5 text-center text-sm">
                Vous avez déjà un compte ?
                <a class="font-semibold text-brand-700 hover:text-brand-900" href="{{ route('login') }}">Se connecter</a>
            </p>
        </div>
    </section>
</div>
@endsection
