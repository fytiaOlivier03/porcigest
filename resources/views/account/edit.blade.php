@extends('layouts.app')
@section('titre', 'Mon compte')
@section('contenu')
<div class="page-header">
    <div>
        <p class="page-eyebrow">Compte personnel</p>
        <h1 class="mb-2">Mon compte</h1>
        <p class="page-description">Consultez et mettez à jour vos informations personnelles et votre mot de passe.</p>
    </div>
</div>

@if (! $profileAvailable)
    <div class="ko" role="alert">
        Le service d’identité est temporairement indisponible. Vous pouvez modifier vos informations, mais elles ne seront enregistrées qu’après le rétablissement du service. Votre téléphone n’a pas pu être chargé.
    </div>
@endif

<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
    <section class="panel">
        <div class="panel-header">
            <h2>Informations personnelles</h2>
        </div>
        <form method="post" action="{{ route('account.update') }}" class="grid gap-5 p-5 sm:p-6">
            @csrf
            @method('PUT')

            <label>
                Nom complet
                <input type="text" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" maxlength="100" required>
            </label>
            <label>
                Adresse e-mail
                <input type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" maxlength="150" required>
            </label>
            <label>
                Téléphone
                <input type="tel" name="phone" value="{{ old('phone', $phone) }}" autocomplete="tel" maxlength="32" @if (! $profileAvailable) placeholder="Indisponible" @endif>
            </label>

            <div class="border-t border-slate-100 pt-5">
                <h3 class="mb-1 mt-0 text-base font-semibold">Sécurité du compte</h3>
                <p class="mb-4 text-sm text-slate-500">Confirmez votre mot de passe actuel pour enregistrer ces changements. Laissez le nouveau mot de passe vide si vous ne souhaitez pas le modifier.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="sm:col-span-2">
                        Mot de passe actuel
                        <div class="password-field">
                            <input id="account-current-password" type="password" name="current_password" autocomplete="current-password" required>
                            <x-password-visibility-toggle input-id="account-current-password" />
                        </div>
                    </label>
                    <label>
                        Nouveau mot de passe
                        <div class="password-field">
                            <input id="account-new-password" type="password" name="password" autocomplete="new-password" minlength="8">
                            <x-password-visibility-toggle input-id="account-new-password" />
                        </div>
                    </label>
                    <label>
                        Confirmer le nouveau mot de passe
                        <div class="password-field">
                            <input id="account-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8">
                            <x-password-visibility-toggle input-id="account-password-confirmation" />
                        </div>
                    </label>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <button type="submit">Enregistrer les modifications</button>
            </div>
        </form>
    </section>

    <aside class="space-y-4">
        <section class="panel p-5">
            <p class="page-eyebrow">Accès</p>
            <h2 class="mb-4 text-lg">Informations non modifiables</h2>
            <dl class="grid gap-4 text-sm">
                <div>
                    <dt class="font-medium text-slate-500">Rôle</dt>
                    <dd class="mt-1 font-semibold capitalize text-slate-900">{{ $user->role }}</dd>
                </div>
                <div>
                    <dt class="font-medium text-slate-500">Exploitation</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ $user->exploitation->nom }}</dd>
                </div>
                <div>
                    <dt class="font-medium text-slate-500">Statut</dt>
                    <dd class="mt-1">
                        @if ($user->actif)
                            <span class="status-ok">Actif</span>
                        @else
                            <span class="status-critical">Inactif</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </section>
        <p class="px-1 text-xs leading-5 text-slate-500">Les changements de nom, d’e-mail et de téléphone sont synchronisés avec le service d’identité Django.</p>
    </aside>
</div>
@endsection
