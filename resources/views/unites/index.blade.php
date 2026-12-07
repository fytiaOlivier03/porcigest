@extends('layouts.app')
@section('titre', 'Unités de production')
@section('contenu')
<div class="page-header">
    <div>
        <p class="page-eyebrow">Infrastructure</p>
        <h1 class="mb-2">Unités de production</h1>
        <p class="page-description">Consultez les capacités et l’occupation de vos bâtiments d’élevage.</p>
    </div>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>Code</th><th>Nom</th><th>Type</th><th>Capacité</th><th>État</th><th>Campagnes</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse ($unites as $u)
            <tr>
                <td class="font-semibold text-slate-900">{{ $u->code }}</td><td>{{ $u->nom }}</td><td>{{ $u->type }}</td><td>{{ $u->capacite }}</td>
                <td>
                    @if ($u->etat === 'disponible')
                        <span class="status-ok">Disponible</span>
                    @else
                        <span class="status-neutral">{{ str_replace('_', ' ', $u->etat) }}</span>
                    @endif
                </td><td>{{ $u->campagnes_count }}</td>
                <td>@can('delete', $u)
                    <form method="post" action="{{ route('unites.destroy', $u) }}" onsubmit="return confirm('Supprimer cette unité ?')">@csrf @method('DELETE')
                        <button class="button-danger button-compact">Supprimer</button></form>
                @else <span class="text-slate-400">—</span> @endcan</td>
            </tr>
        @empty
            <tr><td colspan="7" class="table-empty">Aucune unité de production enregistrée.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $unites->links() }}

@can('create', App\Models\Unite::class)
<h2 class="mt-10 mb-4 text-xl font-bold">Nouvelle unité</h2>
<form method="post" action="{{ route('unites.store') }}" class="grid-form">
    @csrf
    <label>Code <input name="code" value="{{ old('code') }}" required></label>
    <label>Nom <input name="nom" value="{{ old('nom') }}" required></label>
    <label>Type
        <select name="type">@foreach (App\Models\Unite::TYPES as $t) <option>{{ $t }}</option> @endforeach</select></label>
    <label>Capacité <input type="number" name="capacite" min="1" value="{{ old('capacite') }}" required></label>
    <label>Localisation <input name="localisation" value="{{ old('localisation') }}"></label>
    <button>Créer</button>
</form>
@endcan
@endsection
