{{-- resources/views/owner/listings/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Mes annonces')

@section('content')
    @php
        $labels = ['pending' => 'En attente', 'approved' => 'Approuvée', 'rejected' => 'Refusée'];
    @endphp

    <div class="page-head">
        <h1 class="section-title" style="margin-top:0">Mes annonces</h1>
        <a href="{{ route('owner.listings.create') }}" class="btn">Publier une annonce</a>
    </div>

    @if (session('status'))
        <p class="alert">{{ session('status') }}</p>
    @endif

    <section class="panel" style="margin-top:1.25rem">
        @forelse ($listings as $l)
            <article class="row" style="display: flex; gap: 1rem; align-items: flex-start; padding: 1rem 0; border-bottom: 1px solid #eee;">

                {{-- AJOUT DE L'IMAGE ICI --}}
                <div style="flex-shrink: 0;">
                    @if($l->primary_image)
                        <img src="{{ asset('storage/' . $l->primary_image) }}" alt="{{ $l->title }}" style="width: 120px; height: 90px; object-fit: cover; border-radius: 8px; border: 1px solid #e2e8f0;">
                    @else
                        <div style="width: 120px; height: 90px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; border-radius: 8px; border: 1px solid #e2e8f0; color: #94a3b8; font-size: 0.8rem;">
                            Pas de photo
                        </div>
                    @endif
                </div>

                <div class="row-main" style="flex-grow: 1;">
                    <h3>
                        @if ($l->status === 'approved')
                            <a href="{{ route('listings.show', $l->id) }}">{{ $l->title }}</a>
                        @else
                            {{ $l->title }}
                        @endif
                    </h3>
                    <p>
                        {{ ucfirst($l->type) }} · {{ $l->neighborhood }}, {{ $l->city }}
                        @if ($l->establishment_name) · près de {{ $l->establishment_name }} @endif
                    </p>
                    <p>
                        <strong>{{ number_format($l->price, 0, ',', ' ') }} MAD / mois</strong> ·
                        {{ $l->favorites_count }} favori{{ $l->favorites_count > 1 ? 's' : '' }} ·
                        {{ $l->conversations_count }} conversation{{ $l->conversations_count > 1 ? 's' : '' }} ·
                        {{ $l->requests_count }} demande{{ $l->requests_count > 1 ? 's' : '' }} de visite
                    </p>

                    <div class="row-actions" style="margin-top: 0.5rem;">
                        <a href="{{ route('owner.listings.edit', $l->id) }}" class="btn btn-ghost btn-sm">Modifier</a>

                        <form method="POST" action="{{ route('owner.listings.toggle', $l->id) }}" style="display:inline;">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-ghost btn-sm">
                                {{ $l->is_available ? 'Marquer indisponible' : 'Marquer disponible' }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('owner.listings.destroy', $l->id) }}" style="display:inline;"
                              onsubmit="return confirm('Supprimer cette annonce définitivement ?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="link-danger">Supprimer</button>
                        </form>
                    </div>
                </div>

                <div class="row-side" style="flex-shrink: 0; text-align: right;">
                    <span class="status status-{{ $l->status }}">{{ $labels[$l->status] ?? $l->status }}</span><br>
                    <span class="muted" style="font-size: 0.85rem;">{{ $l->is_available ? 'Disponible' : 'Indisponible' }}</span>
                </div>
            </article>
        @empty
            <p class="empty">
                Vous n'avez pas encore publié d'annonce.<br>
                <a href="{{ route('owner.listings.create') }}" class="card-link">Publier ma première annonce</a>
            </p>
        @endforelse
    </section>
@endsection
