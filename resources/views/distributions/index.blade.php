@extends('layouts.app')
@section('titre', 'Alimentation')
@section('contenu')
<div class="page-header">
    <div>
        <p class="page-eyebrow">Alimentation des lots</p>
        <h1 class="mb-2">Distribution d’aliment</h1>
        <p class="page-description">Enregistrez les quantités distribuées et consultez l’historique par campagne.</p>
    </div>
</div>
<div class="mb-5 flex items-start gap-3 rounded-2xl border border-brand-100 bg-brand-50 p-4 text-sm leading-6 text-brand-900">
    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white font-bold text-brand-700" aria-hidden="true">i</span>
    <p class="mb-0"><strong>Protection du stock :</strong> une distribution ne peut pas faire passer le stock disponible sous zéro. Le mouvement de stock et la dépense correspondante sont enregistrés ensemble.</p>
</div>

<form method="post" action="{{ route('distributions.store') }}" class="grid-form">@csrf
    <label>Campagne <select name="campagne_id">@foreach ($campagnes as $c) <option value="{{ $c->id }}" @selected(old('campagne_id') == $c->id)>{{ $c->nom }}</option> @endforeach</select></label>
    <label>Aliment <select name="intrant_id">@foreach ($aliments as $a) <option value="{{ $a->id }}" @selected(old('intrant_id') == $a->id)>{{ $a->nom }} ({{ $a->quantite_disponible }} {{ $a->unite_mesure }})</option> @endforeach</select></label>
    <label>Quantité <input type="number" step="0.01" name="quantite" value="{{ old('quantite') }}" required></label>
    <label>Nombre de porcs <input type="number" name="nombre_porcs" min="1" value="{{ old('nombre_porcs') }}" required></label>
    <label>Date <input type="date" name="date_distribution" value="{{ old('date_distribution', now()->toDateString()) }}" required></label>
    <label>Observation <input name="observation" value="{{ old('observation') }}"></label>
    <button>Distribuer</button>
</form>

<section class="panel mt-8" aria-labelledby="distribution-history">
    <div class="panel-header"><div><h2 id="distribution-history">Historique des distributions</h2><p class="mb-0 mt-1 text-sm text-slate-500">Journal des apports d’aliment par lot.</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Campagne</th><th>Aliment</th><th>Quantité</th><th>Porcs</th><th>Par</th></tr></thead>
            <tbody>
            @forelse ($distributions as $d)
                <tr><td>{{ $d->date_distribution->format('d/m/Y') }}</td><td>{{ $d->campagne->nom }}</td><td>{{ $d->intrant->nom }}</td>
                    <td class="font-semibold">{{ $d->quantite }} {{ $d->intrant->unite_mesure }}</td><td>{{ $d->nombre_porcs }}</td><td>{{ $d->user->name }}</td></tr>
            @empty
                <tr><td colspan="6" class="table-empty">Aucune distribution enregistrée.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
{{ $distributions->links() }}
@endsection
