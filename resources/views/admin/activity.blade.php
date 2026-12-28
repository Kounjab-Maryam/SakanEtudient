{{-- resources/views/admin/activity.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="adm-page">
    <h1 class="adm-h1">Historique des activités</h1>
    <p class="adm-sub">Les actions effectuées dans l'espace administrateur.</p>

    <form method="GET" class="adm-inline">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher dans l'historique">
        <button class="adm-btn">Rechercher</button>
    </form>

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Date</th><th>Administrateur</th><th>Action</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i') }}</td>
                    <td>{{ $log->user_name ?? '—' }}</td>
                    <td>{{ $log->description }}</td>
                    <td>{{ $log->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="adm-empty">Aucune activité enregistrée.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{ $logs->links() }}
</div>
@endsection
