@extends('layouts.app')
@section('titre', 'Tableau de bord')
@section('contenu')
@php $ar = fn ($v) => number_format($v, 0, ',', ' ').' Ar'; @endphp
<section class="dashboard-hero dashboard-panel" aria-labelledby="dashboard-title">
    <div class="dashboard-hero-content">
        <p class="page-eyebrow">{{ auth()->user()->exploitation->nom }}</p>
        <h1 id="dashboard-title">Tableau de bord</h1>
        <p class="dashboard-hero-description">Une vue d’ensemble de l’activité et des indicateurs de votre exploitation.</p>
    </div>
    <time class="dashboard-hero-date" datetime="{{ now()->toDateString() }}">{{ now()->translatedFormat('l d F Y') }}</time>
</section>

<div class="metrics-grid dashboard-metrics dashboard-stagger">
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
@php $financeMaximum = max((float) $stats['depenses'], (float) $stats['recettes'], 1); @endphp
<section class="panel dashboard-panel mb-6" aria-labelledby="dashboard-finances">
    <div class="panel-header">
        <div>
            <p class="page-eyebrow mb-1">Analyse financière</p>
            <h2 id="dashboard-finances">Recettes et dépenses</h2>
            <p class="mb-0 mt-1 text-sm text-slate-500">Comparaison des montants cumulés enregistrés.</p>
        </div>
        <a class="text-sm font-semibold" href="{{ route('finance.index') }}">Ouvrir les finances <span aria-hidden="true">→</span></a>
    </div>
    <div class="finance-overview">
        <div class="finance-chart">
            <div class="finance-chart-row">
                <div class="finance-chart-label">
                    <span><span class="chart-key chart-key-expense" aria-hidden="true"></span>Dépenses</span>
                    <strong>{{ $ar($stats['depenses']) }}</strong>
                </div>
                <div class="chart-track" role="meter" aria-label="Dépenses cumulées" aria-valuemin="0" aria-valuemax="{{ $financeMaximum }}" aria-valuenow="{{ $stats['depenses'] }}" aria-valuetext="{{ $ar($stats['depenses']) }}">
                    <span class="chart-bar chart-bar-expense" style="width: {{ number_format(min(100, (float) $stats['depenses'] / $financeMaximum * 100), 2, '.', '') }}%"></span>
                </div>
            </div>
            <div class="finance-chart-row">
                <div class="finance-chart-label">
                    <span><span class="chart-key chart-key-income" aria-hidden="true"></span>Recettes</span>
                    <strong>{{ $ar($stats['recettes']) }}</strong>
                </div>
                <div class="chart-track" role="meter" aria-label="Recettes cumulées" aria-valuemin="0" aria-valuemax="{{ $financeMaximum }}" aria-valuenow="{{ $stats['recettes'] }}" aria-valuetext="{{ $ar($stats['recettes']) }}">
                    <span class="chart-bar chart-bar-income" style="width: {{ number_format(min(100, (float) $stats['recettes'] / $financeMaximum * 100), 2, '.', '') }}%"></span>
                </div>
            </div>
        </div>
        <div class="finance-margin {{ $stats['marge'] < 0 ? 'finance-margin-negative' : '' }}">
            <span class="metric-label">Marge simplifiée</span>
            <strong>{{ $ar($stats['marge']) }}</strong>
            <span class="text-xs text-slate-500">Recettes − dépenses</span>
        </div>
    </div>
</section>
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

<div class="dashboard-grid">
    <section class="panel dashboard-panel" aria-labelledby="dashboard-stocks">
        <div class="panel-header">
            <div>
                <h2 id="dashboard-stocks">État des stocks</h2>
                <p class="mb-0 mt-1 text-sm text-slate-500">Niveau actuel comparé au seuil minimum.</p>
            </div>
            <a class="text-sm font-semibold" href="{{ route('intrants.index') }}">Voir les stocks <span aria-hidden="true">→</span></a>
        </div>
        <div class="stock-chart">
            <div class="stock-chart-legend">
                <span><i class="stock-legend-level" aria-hidden="true"></i>Niveau actuel</span>
                <span><i class="stock-legend-threshold" aria-hidden="true"></i>Seuil minimum</span>
            </div>
            @forelse ($stats['stocks'] as $s)
                @php
                    $stockMaximum = max((float) $s['quantite'], (float) $s['seuil'], 1);
                    $stockWidth = min(100, max(0, (float) $s['quantite'] / $stockMaximum * 100));
                    $thresholdPosition = min(100, max(0, (float) $s['seuil'] / $stockMaximum * 100));
                @endphp
                <div class="stock-chart-row">
                    <div class="stock-chart-heading">
                        <strong>{{ $s['nom'] }}</strong>
                        @if ($s['critique']) <span class="status-critical">Critique</span> @endif
                    </div>
                    <div class="stock-chart-values">
                        <span>{{ $s['quantite'] }} <span class="text-slate-500">{{ $s['unite'] }}</span></span>
                        <span class="text-slate-500">Seuil : {{ $s['seuil'] }} {{ $s['unite'] }}</span>
                    </div>
                    <div class="stock-chart-track" role="meter" aria-label="{{ $s['nom'] }}" aria-valuemin="0" aria-valuemax="{{ $stockMaximum }}" aria-valuenow="{{ $s['quantite'] }}" aria-valuetext="{{ $s['quantite'] }} {{ $s['unite'] }} disponibles, seuil minimum {{ $s['seuil'] }} {{ $s['unite'] }}">
                        <span class="stock-chart-bar {{ $s['critique'] ? 'stock-chart-bar-critical' : '' }}" style="width: {{ number_format($stockWidth, 2, '.', '') }}%"></span>
                        <span class="stock-chart-threshold" style="left: {{ number_format($thresholdPosition, 2, '.', '') }}%"></span>
                    </div>
                </div>
            @empty
                <p class="table-empty">Aucun intrant à afficher.</p>
            @endforelse
        </div>
    </section>

    <section class="panel dashboard-panel" aria-labelledby="dashboard-activities">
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
