@extends('layouts.app')
@section('titre', 'Utilisateurs')
@section('contenu')
<div class="page-header">
    <div>
        <p class="page-eyebrow">Équipe</p>
        <h1 class="mb-2">Comptes de l’exploitation</h1>
        <p class="page-description">Gérez les accès et les rôles des personnes de votre exploitation.</p>
    </div>
</div>
<section class="panel mb-8 p-5 sm:p-6" aria-labelledby="registration-requests-title">
    <div class="panel-header">
        <div>
            <h2 id="registration-requests-title">Demandes de création de compte</h2>
            <p class="mb-0 mt-1 text-sm text-slate-500">Les demandes ci-dessous concernent votre exploitation. Les comptes approuvés reçoivent le rôle agent.</p>
        </div>
    </div>
    @forelse ($registrationRequests as $registrationRequest)
        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 py-4">
            <div class="min-w-0">
                <p class="mb-0 truncate font-semibold text-slate-900">{{ $registrationRequest->name }}</p>
                <p class="mb-0 mt-1 truncate text-sm text-slate-500">{{ $registrationRequest->email }}</p>
                <p class="mb-0 mt-1 text-xs text-slate-400">Reçue le {{ $registrationRequest->created_at->format('d/m/Y à H:i') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <form method="post" action="{{ route('users.registration-requests.approve', $registrationRequest) }}">
                    @csrf
                    <button type="submit" class="button-secondary button-compact">Approuver</button>
                </form>
                <form method="post" action="{{ route('users.registration-requests.reject', $registrationRequest) }}">
                    @csrf
                    <button type="submit" class="button-danger button-compact">Refuser</button>
                </form>
            </div>
        </div>
    @empty
        <p class="mb-0 border-t border-slate-100 pt-4 text-sm text-slate-500">Aucune demande en attente.</p>
    @endforelse
</section>
<div class="table-wrap">
    <table>
        <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th>Action</th></tr></thead>
        <tbody>
        @forelse ($users as $u)
            <tr><td class="font-semibold text-slate-900">{{ $u->name }}</td><td>{{ $u->email }}</td><td class="capitalize">{{ $u->role }}</td>
                <td>@if ($u->actif) <span class="status-ok">Actif</span> @else <span class="status-critical">Inactif</span> @endif</td>
                <td><form method="post" action="{{ route('users.toggle', $u) }}">@csrf
                    <button class="button-secondary button-compact">{{ $u->actif ? 'Désactiver' : 'Réactiver' }}</button></form></td></tr>
        @empty
            <tr><td colspan="5" class="table-empty">Aucun utilisateur enregistré.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<h2 class="mt-10 mb-4 text-xl font-bold">Nouveau compte</h2>
<form method="post" action="{{ route('users.store') }}" class="grid-form">@csrf
    <label>Nom <input name="name" value="{{ old('name') }}" required></label>
    <label>E-mail <input type="email" name="email" value="{{ old('email') }}" required></label>
    <label>Rôle <select name="role">@foreach (App\Models\User::ROLES as $r) <option>{{ $r }}</option> @endforeach</select></label>
    <label>Mot de passe
        <div class="password-field">
            <input id="new-user-password" type="password" name="password" required>
            <x-password-visibility-toggle input-id="new-user-password" />
        </div>
    </label>
    <button>Créer</button>
</form>
@endsection
