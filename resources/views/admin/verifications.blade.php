{{-- resources/views/admin/verifications.blade.php --}}
@extends('layouts.app')

@section('content')
@include('partials.owner-ui')
<div class="ou-page">
    <h1 class="ou-h1">Vérifications des propriétaires</h1>
    <p class="ou-sub">Examinez les pièces d'identité et justificatifs envoyés par les propriétaires.</p>

    @if (session('success')) <div class="ou-flash">{{ session('success') }}</div> @endif
    @if ($errors->any())     <div class="ou-flash ou-flash--error">{{ $errors->first() }}</div> @endif

    <div class="ou-tabs">
        @foreach (['pending' => 'À examiner', 'approved' => 'Vérifiés', 'rejected' => 'Refusés', 'all' => 'Tous'] as $key => $label)
            <a href="{{ route('admin.verifications.index', ['status' => $key]) }}" class="{{ $status === $key ? 'is-active' : '' }}">
                {{ $label }}@if ($key !== 'all' && ($counts[$key] ?? 0)) <span>{{ $counts[$key] }}</span>@endif
            </a>
        @endforeach
    </div>

    @forelse ($verifications as $v)
        <article class="ou-card">
            <div class="ou-row">
                <div>
                    <h3 style="margin:0 0 4px">Résidence : {{ $v->establishment_name }}</h3>
                    <div class="ou-meta">{{ $v->user_name ?? 'Utilisateur supprimé' }} · {{ $v->user_email }} · envoyé {{ \Carbon\Carbon::parse($v->updated_at)->diffForHumans() }}</div>
                </div>
                <span class="ou-pill ou-pill--{{ $v->status }}">{{ ['pending' => 'À examiner', 'approved' => 'Vérifié', 'rejected' => 'Refusé'][$v->status] ?? $v->status }}</span>
            </div>

            <div class="ou-cols" style="margin:14px 0">
                <div><div class="ou-meta">Nom complet</div><b>{{ $v->full_name }}</b></div>
                <div><div class="ou-meta">CIN</div><b>{{ $v->id_number }}</b></div>
                <div><div class="ou-meta">Téléphone</div><b>{{ $v->phone ?: '—' }}</b></div>
                <div><div class="ou-meta">Adresse du logement</div><b>{{ $v->establishment_address }}</b></div>
            </div>

            <div class="ou-inline" style="margin-bottom:12px">
                <a class="ou-btn ou-btn--ghost" target="_blank" href="{{ route('admin.verifications.document', [$v->id, 'id']) }}">Voir la CIN</a>
                <a class="ou-btn ou-btn--ghost" target="_blank" href="{{ route('admin.verifications.document', [$v->id, 'proof']) }}">Voir le justificatif</a>
            </div>

            @if ($v->status === 'pending')
                <form method="POST" action="{{ route('admin.verifications.decide', $v->id) }}" class="ou-inline">
                    @csrf @method('PATCH')
                    <input class="ou-input" type="text" name="admin_note" placeholder="Motif (obligatoire en cas de refus)">
                    <button class="ou-btn" name="decision" value="approved">Valider</button>
                    <button class="ou-btn ou-btn--danger" name="decision" value="rejected">Refuser</button>
                </form>
            @elseif ($v->admin_note)
                <div class="ou-meta">Note : {{ $v->admin_note }}</div>
            @endif
        </article>
    @empty
        <div class="ou-empty">Aucun dossier ici.</div>
    @endforelse

    {{ $verifications->links() }}
</div>
@endsection
