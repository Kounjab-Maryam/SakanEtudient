{{-- resources/views/admin/statistics.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="adm-page st-page">
    <div class="st-head">
        <div>
            <h1 class="adm-h1">Statistiques et rapports</h1>
            <p class="adm-sub">Vue d'ensemble de l'activité de SakanÉtudiant.</p>
        </div>
        <div class="adm-inline">
            <a class="adm-btn adm-btn--ghost" href="{{ route('admin.export', 'users') }}">Exporter les utilisateurs (CSV)</a>
            <a class="adm-btn adm-btn--ghost" href="{{ route('admin.export', 'listings') }}">Exporter les annonces (CSV)</a>
        </div>
    </div>

    {{-- Chiffres clés --}}
    <div class="st-kpis">
        @foreach ($kpis as [$label, $value, $tone])
            <div class="st-kpi st-kpi--{{ $tone }}">
                <span>{{ $label }}</span>
                <strong>{{ number_format($value, 0, ',', ' ') }}</strong>
            </div>
        @endforeach
    </div>

    {{-- Graphiques --}}
    <div class="st-grid">
        <section class="st-card">
            <h3>Utilisateurs par rôle</h3>
            <div class="st-canvas"><canvas id="chRoles"></canvas></div>
        </section>

        <section class="st-card">
            <h3>Annonces par statut</h3>
            <div class="st-canvas"><canvas id="chStatus"></canvas></div>
        </section>

        <section class="st-card st-card--wide">
            <h3>Nouvelles inscriptions et annonces (6 derniers mois)</h3>
            <div class="st-canvas"><canvas id="chMonthly"></canvas></div>
        </section>

        <section class="st-card">
            <h3>Annonces par ville</h3>
            <div class="st-canvas"><canvas id="chCities"></canvas></div>
            @if (empty($charts['cities']['labels'])) <p class="st-empty">Pas de colonne « ville » trouvée dans les annonces.</p> @endif
        </section>

        <section class="st-card">
            <h3>Annonces par type de logement</h3>
            <div class="st-canvas"><canvas id="chTypes"></canvas></div>
            @if (empty($charts['types']['labels'])) <p class="st-empty">Pas de colonne « type » trouvée dans les annonces.</p> @endif
        </section>

        <section class="st-card st-card--wide">
            <h3>Activité sur la plateforme</h3>
            <div class="st-canvas"><canvas id="chActivity"></canvas></div>
        </section>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const D = @json($charts);
    const PALETTE = ['#1e3a2f', '#3f7f65', '#a8e0c9', '#e8a33d', '#4a86c5', '#c4584c', '#8a6fb0', '#7aa6a1'];

    if (typeof Chart === 'undefined') {
        document.querySelectorAll('.st-canvas').forEach(el => {
            el.innerHTML = '<p class="st-empty">Graphiques indisponibles : connexion internet requise pour charger Chart.js.</p>';
        });
    } else {
        Chart.defaults.font.family = "'Plus Jakarta Sans', 'Segoe UI', sans-serif";
        Chart.defaults.color = '#3d5448';

        const common = { responsive: true, maintainAspectRatio: false };
        const noGrid = { grid: { display: false } };
        const softGrid = { grid: { color: '#e8efe9' }, beginAtZero: true, ticks: { precision: 0 } };

        const doughnut = (id, data) => new Chart(document.getElementById(id), {
            type: 'doughnut',
            data: { labels: data.labels, datasets: [{ data: data.values, backgroundColor: PALETTE, borderWidth: 3, borderColor: '#fff' }] },
            options: { ...common, cutout: '62%', plugins: { legend: { position: 'bottom' } } },
        });

        const bars = (id, data, horizontal = false) => new Chart(document.getElementById(id), {
            type: 'bar',
            data: { labels: data.labels, datasets: [{ data: data.values, backgroundColor: PALETTE, borderRadius: 8, maxBarThickness: 46 }] },
            options: {
                ...common,
                indexAxis: horizontal ? 'y' : 'x',
                plugins: { legend: { display: false } },
                scales: horizontal ? { x: softGrid, y: noGrid } : { x: noGrid, y: softGrid },
            },
        });

        doughnut('chRoles', D.roles);
        doughnut('chStatus', D.status);
        bars('chCities', D.cities, true);
        bars('chTypes', D.types);
        bars('chActivity', D.activity);

        new Chart(document.getElementById('chMonthly'), {
            type: 'line',
            data: {
                labels: D.usersMonthly.labels,
                datasets: [
                    { label: 'Nouveaux utilisateurs', data: D.usersMonthly.values, borderColor: '#1e3a2f', backgroundColor: 'rgba(30,58,47,.12)', fill: true, tension: .35, pointRadius: 4 },
                    { label: 'Nouvelles annonces', data: D.listingsMonthly.values, borderColor: '#e8a33d', backgroundColor: 'rgba(232,163,61,.12)', fill: true, tension: .35, pointRadius: 4 },
                ],
            },
            options: { ...common, plugins: { legend: { position: 'bottom' } }, scales: { x: noGrid, y: softGrid } },
        });
    }
</script>
@endsection
