{{-- resources/views/admin/listings.blade.php --}}
@extends('layouts.app')

@section('title', 'Valider les annonces')

@section('content')
    @php
        $labels = ['pending' => 'En attente', 'approved' => 'Approuvée', 'rejected' => 'Refusée'];
        $all = $counts->sum();
    @endphp

    <h1 class="section-title" style="margin-top:0">Annonces</h1>

    @if (session('status')) <p class="alert">{{ session('status') }}</p> @endif
    @if (session('error')) <p class="alert alert-error">{{ session('error') }}</p> @endif

    <div class="chips">
        <a href="{{ route('admin.listings.index', ['status' => 'pending']) }}" class="chip {{ $status === 'pending' ? 'is-on' : '' }}">En attente ({{ $counts['pending'] ?? 0 }})</a>
        <a href="{{ route('admin.listings.index', ['status' => 'approved']) }}" class="chip {{ $status === 'approved' ? 'is-on' : '' }}">Approuvées ({{ $counts['approved'] ?? 0 }})</a>
        <a href="{{ route('admin.listings.index', ['status' => 'rejected']) }}" class="chip {{ $status === 'rejected' ? 'is-on' : '' }}">Refusées ({{ $counts['rejected'] ?? 0 }})</a>
        <a href="{{ route('admin.listings.index', ['status' => 'all']) }}" class="chip {{ $status === 'all' ? 'is-on' : '' }}">Toutes ({{ $all }})</a>
    </div>

    <section class="panel" style="margin-top:1.25rem">
        @forelse ($listings as $l)
            @php $photos = $images[$l->id] ?? collect(); @endphp

            <article class="row">
                <div class="row-thumb">
                    @if ($photos->isNotEmpty())
                        <img src="{{ asset('storage/' . $photos->first()->image_path) }}" alt="">
                    @endif
                </div>

                <div class="row-main">
                    <h3>{{ $l->title }}</h3>
                    <p>
                        {{ ucfirst($l->type) }} · {{ $l->neighborhood }}, {{ $l->city }}
                        @if ($l->establishment_name) · près de {{ $l->establishment_name }} @endif
                    </p>
                    <p>
                        {{ number_format($l->price, 0, ',', ' ') }} MAD / mois ·
                        propriétaire : {{ $l->owner_name }}
                        @if ($l->owner_phone) ({{ $l->owner_phone }}) @endif ·
                        publiée le {{ \Carbon\Carbon::parse($l->created_at)->format('d/m/Y') }}
                    </p>

                    <details class="more">
                        <summary>Voir les détails</summary>
                        <p>{{ $l->description ?: 'Pas de description.' }}</p>
                        <p class="muted">Adresse : {{ $l->address }} · {{ $l->surface ?: '—' }} m² · {{ $l->rooms ?: '—' }} pièce(s)</p>

                        @if ($photos->isNotEmpty())
                            <div class="gallery-thumbs">
                                @foreach ($photos as $img)
                                    <a href="{{ asset('storage/' . $img->image_path) }}" target="_blank" rel="noopener">
                                        <img src="{{ asset('storage/' . $img->image_path) }}" alt="">
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <p class="muted">Aucune photo.</p>
                        @endif
                    </details>

                    <div class="row-actions">
                        @if ($l->status !== 'approved')
                            <form method="POST" action="{{ route('admin.listings.approve', $l->id) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm">Approuver</button>
                            </form>
                        @endif

                        @if ($l->status !== 'rejected')
                            <form method="POST" action="{{ route('admin.listings.reject', $l->id) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-ghost btn-sm">Refuser</button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('admin.listings.destroy', $l->id) }}"
                              onsubmit="return confirm('Supprimer cette annonce définitivement ?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="link-danger">Supprimer</button>
                        </form>
                    </div>
                </div>

                <div class="row-side">
                    <span class="status status-{{ $l->status }}">{{ $labels[$l->status] ?? $l->status }}</span>
                    <span class="muted">{{ $l->is_available ? 'Disponible' : 'Indisponible' }}</span>
                </div>
            </article>
        @empty
            <p class="empty">Aucune annonce dans cette catégorie.</p>
        @endforelse
    </section>

    {{ $listings->links('vendor.pagination.sakan') }}
@endsection
