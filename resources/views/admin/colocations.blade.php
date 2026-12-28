@extends('layouts.app')

@section('content')
<style>
.co-wrap{max-width:1100px}
.co-head h1{margin:0 0 4px;font-size:26px}
.co-head p{margin:0 0 18px;color:#6b7280}
.co-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px}
.co-tab{padding:9px 16px;border-radius:999px;background:#f1f5f2;color:#1f3d2b;text-decoration:none;font-weight:600;font-size:14px}
.co-tab.active{background:#1f3d2b;color:#fff}
.co-tab b{margin-left:6px;background:#fff;color:#1f3d2b;border-radius:999px;padding:1px 8px;font-size:12px}
.co-filter{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px}
.co-filter input,.co-filter select{padding:9px 12px;border:1px solid #d6ddd8;border-radius:10px;font-size:14px}
.co-btn{padding:9px 16px;border:0;border-radius:10px;background:#1f3d2b;color:#fff;font-weight:600;cursor:pointer}
.co-card{background:#fff;border:1px solid #e3e8e4;border-radius:14px;padding:16px 18px;margin-bottom:12px}
.co-top{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}
.co-title{font-weight:700;font-size:16px}
.co-meta{color:#6b7280;font-size:13px;margin-top:2px}
.co-text{margin:10px 0;color:#374151;font-size:14px;white-space:pre-line}
.co-badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:700;background:#eef2ef;color:#1f3d2b}
.co-badge.pending,.co-badge.open{background:#fff4e0;color:#b45309}
.co-badge.approved,.co-badge.accepted,.co-badge.closed,.co-badge.resolved{background:#e3f4e8;color:#1b7a3d}
.co-badge.rejected,.co-badge.refused{background:#fde8e8;color:#b91c1c}
.co-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.co-actions form{margin:0}
.co-ok{background:#e3f4e8;color:#1b7a3d;padding:10px 14px;border-radius:10px;margin-bottom:14px}
.co-empty{background:#f8faf8;border:1px dashed #cfd8d2;border-radius:14px;padding:30px;text-align:center;color:#6b7280}
.co-small{padding:6px 12px;font-size:13px;border-radius:8px;border:0;cursor:pointer;font-weight:600}
.co-green{background:#e3f4e8;color:#1b7a3d}.co-red{background:#fde8e8;color:#b91c1c}
</style>

<div class="co-wrap">
    <div class="co-head">
        <h1>Gestion des colocations</h1>
        <p>Suivi des annonces et demandes de logement partagé, et des signalements qui les concernent.</p>
    </div>

    @if(session('success'))<div class="co-ok">{{ session('success') }}</div>@endif

    <div class="co-tabs">
        <a class="co-tab {{ $tab==='posts'?'active':'' }}" href="{{ route('admin.colocations.index',['tab'=>'posts']) }}">Annonces <b>{{ $counts['posts'] }}</b></a>
        <a class="co-tab {{ $tab==='requests'?'active':'' }}" href="{{ route('admin.colocations.index',['tab'=>'requests']) }}">Demandes <b>{{ $counts['requests'] }}</b></a>
        <a class="co-tab {{ $tab==='reports'?'active':'' }}" href="{{ route('admin.colocations.index',['tab'=>'reports']) }}">Signalements <b>{{ $counts['reports'] }}</b></a>
    </div>

    <form class="co-filter" method="GET">
        <input type="hidden" name="tab" value="{{ $tab }}">
        @if($tab==='posts')<input type="text" name="q" value="{{ $q }}" placeholder="Rechercher (titre, ville…)">@endif
        @if($statusCol)
            <select name="status">
                <option value="">Tous les statuts</option>
                @foreach(['pending'=>'En attente','approved'=>'Approuvé','accepted'=>'Accepté','rejected'=>'Refusé','open'=>'Ouvert','closed'=>'Clôturé'] as $k=>$v)
                    <option value="{{ $k }}" {{ $status===$k?'selected':'' }}>{{ $v }}</option>
                @endforeach
            </select>
        @endif
        <button class="co-btn" type="submit">Filtrer</button>
    </form>

    @if(!$rows)
        <div class="co-empty">
            @if($tab==='posts' && !$postsTable) Aucune table d'annonces de colocation trouvée (cherché : roommate_posts, colocations…).
            @elseif($tab==='requests' && !$reqTable) Aucune table de demandes de colocation trouvée.
            @elseif($tab==='reports' && !$repCol) La table « reports » n'a pas de colonne liée à une colocation (roommate_post_id ou colocation_id).
            @else Rien à afficher. @endif
        </div>
    @elseif($rows->count() === 0)
        <div class="co-empty">Aucun résultat.</div>
    @else
        @foreach($rows as $r)
            @php
                $title = data_get($r,'title') ?? data_get($r,'subject') ?? data_get($r,'reason') ?? ('#'.$r->id);
                $text  = data_get($r,'description') ?? data_get($r,'message') ?? data_get($r,'details');
                $city  = data_get($r,'city');
                $budget= data_get($r,'budget') ?? data_get($r,'price') ?? data_get($r,'rent');
                $st    = data_get($r,'status');
            @endphp
            <div class="co-card">
                <div class="co-top">
                    <div>
                        <div class="co-title">{{ $title }}</div>
                        <div class="co-meta">
                            Par {{ $r->author_name ?? 'Utilisateur' }}
                            @if(!empty($r->author_email)) ({{ $r->author_email }}) @endif
                            @if($city) · {{ $city }} @endif
                            @if($budget) · {{ number_format((float)$budget,0,',',' ') }} MAD @endif
                            @if(!empty($r->created_at)) · {{ \Illuminate\Support\Carbon::parse($r->created_at)->format('d/m/Y') }} @endif
                        </div>
                    </div>
                    @if($st)<div><span class="co-badge {{ $st }}">{{ $st }}</span></div>@endif
                </div>

                @if($text)<div class="co-text">{{ \Illuminate\Support\Str::limit($text, 300) }}</div>@endif

                <div class="co-actions">
                    @if($tab==='posts')
                        @if($statusCol)
                            <form method="POST" action="{{ route('admin.colocations.posts.update',$r->id) }}">@csrf @method('PATCH')
                                <input type="hidden" name="status" value="approved"><button class="co-small co-green">Approuver</button></form>
                            <form method="POST" action="{{ route('admin.colocations.posts.update',$r->id) }}">@csrf @method('PATCH')
                                <input type="hidden" name="status" value="rejected"><button class="co-small co-red">Refuser</button></form>
                        @endif
                        <form method="POST" action="{{ route('admin.colocations.posts.destroy',$r->id) }}" onsubmit="return confirm('Supprimer cette annonce de colocation ?')">@csrf @method('DELETE')
                            <button class="co-small co-red">Supprimer</button></form>
                    @elseif($tab==='requests' && $statusCol)
                        <form method="POST" action="{{ route('admin.colocations.requests.update',$r->id) }}">@csrf @method('PATCH')
                            <input type="hidden" name="status" value="accepted"><button class="co-small co-green">Accepter</button></form>
                        <form method="POST" action="{{ route('admin.colocations.requests.update',$r->id) }}">@csrf @method('PATCH')
                            <input type="hidden" name="status" value="rejected"><button class="co-small co-red">Refuser</button></form>
                    @elseif($tab==='reports' && Route::has('admin.reports.index'))
                        <a class="co-small co-green" style="text-decoration:none" href="{{ route('admin.reports.index') }}">Traiter dans Signalements</a>
                    @endif
                </div>
            </div>
        @endforeach
        {{ $rows->links() }}
    @endif
</div>
@endsection
