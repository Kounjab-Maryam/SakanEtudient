@extends('layouts.app')

@section('content')
@include('partials.student-ui')
@php $labels = ['pending'=>'En attente','accepted'=>'Confirmée','rejected'=>'Refusée','cancelled'=>'Annulée']; @endphp

<div class="su-wrap">
    <div class="su-head">
        <h1>Visites programmées</h1>
        <p>Demandez un rendez-vous pour visiter un logement avant de décider. Le propriétaire accepte ou refuse le créneau, et vous voyez sa réponse ici.</p>
    </div>

    @if(session('success'))<div class="su-ok">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="su-err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    <div class="su-section">À venir ({{ $upcoming->count() }})</div>
    @forelse($upcoming as $v)
        <div class="su-card">
            <div class="su-top">
                <div>
                    <div class="su-title"><a href="{{ route('listings.show', $v->listing_id) }}">{{ $v->listing_title }}</a></div>
                    <div class="su-meta">
                        {{ \Illuminate\Support\Carbon::parse($v->visit_date)->format('d/m/Y') }} à {{ $v->visit_time }}
                        · {{ $v->listing_neighborhood }}{{ $v->listing_neighborhood && $v->listing_city ? ', ' : '' }}{{ $v->listing_city }}
                    </div>
                </div>
                <div>
                    @if(in_array($v->id, $newIds ?? []))<span class="su-badge accepted" style="background:#1f3d2b;color:#fff">Nouveau</span>@endif
                    <span class="su-badge {{ $v->status }}">{{ $labels[$v->status] ?? $v->status }}</span>
                </div>
            </div>
            @if($v->message)<div class="su-text">{{ $v->message }}</div>@endif
            @if($v->owner_note)<div class="su-note"><b>Réponse du propriétaire :</b> {{ $v->owner_note }}</div>@endif
            <div class="su-actions">
                <form method="POST" action="{{ route('student.visits.destroy', $v->id) }}" onsubmit="return confirm('Annuler cette visite ?')">
                    @csrf @method('DELETE')
                    <button class="su-small su-red">Annuler la visite</button>
                </form>
            </div>
        </div>
    @empty
        <div class="su-empty">
            Aucune visite programmée.<br>
            <a class="su-btn" style="margin-top:12px" href="{{ route('listings.index') }}">Parcourir les logements</a>
        </div>
    @endforelse

    @if($past->count())
        <div class="su-section">Historique</div>
        @foreach($past as $v)
            <div class="su-card">
                <div class="su-top">
                    <div>
                        <div class="su-title"><a href="{{ route('listings.show', $v->listing_id) }}">{{ $v->listing_title }}</a></div>
                        <div class="su-meta">{{ \Illuminate\Support\Carbon::parse($v->visit_date)->format('d/m/Y') }} à {{ $v->visit_time }}</div>
                    </div>
                    <span class="su-badge {{ $v->status }}">{{ $labels[$v->status] ?? $v->status }}</span>
                </div>
                @if($v->owner_note)<div class="su-note"><b>Réponse du propriétaire :</b> {{ $v->owner_note }}</div>@endif
            </div>
        @endforeach
    @endif
</div>
@endsection
