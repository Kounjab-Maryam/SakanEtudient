{{-- resources/views/admin/tickets.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="adm-page">
    <h1 class="adm-h1">Messages et réclamations</h1>
    <p class="adm-sub">Demandes envoyées par les étudiants et les propriétaires à l'administration.</p>

    @if (session('success')) <div class="adm-flash">{{ session('success') }}</div> @endif

    <div class="adm-tabs">
        @foreach (['open' => 'Nouveaux', 'answered' => 'Répondus', 'closed' => 'Clôturés', 'all' => 'Tous'] as $key => $label)
            <a href="{{ route('admin.tickets.index', ['status' => $key]) }}" class="{{ $status === $key ? 'is-active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    @forelse ($tickets as $t)
        <article class="adm-card">
            <header>
                <strong>{{ $t->subject }}</strong>
                <span class="adm-pill adm-pill--{{ $t->status }}">{{ ['open' => 'Nouveau', 'answered' => 'Répondu', 'closed' => 'Clôturé'][$t->status] ?? $t->status }}</span>
            </header>
            <p class="adm-meta">{{ $t->user_name ?? 'Utilisateur supprimé' }} @if ($t->user_email) ({{ $t->user_email }}) @endif · {{ \Carbon\Carbon::parse($t->created_at)->diffForHumans() }}</p>
            <p>{{ $t->message }}</p>

            @if ($t->admin_reply)
                <div class="adm-reply"><b>Votre réponse :</b> {{ $t->admin_reply }}</div>
            @endif

            @if ($t->status !== 'closed')
                <form method="POST" action="{{ route('admin.tickets.reply', $t->id) }}" class="adm-stack">
                    @csrf @method('PATCH')
                    <textarea name="admin_reply" rows="2" required placeholder="Écrire une réponse…"></textarea>
                    <div class="adm-inline">
                        <button class="adm-btn">Envoyer la réponse</button>
                        <button class="adm-btn adm-btn--ghost" form="close-{{ $t->id }}">Clôturer</button>
                    </div>
                </form>
                <form id="close-{{ $t->id }}" method="POST" action="{{ route('admin.tickets.close', $t->id) }}">
                    @csrf @method('PATCH')
                </form>
            @endif
        </article>
    @empty
        <div class="adm-empty">Aucun message pour le moment.</div>
    @endforelse

    {{ $tickets->links() }}
</div>
@endsection
