@extends('layouts.app')

@section('content')
@include('partials.student-ui')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
.mp-layout{display:grid;grid-template-columns:340px 1fr;gap:14px;align-items:start}
#mp-map{height:600px;border-radius:14px;border:1px solid #e3e8e4;z-index:0}
.mp-side{max-height:600px;overflow:auto}
.mp-item{padding:10px 12px;border:1px solid #e3e8e4;border-radius:12px;margin-bottom:8px;cursor:pointer;background:#fff}
.mp-item:hover{border-color:#1f3d2b}
.mp-item b{display:block;font-size:14px}
.mp-item span{font-size:12px;color:#6b7280}
.mp-dist{float:right;font-weight:700;color:#1f3d2b;font-size:13px}
@media(max-width:850px){.mp-layout{grid-template-columns:1fr}.mp-side{max-height:260px}#mp-map{height:420px}}
</style>

<div class="su-wrap">
    <div class="su-head">
        <h1>Carte des logements</h1>
        <p>Voyez où se trouvent les logements et à quelle distance ils sont de votre établissement.</p>
    </div>

    <div class="su-card">
        <div class="su-form">
            <div>
                <label>Mon établissement</label>
                <select id="mp-est"><option value="">— Choisir —</option>
                    @foreach($establishments as $e)<option value="{{ $e['id'] }}">{{ $e['name'] }}</option>@endforeach
                </select>
            </div>
            <div>
                <label>Budget max (MAD/mois)</label>
                <input type="number" id="mp-price" min="0" step="100" placeholder="Ex : 2000">
            </div>
            <div>
                <label>Distance max (km)</label>
                <input type="number" id="mp-km" min="0" step="0.5" placeholder="Ex : 3">
            </div>
        </div>
        <div class="su-meta" id="mp-info" style="margin-top:10px"></div>
    </div>

    <div class="mp-layout">
        <div class="mp-side" id="mp-list"></div>
        <div id="mp-map"></div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    const LISTINGS = @json($listings);
    const ESTS = @json($establishments);
    const BASE = @json(url('/logements'));

    const map = L.map('mp-map').setView([31.79, -7.09], 6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const markers = L.layerGroup().addTo(map);
    let estMarker = null;
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    function km(a, b, c, d) {
        const r = Math.PI / 180, R = 6371;
        const x = Math.sin((c - a) * r / 2) ** 2 + Math.cos(a * r) * Math.cos(c * r) * Math.sin((d - b) * r / 2) ** 2;
        return 2 * R * Math.asin(Math.sqrt(x));
    }

    function render() {
        const est = ESTS.find(e => String(e.id) === document.getElementById('mp-est').value);
        const maxPrice = parseFloat(document.getElementById('mp-price').value);
        const maxKm = parseFloat(document.getElementById('mp-km').value);

        let rows = LISTINGS.map(l => ({ ...l, dist: est ? km(est.lat, est.lng, l.lat, l.lng) : null }));
        if (!isNaN(maxPrice)) rows = rows.filter(l => l.price <= maxPrice);
        if (est && !isNaN(maxKm)) rows = rows.filter(l => l.dist <= maxKm);
        rows.sort((a, b) => est ? a.dist - b.dist : a.price - b.price);

        markers.clearLayers();
        if (estMarker) { map.removeLayer(estMarker); estMarker = null; }
        const bounds = [];

        if (est) {
            estMarker = L.circleMarker([est.lat, est.lng], { radius: 10, color: '#b91c1c', fillColor: '#ef4444', fillOpacity: .9 })
                .bindPopup('<b>' + esc(est.name) + '</b>' + (est.approx ? '<br><small>Position approximative (centre-ville)</small>' : '')).addTo(map);
            bounds.push([est.lat, est.lng]);
        }

        const list = document.getElementById('mp-list');
        list.innerHTML = '';
        rows.forEach(l => {
            const m = L.marker([l.lat, l.lng]).addTo(markers);
            m.bindPopup('<b>' + esc(l.title) + '</b><br>' + esc(l.neighborhood || '') + ' ' + esc(l.city || '') +
                '<br>' + l.price.toLocaleString('fr-FR') + ' MAD/mois' +
                (l.dist !== null ? '<br>≈ ' + l.dist.toFixed(1) + ' km' : '') +
                (l.approx ? '<br><small>Position approximative</small>' : '') +
                '<br><a href="' + BASE + '/' + l.id + '">Voir l\'annonce</a>');
            bounds.push([l.lat, l.lng]);

            const el = document.createElement('div');
            el.className = 'mp-item';
            el.innerHTML = (l.dist !== null ? '<span class="mp-dist">' + l.dist.toFixed(1) + ' km</span>' : '') +
                '<b>' + esc(l.title) + '</b><span>' + esc(l.city || '') + ' · ' + l.price.toLocaleString('fr-FR') + ' MAD' +
                (l.approx ? ' · approx.' : '') + '</span>';
            el.onclick = () => { map.setView([l.lat, l.lng], 15); m.openPopup(); };
            list.appendChild(el);
        });

        if (!rows.length) list.innerHTML = '<div class="su-empty">Aucun logement ne correspond.</div>';
        if (bounds.length) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });

        const approx = rows.some(r => r.approx) || (est && est.approx);
        document.getElementById('mp-info').textContent = rows.length + ' logement(s) affiché(s)' +
            (approx ? ' — certaines positions sont approximatives (centre de la ville) : les distances sont indicatives.' : '.');
    }

    ['mp-est', 'mp-price', 'mp-km'].forEach(id => document.getElementById(id).addEventListener('input', render));
    render();
})();
</script>
@endsection
