@extends('layouts.app')
@section('titre', $intrant->nom)
@section('contenu')
<div class="page-header">
    <div>
        <p class="page-eyebrow">Fiche intrant</p>
        <h1 class="mb-2">{{ $intrant->nom }}</h1>
        <p class="page-description">Consultez la situation du stock et l’historique de ses mouvements.</p>
    </div>
    @if ($intrant->isCritique()) <span class="status-critical">Stock critique</span> @else <span class="status-ok">Stock normal</span> @endif
</div>
<div class="detail-grid sm:grid-cols-2 xl:grid-cols-3">
    <article><span class="metric-label">Stock disponible</span><strong class="metric-value {{ $intrant->isCritique() ? 'crit' : '' }}">{{ $intrant->quantite_disponible }} {{ $intrant->unite_mesure }}</strong></article>
    <article><span class="metric-label">Seuil minimum</span><strong class="metric-value">{{ $intrant->seuil_minimum }} {{ $intrant->unite_mesure }}</strong></article>
    <article><span class="metric-label">Catégorie</span><strong class="metric-value capitalize">{{ $intrant->categorie }}</strong></article>
</div>

@can('update', $intrant)
<h2 class="mb-4 text-xl font-bold">Enregistrer un mouvement</h2>
<form method="post" action="{{ route('intrants.mouvements.store', $intrant) }}" class="grid-form">@csrf
    <label>Type <select name="type"><option value="entree">Entrée</option><option value="ajustement">Ajustement (± quantité)</option></select></label>
    <label>Quantité <input type="number" step="0.01" name="quantite" required></label>
    <label>Date <input type="date" name="date_mouvement" value="{{ now()->toDateString() }}" required></label>
    <label>Motif <input name="motif"></label>
    <button>Enregistrer</button>
</form>
@endcan

<section class="panel mt-8" aria-labelledby="stock-movements">
    <div class="panel-header"><div><h2 id="stock-movements">Historique des mouvements</h2><p class="mb-0 mt-1 text-sm text-slate-500">Traçabilité des entrées, sorties et ajustements.</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Type</th><th>Quantité</th><th>Avant → Après</th><th>Campagne</th><th>Par</th><th>Motif</th></tr></thead>
            <tbody>
            @forelse ($mouvements as $m)
                <tr>
                    <td>{{ $m->date_mouvement->format('d/m/Y') }}</td><td class="capitalize">{{ str_replace('_', ' ', $m->type) }}</td>
                    <td class="{{ $m->quantite < 0 ? 'text-red-700' : 'text-emerald-700' }} font-semibold">{{ $m->quantite > 0 ? '+' : '' }}{{ $m->quantite }} {{ $intrant->unite_mesure }}</td>
                    <td>{{ $m->quantite_avant }} → {{ $m->quantite_apres }} {{ $intrant->unite_mesure }}</td>
                    <td>{{ $m->campagne?->nom ?? '—' }}</td><td>{{ $m->user->name }}</td><td>{{ $m->motif ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="table-empty">Aucun mouvement enregistré.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
{{ $mouvements->links() }}
@endsection
