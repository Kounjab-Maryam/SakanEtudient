{{-- resources/views/owner/reports.blade.php --}}
@extends('layouts.app')

@section('content')
@include('partials.owner-ui')
<div class="ou-page" style="max-width:1180px">
    <div class="ou-row" style="align-items:center">
        <div>
            <h1 class="ou-h1">Rapports et revenus</h1>
            <p class="ou-sub">Revenus calculés à partir de vos réservations acceptées (loyer au prorata des jours).</p>
        </div>
        @if ($allCount)
            <a class="ou-btn ou-btn--ghost" href="{{ route('owner.reports.export') }}">Exporter en CSV</a>
        @endif
    </div>

    @php $fmt = fn ($n) => number_format($n, 0, ',', ' ') . ' MAD'; @endphp

    <div class="ou-kpis">
        <div class="ou-kpi ou-kpi--dark"><span>Revenu du mois en cours</span><strong>{{ $fmt($kpis['month']) }}</strong></div>
        <div class="ou-kpi ou-kpi--green"><span>Déjà encaissé</span><strong>{{ $fmt($kpis['received']) }}</strong></div>
        <div class="ou-kpi"><span>À venir</span><strong>{{ $fmt($kpis['upcoming']) }}</strong></div>
        <div class="ou-kpi"><span>Revenu total estimé</span><strong>{{ $fmt($kpis['total']) }}</strong></div>
        <div class="ou-kpi"><span>Réservations acceptées</span><strong>{{ $kpis['accepted'] }}</strong></div>
        <div class="ou-kpi"><span>Taux d'occupation (30 j)</span><strong>{{ $kpis['occupancy'] }} %</strong></div>
    </div>

    @if ($allCount === 0)
        <div class="ou-empty">Aucune réservation pour le moment. Vos revenus apparaîtront ici dès qu'une réservation sera acceptée.</div>
    @else
        <div class="ou-grid2">
            <section class="ou-card ou-wide">
                <h3>Revenus par mois</h3>
                <div class="ou-canvas"><canvas id="rpMonthly"></canvas></div>
            </section>
            <section class="ou-card">
                <h3>Revenus par annonce</h3>
                <div class="ou-canvas"><canvas id="rpListing"></canvas></div>
            </section>
            <section class="ou-card">
                <h3>Réservations par statut</h3>
                <div class="ou-canvas"><canvas id="rpStatus"></canvas></div>
            </section>
        </div>

        <section class="ou-card">
            <h3>Réservations acceptées</h3>
            @if (count($rows))
                <div class="ou-table-wrap">
                    <table class="ou-table">
                        <thead><tr><th>Annonce</th><th>Étudiant</th><th>Arrivée</th><th>Départ</th><th>Loyer / mois</th><th>Total</th><th>État</th></tr></thead>
                        <tbody>
                        @foreach ($rows as $r)
                            <tr>
                                <td>{{ $r['listing'] }}</td><td>{{ $r['student'] }}</td><td>{{ $r['start'] }}</td><td>{{ $r['end'] }}</td>
                                <td>{{ $fmt($r['price']) }}</td><td><b>{{ $fmt($r['total']) }}</b></td><td>{{ $r['state'] }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="ou-meta">Aucune réservation acceptée pour l'instant.</div>
            @endif
        </section>
    @endif
</div>

@if ($allCount)
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const D = @json($charts);

    if (typeof Chart === 'undefined') {
        document.querySelectorAll('.ou-canvas').forEach(el => {
            el.innerHTML = '<p class="ou-meta" style="text-align:center">Graphiques indisponibles : connexion internet requise.</p>';
        });
    } else {
        Chart.defaults.font.family = "'Plus Jakarta Sans', 'Segoe UI', sans-serif";
        Chart.defaults.color = '#3d5448';
        const common = { responsive: true, maintainAspectRatio: false };
        const money = v => new Intl.NumberFormat('fr-FR').format(v) + ' MAD';
        const grid = { grid: { color: '#e8efe9' }, beginAtZero: true, ticks: { callback: v => new Intl.NumberFormat('fr-FR').format(v) } };
        const noGrid = { grid: { display: false } };
        const tip = { callbacks: { label: c => ' ' + money(c.parsed.y ?? c.parsed.x) } };

        new Chart(document.getElementById('rpMonthly'), {
            type: 'bar',
            data: { labels: D.monthly.labels, datasets: [{
                data: D.monthly.values,
                backgroundColor: D.monthly.future.map(f => f ? '#a8e0c9' : '#1e3a2f'),
                borderRadius: 8, maxBarThickness: 48 }] },
            options: { ...common, plugins: { legend: { display: false }, tooltip: tip }, scales: { x: noGrid, y: grid } },
        });

        new Chart(document.getElementById('rpListing'), {
            type: 'bar',
            data: { labels: D.perListing.labels, datasets: [{ data: D.perListing.values, backgroundColor: '#3f7f65', borderRadius: 8, maxBarThickness: 36 }] },
            options: { ...common, indexAxis: 'y', plugins: { legend: { display: false }, tooltip: tip }, scales: { x: grid, y: noGrid } },
        });

        new Chart(document.getElementById('rpStatus'), {
            type: 'doughnut',
            data: { labels: D.status.labels, datasets: [{ data: D.status.values, backgroundColor: ['#3f7f65', '#e8a33d', '#c4584c', '#9aa8a0'], borderWidth: 3, borderColor: '#fff' }] },
            options: { ...common, cutout: '62%', plugins: { legend: { position: 'bottom' } } },
        });
    }
</script>
@endif
@endsection
