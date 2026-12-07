@extends('layouts.app')
@section('titre', 'Tableau de bord')
@section('contenu')
@php $ar = fn ($v) => number_format($v, 0, ',', ' ').' Ar'; @endphp
<div class="page-header">
    <div>
        <p class="page-eyebrow">{{ auth()->user()->exploitation->nom }}</p>
        <h1>Tableau de bord</h1>
        <p class="page-description">Une vue d’ensemble de l’activité et des indicateurs de votre exploitation.</p>
    </div>
    <span class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium capitalize text-slate-600 shadow-sm">{{ now()->translatedFormat('l d F Y') }}</span>
</div>

<div class="metrics-grid">
    <article class="metric-card">
        <div class="metric-label">Campagnes actives</div>
        <div class="metric-value">{{ $stats['campagnes_actives'] }}</div>
    </article>
    <article class="metric-card">
        <div class="metric-label">Unités de production</div>
        <div class="metric-value">{{ $stats['nb_unites'] }}</div>
    </article>
    <article class="metric-card">
        <div class="metric-label">Porcs présents</div>
        <div class="metric-value">{{ $stats['effectif_total'] }}</div>
    </article>
    <article class="metric-card">
        <div class="metric-label">Taux de mortalité moyen</div>
        <div class="metric-value">{{ $stats['taux_mortalite_moyen'] }} %</div>
    </article>
    <article class="metric-card">
        <div class="metric-label">Indice de consommation moyen</div>
        <div class="metric-value">{{ $stats['ic_moyen'] ?? 'n/d' }}</div>
    </article>
</div>

@can('voir-finances')
<div class="metrics-grid metrics-grid-finance">
    <article class="metric-card">
        <div class="metric-label">Dépenses</div>
        <div class="metric-value">{{ $ar($stats['depenses']) }}</div>
    </article>
    <article class="metric-card">
        <div class="metric-label">Recettes</div>
        <div class="metric-value">{{ $ar($stats['recettes']) }}</div>
    </article>
    <article class="metric-card">
        <div class="metric-label">Marge simplifiée</div>
        <div class="metric-value {{ $stats['marge'] < 0 ? 'crit' : '' }}">{{ $ar($stats['marge']) }}</div>
    </article>
</div>
@endcan

@if ($stats['alertes']['stocks'] || $stats['alertes']['mortalite'])
<section class="alert-panel" role="status" aria-labelledby="dashboard-alerts">
    <div class="flex items-start gap-3">
        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-800" aria-hidden="true">!</span>
        <div>
            <h2 id="dashboard-alerts">Alertes à traiter</h2>
            <p class="mb-2 mt-1 text-sm text-amber-900">Certaines situations nécessitent votre attention.</p>
        </div>
    </div>
    <ul class="mb-0 mt-3 space-y-1 pl-12">
        @foreach ($stats['alertes']['stocks'] as $n) <li>Stock critique : {{ $n }}</li> @endforeach
        @foreach ($stats['alertes']['mortalite'] as $n) <li>Mortalité élevée : {{ $n }}</li> @endforeach
    </ul>
</section>
@endif

<div class="grid gap-6 xl:grid-cols-2">
    <section class="panel" aria-labelledby="dashboard-stocks">
        <div class="panel-header">
            <div>
                <h2 id="dashboard-stocks">État des stocks</h2>
                <p class="mb-0 mt-1 text-sm text-slate-500">Disponibilités et seuils minimums.</p>
            </div>
            <a class="text-sm font-semibold" href="{{ route('intrants.index') }}">Voir les stocks <span aria-hidden="true">→</span></a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Intrant</th><th>Disponible</th><th>Seuil</th><th>État</th></tr></thead>
                <tbody>
                @forelse ($stats['stocks'] as $s)
                    <tr>
                        <td class="font-semibold text-slate-900">{{ $s['nom'] }}</td>
                        <td>{{ $s['quantite'] }} {{ $s['unite'] }}</td>
                        <td>{{ $s['seuil'] }}</td>
                        <td>@if ($s['critique']) <span class="status-critical">Critique</span> @else <span class="status-ok">OK</span> @endif</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="table-empty">Aucun intrant à afficher.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel" aria-labelledby="dashboard-activities">
        <div class="panel-header">
            <div>
                <h2 id="dashboard-activities">Activités récentes</h2>
                <p class="mb-0 mt-1 text-sm text-slate-500">Les dernières opérations enregistrées.</p>
            </div>
            <a class="text-sm font-semibold" href="{{ route('activites.index') }}">Voir les activités <span aria-hidden="true">→</span></a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Type</th><th>Campagne</th><th>Agent</th></tr></thead>
                <tbody>
                @forelse ($recentes as $a)
                    <tr><td>{{ $a->date_activite->format('d/m/Y') }}</td><td>{{ $a->type }}</td><td>{{ $a->campagne->nom }}</td><td>{{ $a->user->name }}</td></tr>
                @empty
                    <tr><td colspan="4" class="table-empty">Aucune activité enregistrée.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
