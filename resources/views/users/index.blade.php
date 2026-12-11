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
