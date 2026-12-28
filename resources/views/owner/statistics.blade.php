{{-- resources/views/owner/statistics.blade.php --}}
@extends('layouts.app')

@section('content')
<style>
    .ow-page { max-width: 1180px; padding: 8px 4px 48px; }
    .ow-h1 { margin: 0 0 4px; font-size: 32px; color: #1e3a2f; }
    .ow-sub { margin: 0 0 24px; color: #5c7468; }

    .ow-hero { display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap;
        padding: 28px 32px; margin-bottom: 22px; border-radius: 28px; color: #fff;
        background: linear-gradient(135deg, #1e3a2f 0%, #2f6650 100%); }
    .ow-hero small { display: inline-block; padding: 4px 12px; border-radius: 999px; background: #a8e0c9; color: #1e3a2f; font-weight: 700; font-size: 12px; letter-spacing: .04em; }
    .ow-hero h2 { margin: 12px 0 6px; font-size: 26px; }
    .ow-hero p { margin: 0; color: #cfe3d9; }
    .ow-hero .ow-score { text-align: center; padding: 14px 26px; border-radius: 20px; background: rgba(255,255,255,.12); }
    .ow-hero .ow-score strong { display: block; font-size: 40px; line-height: 1; }
    .ow-hero .ow-score span { font-size: 13px; color: #cfe3d9; }

    .ow-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; margin-bottom: 24px; }
    .ow-kpi { padding: 20px 22px; border-radius: 22px; background: #fff; border: 1px solid #e2ebe6; color: #1e3a2f; display: flex; flex-direction: column; gap: 10px; }
    .ow-kpi span { font-size: 14px; }
    .ow-kpi strong { font-size: 38px; line-height: 1; }
    .ow-kpi--dark  { background: #1e3a2f; border-color: #1e3a2f; color: #fff; }
    .ow-kpi--green { background: #3f7f65; border-color: #3f7f65; color: #fff; }

    .ow-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; margin-bottom: 18px; }
    .ow-card { background: #fff; border: 1px solid #e2ebe6; border-radius: 22px; padding: 20px 22px; }
    .ow-card--wide { grid-column: 1 / -1; }
    .ow-card h3 { margin: 0 0 14px; font-size: 17px; color: #1e3a2f; }
    .ow-canvas { position: relative; height: 280px; }
    .ow-empty { padding: 28px; text-align: center; color: #6b8176; }

    .ow-list { list-style: none; margin: 0; padding: 0; }
    .ow-list li { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; padding: 16px 0; border-bottom: 1px solid #eef2ef; }
    .ow-list li:last-child { border-bottom: 0; }
    .ow-list b { display: block; color: #1e3a2f; font-size: 16px; }
    .ow-list small { color: #6b8176; }
    .ow-chips { display: flex; gap: 8px; flex-wrap: wrap; }
    .ow-chip { padding: 5px 12px; border-radius: 999px; background: #eef6f1; color: #1e3a2f; font-size: 13px; }
    .ow-chip strong { margin-right: 4px; }

    @media (max-width: 800px) { .ow-grid { grid-template-columns: 1fr; } }
</style>

<div class="ow-page">
    <h1 class="ow-h1">Statistiques</h1>
    <p class="ow-sub">Suivez l'intérêt que suscitent vos annonces.</p>

    @if ($top)
        <div class="ow-hero">
            <div>
                <small>ANNONCE LA PLUS PERFORMANTE</small>
                <h2>{{ $top['title'] }}</h2>
                <p>
                    {{ $top['favorites'] }} favori(s) · {{ $top['conversations'] }} conversation(s) · {{ $top['requests'] }} demande(s) de visite
                </p>
            </div>
            <div class="ow-score">
                <strong>{{ $top['score'] }}</strong>
                <span>points d'intérêt</span>
            </div>
        </div>
    @endif

    <div class="ow-kpis">
        <div class="ow-kpi ow-kpi--dark"><span>Annonces</span><strong>{{ $totals['listings'] }}</strong></div>
        <div class="ow-kpi ow-kpi--green"><span>Approuvées</span><strong>{{ $status['approved'] }}</strong></div>
        <div class="ow-kpi"><span>En attente</span><strong>{{ $status['pending'] }}</strong></div>
        <div class="ow-kpi"><span>Refusées</span><strong>{{ $status['rejected'] }}</strong></div>
        <div class="ow-kpi"><span>Favoris reçus</span><strong>{{ $totals['favorites'] }}</strong></div>
        <div class="ow-kpi"><span>Conversations</span><strong>{{ $totals['conversations'] }}</strong></div>
        <div class="ow-kpi"><span>Demandes de visite</span><strong>{{ $totals['requests'] }}</strong></div>
    </div>

    @if ($rows->isEmpty())
        <div class="ow-card ow-empty">Vous n'avez pas encore d'annonce. Publiez-en une pour voir vos statistiques.</div>
    @else
        <div class="ow-grid">
            <section class="ow-card">
                <h3>Mes annonces par statut</h3>
                <div class="ow-canvas"><canvas id="owStatus"></canvas></div>
            </section>

            <section class="ow-card">
                <h3>Activité des 6 derniers mois</h3>
                <div class="ow-canvas"><canvas id="owMonthly"></canvas></div>
            </section>

            <section class="ow-card ow-card--wide">
                <h3>Performance de chaque annonce</h3>
                <div class="ow-canvas" style="height: {{ max(260, $rows->count() * 70) }}px"><canvas id="owPerListing"></canvas></div>
            </section>
        </div>

        <section class="ow-card">
            <h3>Détail par annonce</h3>
            <ul class="ow-list">
                @foreach ($rows as $r)
                    <li>
                        <div>
                            <b>{{ $r['title'] }}</b>
                            <small>
                                {{ $r['city'] }}@if ($r['city'] && $r['price']) · @endif
                                @if ($r['price']) {{ number_format((float) $r['price'], 0, ',', ' ') }} MAD / mois @endif
                            </small>
                        </div>
                        <div class="ow-chips">
                            <span class="ow-chip"><strong>{{ $r['favorites'] }}</strong>favoris</span>
                            <span class="ow-chip"><strong>{{ $r['conversations'] }}</strong>conversations</span>
                            <span class="ow-chip"><strong>{{ $r['requests'] }}</strong>demandes</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>

@if ($rows->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const D = @json($charts);

    if (typeof Chart === 'undefined') {
        document.querySelectorAll('.ow-canvas').forEach(el => {
            el.innerHTML = '<p class="ow-empty">Graphiques indisponibles : connexion internet requise.</p>';
        });
    } else {
        Chart.defaults.font.family = "'Plus Jakarta Sans', 'Segoe UI', sans-serif";
        Chart.defaults.color = '#3d5448';

        const common = { responsive: true, maintainAspectRatio: false };
        const grid = { grid: { color: '#e8efe9' }, beginAtZero: true, ticks: { precision: 0 } };
        const noGrid = { grid: { display: false } };

        new Chart(document.getElementById('owStatus'), {
            type: 'doughnut',
            data: { labels: D.status.labels, datasets: [{ data: D.status.values, backgroundColor: ['#3f7f65', '#e8a33d', '#c4584c'], borderWidth: 3, borderColor: '#fff' }] },
            options: { ...common, cutout: '62%', plugins: { legend: { position: 'bottom' } } },
        });

        new Chart(document.getElementById('owMonthly'), {
            type: 'line',
            data: {
                labels: D.conversationsMonthly.labels,
                datasets: [
                    { label: 'Conversations', data: D.conversationsMonthly.values, borderColor: '#1e3a2f', backgroundColor: 'rgba(30,58,47,.12)', fill: true, tension: .35, pointRadius: 4 },
                    { label: 'Demandes de visite', data: D.requestsMonthly.values, borderColor: '#e8a33d', backgroundColor: 'rgba(232,163,61,.12)', fill: true, tension: .35, pointRadius: 4 },
                ],
            },
            options: { ...common, plugins: { legend: { position: 'bottom' } }, scales: { x: noGrid, y: grid } },
        });

        new Chart(document.getElementById('owPerListing'), {
            type: 'bar',
            data: {
                labels: D.perListing.labels,
                datasets: [
                    { label: 'Favoris', data: D.perListing.favorites, backgroundColor: '#a8e0c9', borderRadius: 6 },
                    { label: 'Conversations', data: D.perListing.conversations, backgroundColor: '#3f7f65', borderRadius: 6 },
                    { label: 'Demandes de visite', data: D.perListing.requests, backgroundColor: '#1e3a2f', borderRadius: 6 },
                ],
            },
            options: { ...common, indexAxis: 'y', plugins: { legend: { position: 'bottom' } }, scales: { x: grid, y: noGrid } },
        });
    }
</script>
@endif
@endsection
