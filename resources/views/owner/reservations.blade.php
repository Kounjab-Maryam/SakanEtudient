{{-- resources/views/owner/reservations.blade.php --}}
@extends('layouts.app')

@section('content')
<style>
    .rs-page { max-width: 980px; padding: 8px 4px 48px; }
    .rs-h1 { margin: 0 0 4px; font-size: 32px; color: #1e3a2f; }
    .rs-sub { margin: 0 0 22px; color: #5c7468; }
    .rs-flash { padding: 12px 16px; border-radius: 12px; background: #d8f0e4; color: #1e3a2f; margin-bottom: 16px; }
    .rs-flash--error { background: #f8dcd7; color: #7a2a1d; }

    .rs-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
    .rs-tabs a { padding: 8px 16px; border-radius: 999px; background: #eaf0ec; color: #1e3a2f; text-decoration: none; font-size: 14px; }
    .rs-tabs a.is-active { background: #1e3a2f; color: #fff; }
    .rs-tabs a span { margin-left: 6px; font-weight: 700; }

    .rs-card { background: #fff; border: 1px solid #e2ebe6; border-radius: 22px; padding: 20px 24px; margin-bottom: 14px; }
    .rs-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; flex-wrap: wrap; }
    .rs-top h3 { margin: 0 0 4px; font-size: 18px; color: #1e3a2f; }
    .rs-meta { color: #6b8176; font-size: 14px; }
    .rs-pill { font-size: 12px; font-weight: 700; padding: 4px 12px; border-radius: 999px; background: #eaf0ec; color: #1e3a2f; white-space: nowrap; }
    .rs-pill--pending  { background: #fbe9c8; color: #7a5410; }
    .rs-pill--upcoming { background: #dbe9f7; color: #24527f; }
    .rs-pill--current  { background: #d8f0e4; color: #1e5a3e; }
    .rs-pill--done     { background: #e6e9e8; color: #54635b; }
    .rs-pill--refused, .rs-pill--cancelled { background: #f8dcd7; color: #7a2a1d; }

    .rs-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin: 16px 0; }
    .rs-fact { padding: 12px 14px; border-radius: 14px; background: #f3f8f5; }
    .rs-fact small { display: block; color: #6b8176; font-size: 12px; margin-bottom: 3px; }
    .rs-fact b { color: #1e3a2f; }

    .rs-msg { margin: 0 0 12px; padding: 10px 14px; border-radius: 12px; background: #eef6f1; color: #1e3a2f; font-size: 14px; }
    .rs-form { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
    .rs-form input[type=text] { flex: 1; min-width: 200px; padding: 10px 14px; border: 1px solid #cddad3; border-radius: 12px; font: inherit; }
    .rs-btn { padding: 10px 18px; border: 0; border-radius: 12px; background: #1e3a2f; color: #fff; font: inherit; font-size: 14px; cursor: pointer; }
    .rs-btn:hover { background: #2b5443; }
    .rs-btn--ghost { background: #f8dcd7; color: #7a2a1d; }
    .rs-btn--ghost:hover { background: #f2c8c1; }
    .rs-empty { padding: 40px; text-align: center; color: #6b8176; background: #fff; border: 1px solid #e2ebe6; border-radius: 18px; }
</style>

<div class="rs-page">
    <h1 class="rs-h1">Réservations</h1>
    <p class="rs-sub">Acceptez ou refusez les demandes des étudiants et suivez l'état de chaque réservation.</p>

    @if (session('success')) <div class="rs-flash">{{ session('success') }}</div> @endif
    @if (session('error'))   <div class="rs-flash rs-flash--error">{{ session('error') }}</div> @endif
    @if ($errors->any())     <div class="rs-flash rs-flash--error">{{ $errors->first() }}</div> @endif

    <div class="rs-tabs">
        @foreach (['pending' => 'En attente', 'accepted' => 'Acceptées', 'refused' => 'Refusées', 'all' => 'Toutes'] as $key => $label)
            <a href="{{ route('owner.reservations.index', ['status' => $key]) }}" class="{{ $status === $key ? 'is-active' : '' }}">
                {{ $label }}@if ($key !== 'all' && ($counts[$key] ?? 0)) <span>{{ $counts[$key] }}</span>@endif
            </a>
        @endforeach
    </div>

    @forelse ($reservations as $r)
        @php
            $start = \Carbon\Carbon::parse($r->start_date);
            $end   = \Carbon\Carbon::parse($r->end_date);
            $days  = max(1, $start->diffInDays($end));
            $months = round($days / 30, 1);
            $total = $r->monthly_price ? $r->monthly_price * $months : null;

            // État affiché
            if ($r->status === 'accepted') {
                if ($end->isPast())        { $state = ['done', 'Terminée']; }
                elseif ($start->isFuture()) { $state = ['upcoming', 'À venir']; }
                else                        { $state = ['current', 'En cours']; }
            } else {
                $state = [$r->status, ['pending' => 'En attente', 'refused' => 'Refusée', 'cancelled' => 'Annulée'][$r->status] ?? $r->status];
            }
        @endphp

        <article class="rs-card">
            <div class="rs-top">
                <div>
                    <h3>{{ $r->listing_title }}</h3>
                    <div class="rs-meta">
                        {{ $r->student_name ?? 'Étudiant' }}
                        @if ($r->student_email) · {{ $r->student_email }} @endif
                        @if (! empty($r->student_phone)) · {{ $r->student_phone }} @endif
                        · demandé {{ \Carbon\Carbon::parse($r->created_at)->diffForHumans() }}
                    </div>
                </div>
                <span class="rs-pill rs-pill--{{ $state[0] }}">{{ $state[1] }}</span>
            </div>

            <div class="rs-facts">
                <div class="rs-fact"><small>Arrivée</small><b>{{ $start->format('d/m/Y') }}</b></div>
                <div class="rs-fact"><small>Départ</small><b>{{ $end->format('d/m/Y') }}</b></div>
                <div class="rs-fact"><small>Durée</small><b>{{ $months }} mois</b></div>
                <div class="rs-fact"><small>Loyer mensuel</small><b>{{ $r->monthly_price ? number_format($r->monthly_price, 0, ',', ' ') . ' MAD' : '—' }}</b></div>
                @if ($total)
                    <div class="rs-fact"><small>Total estimé</small><b>{{ number_format($total, 0, ',', ' ') }} MAD</b></div>
                @endif
            </div>

            @if ($r->message) <p class="rs-msg">« {{ $r->message }} »</p> @endif
            @if ($r->status !== 'pending' && $r->owner_note) <p class="rs-meta">Votre note : {{ $r->owner_note }}</p> @endif

            @if ($r->status === 'pending')
                <form method="POST" action="{{ route('owner.reservations.update', $r->id) }}" class="rs-form">
                    @csrf @method('PATCH')
                    <input type="text" name="owner_note" placeholder="Note pour l'étudiant (facultatif)">
                    <button class="rs-btn" name="decision" value="accepted">Accepter</button>
                    <button class="rs-btn rs-btn--ghost" name="decision" value="refused">Refuser</button>
                </form>
            @endif
        </article>
    @empty
        <div class="rs-empty">Aucune réservation dans cette catégorie.</div>
    @endforelse

    {{ $reservations->links() }}
</div>
@endsection
