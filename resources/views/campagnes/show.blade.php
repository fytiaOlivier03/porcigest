@extends('layouts.app')
@section('titre', $campagne->nom)
@section('contenu')
@php $ar = fn ($v) => number_format($v, 0, ',', ' ').' Ar'; @endphp
<div class="page-header">
    <div>
        <p class="page-eyebrow">Détail de campagne</p>
        <h1 class="mb-2">{{ $campagne->nom }}</h1>
        <p class="page-description">Suivi des performances et des opérations associées à ce lot.</p>
    </div>
    <span class="rounded-full bg-brand-100 px-3 py-1.5 text-xs font-bold uppercase tracking-wide text-brand-900">{{ str_replace('_', ' ', $campagne->statut) }}</span>
</div>
<p class="detail-meta">
    <strong class="text-slate-900">{{ $campagne->production }}</strong>
    <span class="mx-2 text-slate-300" aria-hidden="true">·</span>
    Unité {{ $campagne->unite->code }} ({{ $campagne->unite->nom }})
    <span class="mx-2 text-slate-300" aria-hidden="true">·</span>
    {{ $campagne->date_debut->format('d/m/Y') }} → {{ $campagne->date_fin_prevue->format('d/m/Y') }}
</p>

<div class="detail-grid">
    <article><h3>{{ $ind['effectif_actuel'] }} / {{ $campagne->effectif_initial }}</h3>Effectif actuel</article>
    <article><h3 class="{{ $ind['alerte_mortalite'] ? 'crit' : '' }}">{{ $ind['taux_mortalite'] }} %</h3>Mortalité ({{ $ind['morts'] }})</article>
    <article><h3>{{ $ind['aliment_total'] }} kg</h3>Aliment consommé</article>
    <article><h3>{{ $ind['ic'] ?? 'n/d' }}</h3>Indice de consommation</article>
</div>
@if ($finance)
<div class="detail-finance">
    <article>Dépenses : <strong>{{ $ar($finance['depenses']) }}</strong></article>
    <article>Recettes : <strong>{{ $ar($finance['recettes']) }}</strong></article>
    <article>Marge : <strong>{{ $ar($finance['marge']) }}</strong></article>
</div>
@endif

<div class="action-row">
    @can('update', $campagne)
        @if ($campagne->statut === 'en_cours')
        <form method="post" action="{{ route('campagnes.terminer', $campagne) }}" onsubmit="return confirm('Terminer la campagne ?')">@csrf
            <button class="button-secondary">Terminer la campagne</button></form>
        @endif
    @endcan
    <form method="post" action="{{ route('campagnes.rapport', $campagne) }}">@csrf <button>Générer le rapport</button></form>
    @if ($rapportDispo) <a class="button-link-secondary" href="{{ route('campagnes.rapport.telecharger', $campagne) }}">Télécharger le rapport</a> @endif
</div>

<section class="panel mt-8" aria-labelledby="campaign-distributions">
    <div class="panel-header"><h2 id="campaign-distributions">Distributions d’aliment récentes</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Aliment</th><th>Quantité</th><th>Effectif</th><th>Agent</th></tr></thead>
            <tbody>
            @forelse ($distributions as $d)
                <tr><td>{{ $d->date_distribution->format('d/m/Y') }}</td><td>{{ $d->intrant->nom }}</td><td>{{ $d->quantite }} {{ $d->intrant->unite_mesure }}</td><td>{{ $d->nombre_porcs }} porcs</td><td>{{ $d->user->name }}</td></tr>
            @empty <tr><td colspan="5" class="table-empty">Aucune distribution enregistrée.</td></tr> @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="panel mt-6" aria-labelledby="campaign-weighings">
    <div class="panel-header"><div><h2 id="campaign-weighings">Pesées</h2><p class="mb-0 mt-1 text-sm text-slate-500">Évolution du poids moyen du lot.</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Poids moyen</th><th>Porcs pesés</th></tr></thead>
            <tbody>
            @forelse ($pesees as $p)
                <tr><td>{{ $p->date_pesee->format('d/m/Y') }}</td><td class="font-semibold">{{ $p->poids_moyen_kg }} kg</td><td>{{ $p->effectif_pese }}</td></tr>
            @empty
                <tr><td colspan="3" class="table-empty">Aucune pesée enregistrée.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
<form method="post" action="{{ route('campagnes.pesees.store', $campagne) }}" class="grid-form">@csrf
    <label>Date <input type="date" name="date_pesee" value="{{ now()->toDateString() }}" required></label>
    <label>Poids moyen (kg) <input type="number" step="0.01" name="poids_moyen_kg" required></label>
    <label>Effectif pesé <input type="number" name="effectif_pese" min="1" required></label>
    <button>Ajouter une pesée</button>
</form>

<section class="panel mt-6" aria-labelledby="campaign-mortalities">
    <div class="panel-header"><div><h2 id="campaign-mortalities">Mortalités</h2><p class="mb-0 mt-1 text-sm text-slate-500">Suivi des pertes et des causes renseignées.</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Nombre</th><th>Cause</th></tr></thead>
            <tbody>
            @forelse ($mortalites as $m)
                <tr><td>{{ $m->date_mortalite->format('d/m/Y') }}</td><td>{{ $m->nombre }}</td><td>{{ $m->cause ?: '—' }}</td></tr>
            @empty
                <tr><td colspan="3" class="table-empty">Aucune mortalité enregistrée.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
<form method="post" action="{{ route('campagnes.mortalites.store', $campagne) }}" class="grid-form">@csrf
    <label>Date <input type="date" name="date_mortalite" value="{{ now()->toDateString() }}" required></label>
    <label>Nombre <input type="number" name="nombre" min="1" required></label>
    <label>Cause <input name="cause"></label>
    <button>Déclarer</button>
</form>

<section class="panel mt-6" aria-labelledby="campaign-production">
    <div class="panel-header"><div><h2 id="campaign-production">Productions</h2><p class="mb-0 mt-1 text-sm text-slate-500">Sorties et ventes du lot.</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Nombre de porcs</th><th>Poids total</th></tr></thead>
            <tbody>
            @forelse ($productions as $p)
                <tr><td>{{ $p->date_production->format('d/m/Y') }}</td><td>{{ $p->nombre_porcs }}</td><td class="font-semibold">{{ $p->poids_total_kg }} kg</td></tr>
            @empty
                <tr><td colspan="3" class="table-empty">Aucune sortie enregistrée.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@can('create', App\Models\Production::class)
<form method="post" action="{{ route('campagnes.productions.store', $campagne) }}" class="grid-form">@csrf
    <label>Date <input type="date" name="date_production" value="{{ now()->toDateString() }}" required></label>
    <label>Nombre de porcs <input type="number" name="nombre_porcs" min="1" required></label>
    <label>Poids total (kg) <input type="number" step="0.01" name="poids_total_kg" required></label>
    <button>Enregistrer</button>
</form>
@endcan

<section class="panel mt-6" aria-labelledby="campaign-activities">
    <div class="panel-header"><div><h2 id="campaign-activities">Activités récentes</h2><p class="mb-0 mt-1 text-sm text-slate-500">Opérations enregistrées pour cette campagne.</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Type</th><th>Description</th><th>Agent</th></tr></thead>
            <tbody>
            @forelse ($activites as $a)
                <tr><td>{{ $a->date_activite->format('d/m/Y') }}</td><td>{{ $a->type }}</td><td>{{ $a->description }}</td><td>{{ $a->user->name }}</td></tr>
            @empty
                <tr><td colspan="4" class="table-empty">Aucune activité enregistrée.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
