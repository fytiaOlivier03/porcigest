@extends('layouts.app')
@section('titre', 'Notifications')
@section('contenu')
<div class="page-header">
    <div>
        <p class="page-eyebrow">Centre d’alertes</p>
        <h1 class="mb-2">Notifications</h1>
        <p class="page-description">Retrouvez les événements récents concernant votre exploitation.</p>
    </div>
    <form method="post" action="{{ route('notifications.lire') }}">@csrf
        <button class="button-secondary">Tout marquer comme lu</button>
    </form>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>Date</th><th>État</th><th>Message</th></tr></thead>
        <tbody>
        @forelse ($notifications as $n)
            <tr>
                <td>{{ $n->created_at->format('d/m/Y H:i') }}</td>
                <td>@if ($n->read_at) <span class="status-neutral">Lu</span> @else <span class="status-warning">Nouveau</span> @endif</td>
                <td class="{{ $n->read_at ? 'text-slate-600' : 'font-semibold text-slate-900' }}">{{ $n->data['message'] ?? 'Notification' }}</td>
            </tr>
        @empty <tr><td colspan="3" class="table-empty">Aucune notification pour le moment.</td></tr> @endforelse
        </tbody>
    </table>
</div>
{{ $notifications->links() }}
@endsection
