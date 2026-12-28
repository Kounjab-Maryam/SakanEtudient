{{-- resources/views/admin/reports.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="adm-page">
    <h1 class="adm-h1">Signalements</h1>
    <p class="adm-sub">Annonces signalées par les étudiants comme suspectes ou trompeuses.</p>

    @if (session('success')) <div class="adm-flash">{{ session('success') }}</div> @endif

    <div class="adm-tabs">
        @foreach (['open' => 'À traiter', 'resolved' => 'Traités', 'dismissed' => 'Rejetés', 'all' => 'Tous'] as $key => $label)
            <a href="{{ route('admin.reports.index', ['status' => $key]) }}" class="{{ $status === $key ? 'is-active' : '' }}">
                {{ $label }}@if ($key !== 'all' && ($counts[$key] ?? 0)) <span>{{ $counts[$key] }}</span>@endif
            </a>
        @endforeach
    </div>

    @forelse ($reports as $r)
        <article class="adm-card">
            <header>
                <strong>{{ $r->listing_title ?? 'Annonce supprimée' }}</strong>
                <span class="adm-pill adm-pill--{{ $r->status }}">{{ ['open' => 'À traiter', 'resolved' => 'Traité', 'dismissed' => 'Rejeté'][$r->status] ?? $r->status }}</span>
            </header>
            <p class="adm-meta">Signalé par {{ $r->reporter_name ?? 'inconnu' }} · {{ \Carbon\Carbon::parse($r->created_at)->diffForHumans() }}</p>
            @if ($r->reason)  <p><b>Motif :</b> {{ $r->reason }}</p> @endif
            @if ($r->details) <p>{{ $r->details }}</p> @endif

            @if ($r->status === 'open')
                <form method="POST" action="{{ route('admin.reports.update', $r->id) }}" class="adm-inline">
                    @csrf @method('PATCH')
                    <input type="text" name="admin_note" placeholder="Note interne (facultatif)">
                    <button name="status" value="resolved" class="adm-btn">Marquer traité</button>
                    <button name="status" value="dismissed" class="adm-btn adm-btn--ghost">Rejeter</button>
                    @if ($r->listing_id && Route::has('admin.listings.reject'))
                        <a href="{{ route('admin.listings.index', ['status' => 'approved']) }}" class="adm-btn adm-btn--ghost">Voir les annonces</a>
                    @endif
                </form>
            @elseif ($r->admin_note)
                <p class="adm-meta">Note : {{ $r->admin_note }}</p>
            @endif
        </article>
    @empty
        <div class="adm-empty">Aucun signalement ici.</div>
    @endforelse

    {{ $reports->links() }}
</div>
@endsection
