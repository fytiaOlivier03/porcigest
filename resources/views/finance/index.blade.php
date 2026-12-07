@extends('layouts.app')
@section('titre', 'Finances')
@section('contenu')
@php $ar = fn ($v) => number_format($v, 0, ',', ' ').' Ar'; @endphp
<div class="page-header">
    <div>
        <p class="page-eyebrow">Pilotage économique</p>
        <h1 class="mb-2">Finances</h1>
        <p class="page-description">Suivez les entrées, les sorties et la marge simplifiée de votre exploitation.</p>
    </div>
</div>
<div class="metrics-grid metrics-grid-finance">
    <article class="metric-card"><div class="metric-label">Dépenses enregistrées</div><div class="metric-value">{{ $ar($totaux['depenses']) }}</div></article>
    <article class="metric-card"><div class="metric-label">Recettes enregistrées</div><div class="metric-value">{{ $ar($totaux['recettes']) }}</div></article>
    <article class="metric-card"><div class="metric-label">Marge simplifiée</div><div class="metric-value {{ $totaux['marge'] < 0 ? 'crit' : '' }}">{{ $ar($totaux['marge']) }}</div></article>
</div>

<div class="finance-grid">
    <section class="panel finance-column" aria-labelledby="finance-expenses">
        <div class="panel-header"><div><h2 id="finance-expenses">Dépenses</h2><p class="mb-0 mt-1 text-sm text-slate-500">Charges enregistrées dans la période.</p></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Catégorie</th><th>Libellé</th><th>Montant</th></tr></thead>
                <tbody>
                @forelse ($depenses as $d)
                    <tr><td>{{ $d->date_depense->format('d/m/Y') }}</td><td>{{ $d->categorie }}</td><td>{{ $d->libelle }}</td><td class="font-semibold">{{ $ar($d->montant) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="table-empty">Aucune dépense enregistrée.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $depenses->links() }}
        <form method="post" action="{{ route('finance.depenses.store') }}" class="grid-form finance-form">
            @csrf
            <label>Campagne
                <select name="campagne_id"><option value="">Hors campagne</option>@foreach ($campagnes as $c) <option value="{{ $c->id }}" @selected(old('campagne_id') == $c->id)>{{ $c->nom }}</option> @endforeach</select>
            </label>
            <label>Catégorie
                <select name="categorie">@foreach (App\Models\Depense::CATEGORIES as $c) <option @selected(old('categorie') === $c)>{{ $c }}</option> @endforeach</select>
            </label>
            <label>Libellé <input name="libelle" value="{{ old('libelle') }}" required></label>
            <label>Montant (Ar) <input type="number" step="0.01" name="montant" value="{{ old('montant') }}" required></label>
            <label>Date <input type="date" name="date_depense" value="{{ old('date_depense', now()->toDateString()) }}" required></label>
            <button>Ajouter une dépense</button>
        </form>
    </section>

    <section class="panel finance-column" aria-labelledby="finance-income">
        <div class="panel-header"><div><h2 id="finance-income">Recettes</h2><p class="mb-0 mt-1 text-sm text-slate-500">Revenus enregistrés dans la période.</p></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Catégorie</th><th>Libellé</th><th>Montant</th></tr></thead>
                <tbody>
                @forelse ($recettes as $r)
                    <tr><td>{{ $r->date_recette->format('d/m/Y') }}</td><td>{{ $r->categorie }}</td><td>{{ $r->libelle }}</td><td class="font-semibold">{{ $ar($r->montant) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="table-empty">Aucune recette enregistrée.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $recettes->links() }}
        <form method="post" action="{{ route('finance.recettes.store') }}" class="grid-form finance-form">
            @csrf
            <label>Campagne
                <select name="campagne_id"><option value="">Hors campagne</option>@foreach ($campagnes as $c) <option value="{{ $c->id }}" @selected(old('campagne_id') == $c->id)>{{ $c->nom }}</option> @endforeach</select>
            </label>
            <label>Catégorie
                <select name="categorie">@foreach (App\Models\Recette::CATEGORIES as $c) <option @selected(old('categorie') === $c)>{{ $c }}</option> @endforeach</select>
            </label>
            <label>Libellé <input name="libelle" value="{{ old('libelle') }}" required></label>
            <label>Montant (Ar) <input type="number" step="0.01" name="montant" value="{{ old('montant') }}" required></label>
            <label>Date <input type="date" name="date_recette" value="{{ old('date_recette', now()->toDateString()) }}" required></label>
            <button>Ajouter une recette</button>
        </form>
    </section>
</div>
@endsection
