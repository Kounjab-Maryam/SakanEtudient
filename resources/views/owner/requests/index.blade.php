{{-- resources/views/owner/requests/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Demandes reçues')

@section('content')
    @php
        $labels = ['pending' => 'En attente', 'accepted' => 'Acceptée', 'rejected' => 'Refusée'];
    @endphp

    <h1 class="section-title" style="margin-top:0">Demandes de visite reçues</h1>

    @if (session('status'))
        <p class="alert">{{ session('status') }}</p>
    @endif

    <section class="panel" style="margin-top:1.25rem">
        @forelse ($requests as $r)
            <article class="row">
                <div class="row-main">
                    <h3>{{ $r->student_name }}</h3>
                    <p>
                        {{ $r->listing_title }} ·
                        visite souhaitée le {{ \Carbon\Carbon::parse($r->proposed_date)->format('d/m/Y') }}
                    </p>
                    @if ($r->message)
                        <p>« {{ $r->message }} »</p>
                    @endif

                    <div class="row-actions">
                        @if ($r->status === 'pending')
                            <form method="POST" action="{{ route('owner.requests.update', $r->id) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="accepted">
                                <button type="submit" class="btn btn-sm">Accepter</button>
                            </form>

                            <form method="POST" action="{{ route('owner.requests.update', $r->id) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="rejected">
                                <button type="submit" class="btn btn-ghost btn-sm">Refuser</button>
                            </form>
                        @endif

                        @if ($r->whatsapp)
                            <a href="{{ $r->whatsapp }}" target="_blank" rel="noopener" class="card-link">Écrire à l'étudiant sur WhatsApp</a>
                        @endif
                    </div>
                </div>

                <div class="row-side">
                    <span class="status status-{{ $r->status }}">{{ $labels[$r->status] ?? $r->status }}</span>
                    <span class="muted">reçue le {{ \Carbon\Carbon::parse($r->created_at)->format('d/m/Y') }}</span>
                </div>
            </article>
        @empty
            <p class="empty">Aucune demande de visite pour le moment.</p>
        @endforelse
    </section>
@endsection
