{{-- resources/views/owner/stats.blade.php --}}
@extends('layouts.app')

@section('title', 'Statistiques')

@section('content')
    <h1 class="section-title" style="margin-top:0">Statistiques</h1>

    {{-- Les 4 cartes de résumé --}}
    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 1.5rem;">
        @foreach ($totals as $label => $value)
            <div class="stat-card" style="background: #fff; padding: 1.5rem; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <span style="display: block; color: #64748b; font-size: 0.9rem; margin-bottom: 0.5rem;">{{ $label }}</span>
                <strong style="font-size: 2rem; color: #1e293b;">{{ $value }}</strong>
            </div>
        @endforeach
    </div>

    {{-- Détail par annonce --}}
    <section class="panel" style="margin-top: 2rem;">
        <h2 style="margin-bottom: 1.5rem; font-size: 1.25rem;">Détail par annonce</h2>

        @forelse ($rows as $listing)
            <div style="padding: 1rem 0; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h3 style="margin: 0; font-size: 1.1rem; color: #1e293b;">{{ $listing->title }}</h3>
                    <p style="margin: 0.25rem 0 0 0; color: #64748b; font-size: 0.9rem;">
                        {{ $listing->neighborhood }}, {{ $listing->city }} · {{ number_format($listing->price, 0, ',', ' ') }} MAD / mois
                    </p>
                </div>
                <div style="text-align: right; display: flex; gap: 1.5rem; font-size: 0.9rem; color: #64748b;">
                    <span><strong>{{ $listing->favorites_count }}</strong> favoris</span>
                    <span><strong>{{ $listing->conversations_count }}</strong> conversations</span>
                    <span><strong>{{ $listing->requests_count }}</strong> demandes</span>
                </div>
            </div>
        @empty
            <p class="empty">Vous n'avez pas encore d'annonces.</p>
        @endforelse
    </section>
@endsection
