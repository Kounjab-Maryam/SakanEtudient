@extends('layouts.app')

@section('content')
@include('partials.student-ui')
@php $labels = ['pending'=>'En attente','accepted'=>'Acceptée','rejected'=>'Refusée','cancelled'=>'Annulée']; @endphp
<style>
.av-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px}
.av-stat{background:#fff;border:1px solid #e3e8e4;border-radius:14px;padding:14px 16px}
.av-stat small{display:block;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:.05em}
.av-stat b{font-size:26px;color:#1f3d2b}
.av-filter{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px}
.av-filter input,.av-filter select{padding:9px 12px;border:1px solid #d6ddd8;border-radius:10px;font-size:14px}
.av-table{width:100%;border-collapse:collapse;background:#fff;border:1px solid #e3e8e4;border-radius:14px;overflow:hidden}
.av-table th{background:#f4f8f5;text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#6b7280;padding:10px 14px}
.av-table td{padding:12px 14px;border-top:1px solid #eef2ef;font-size:14px;vertical-align:top}
.av-wrapx{overflow-x:auto}
</style>

<div class="su-wrap">
    <div class="su-head">
        <h1>Suivi des visites</h1>
        <p>Vue d'ensemble des visites demandées par les étudiants. L'administration suit les chiffres et n'intervient qu'en cas de problème ou de signalement.</p>
    </div>

    @if(session('success'))<div class="su-ok">{{ session('success') }}</div>@endif

    <div class="av-stats">
        <div class="av-stat"><small>Demandes</small><b>{{ $stats['total'] }}</b></div>
        <div class="av-stat"><small>En attente</small><b>{{ $stats['pending'] }}</b></div>
        <div class="av-stat"><small>Acceptées</small><b>{{ $stats['accepted'] }}</b></div>
        <div class="av-stat"><small>Refusées</small><b>{{ $stats['rejected'] }}</b></div>
        <div class="av-stat"><small>Annulées</small><b>{{ $stats['cancelled'] }}</b></div>
        <div class="av-stat"><small>À venir (confirmées)</small><b>{{ $stats['upcoming'] }}</b></div>
        <div class="av-stat"><small>Taux d'acceptation</small><b>{{ $stats['rate'] !== null ? $stats['rate'].'%' : '—' }}</b></div>
    </div>

    <form class="av-filter" method="GET">
        <input type="text" name="q" value="{{ $q }}" placeholder="Rechercher (logement, étudiant, propriétaire, ville)">
        <select name="status">
            <option value="">Tous les statuts</option>
            @foreach($labels as $k=>$v)<option value="{{ $k }}" {{ $status===$k?'selected':'' }}>{{ $v }}</option>@endforeach
        </select>
        <select name="when">
            <option value="">Toutes les dates</option>
            <option value="upcoming" {{ $when==='upcoming'?'selected':'' }}>À venir</option>
            <option value="past" {{ $when==='past'?'selected':'' }}>Passées</option>
        </select>
        <button class="su-btn" type="submit">Filtrer</button>
    </form>

    @if($visits->count())
        <div class="av-wrapx">
        <table class="av-table">
            <thead><tr><th>Logement</th><th>Étudiant</th><th>Propriétaire</th><th>Date</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            @foreach($visits as $v)
                <tr>
                    <td><b>{{ $v->listing_title }}</b><div class="su-meta">{{ $v->listing_city }}</div></td>
                    <td>{{ $v->student_name }}<div class="su-meta">{{ $v->student_email }}</div></td>
                    <td>{{ $v->owner_name ?? '—' }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($v->visit_date)->format('d/m/Y') }}<div class="su-meta">{{ $v->visit_time }}</div></td>
                    <td><span class="su-badge {{ $v->status }}">{{ $labels[$v->status] ?? $v->status }}</span></td>
                    <td>
                        @if(in_array($v->status, ['pending','accepted']))
                            <form method="POST" action="{{ route('admin.visits.cancel', $v->id) }}" onsubmit="return confirm('Annuler cette visite ?')">
                                @csrf @method('PATCH')
                                <button class="su-small su-red">Annuler</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        <div style="margin-top:14px">{{ $visits->links() }}</div>
    @else
        <div class="su-empty">Aucune visite ne correspond.</div>
    @endif
</div>
@endsection
