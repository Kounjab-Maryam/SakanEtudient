{{-- resources/views/admin/stats.blade.php --}}
@extends('layouts.app')

@section('title', 'Statistiques')

@section('content')
    @php
        $roles = ['student' => 'Étudiant', 'owner' => 'Propriétaire', 'admin' => 'Administrateur'];
        $typeLabels = ['chambre' => 'Chambre', 'studio' => 'Studio', 'appartement' => 'Appartement', 'colocation' => 'Colocation'];
        $maxCity = max(1, (int) $byCity->max('total'));
    @endphp

    <h1 class="section-title" style="margin-top:0">Statistiques</h1>

    <dl class="tiles stats-tiles">
        @foreach ($totals as $label => $value)
            <div class="tile">
                <dt>{{ $label }}</dt>
                <dd>{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="split" style="margin-top:1.5rem">
        <section class="panel">
            <h2 class="panel-title">Annonces approuvées par ville</h2>

            @forelse ($byCity as $c)
                <div class="bar-row">
                    <div class="bar-label">
                        <strong>{{ $c->city }}</strong>
                        <span class="muted">{{ $c->total }} annonce{{ $c->total > 1 ? 's' : '' }} · prix moyen {{ number_format($c->avg_price, 0, ',', ' ') }} MAD</span>
                    </div>
                    <div class="bar"><span style="width: {{ round($c->total / $maxCity * 100) }}%"></span></div>
                </div>
            @empty
                <p class="empty">Pas encore d'annonce approuvée.</p>
            @endforelse
        </section>

        <aside class="panel">
            <h2 class="panel-title">Par type de logement</h2>
            @forelse ($byType as $t)
                <div class="row">
                    <div class="row-main"><h3>{{ $typeLabels[$t->type] ?? ucfirst($t->type) }}</h3></div>
                    <div class="row-side">
                        <strong>{{ $t->total }}</strong>
                        <span class="muted">{{ number_format($t->avg_price, 0, ',', ' ') }} MAD en moyenne</span>
                    </div>
                </div>
            @empty
                <p class="empty">Aucune donnée.</p>
            @endforelse
        </aside>
    </div>

    <div class="split" style="margin-top:1.5rem">
        <section class="panel">
            <h2 class="panel-title">Établissements les plus demandés</h2>
            @forelse ($topEstablishments as $e)
                <div class="row">
                    <div class="row-main"><h3>{{ $e->name }}</h3></div>
                    <div class="row-side"><strong>{{ $e->total }}</strong> <span class="muted">annonce{{ $e->total > 1 ? 's' : '' }}</span></div>
                </div>
            @empty
                <p class="empty">Aucune donnée.</p>
            @endforelse
        </section>

        <aside class="panel">
            <h2 class="panel-title">Dernières inscriptions</h2>
            @foreach ($recentUsers as $u)
                <div class="row">
                    <div class="row-main">
                        <h3>{{ $u->name }}</h3>
                        <p>{{ $u->email }}</p>
                    </div>
                    <div class="row-side">
                        <span class="status">{{ $roles[$u->role] ?? $u->role }}</span>
                        <span class="muted">{{ \Carbon\Carbon::parse($u->created_at)->format('d/m/Y') }}</span>
                    </div>
                </div>
            @endforeach
        </aside>
    </div>
@endsection
