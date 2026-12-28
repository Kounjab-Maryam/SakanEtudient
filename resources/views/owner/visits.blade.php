@extends('layouts.app')

@section('content')
@include('partials.student-ui')
@php $labels = ['pending'=>'En attente','accepted'=>'Confirmée','rejected'=>'Refusée','cancelled'=>'Annulée']; @endphp

<div class="su-wrap">
    <div class="su-head">
        <h1>Visites programmées</h1>
        <p>Les étudiants qui souhaitent visiter vos logements. Confirmez ou refusez chaque créneau.</p>
    </div>

    @if(session('success'))<div class="su-ok">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="su-err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    <div class="su-tabs">
        @foreach(['pending'=>'En attente','accepted'=>'Confirmées','rejected'=>'Refusées','all'=>'Toutes'] as $k=>$v)
            <a class="su-tab {{ $tab===$k?'active':'' }}" href="{{ route('owner.visits.index',['tab'=>$k]) }}">{{ $v }} <b>{{ $counts[$k] }}</b></a>
        @endforeach
    </div>

    @forelse($visits as $v)
        <div class="su-card">
            <div class="su-top">
                <div>
                    <div class="su-title">{{ $v->student_name }} · {{ $v->listing_title }}</div>
                    <div class="su-meta">
                        {{ \Illuminate\Support\Carbon::parse($v->visit_date)->format('d/m/Y') }} à {{ $v->visit_time }}
                        · {{ $v->student_email }}@if($v->student_phone) · {{ $v->student_phone }}@endif
                    </div>
                </div>
                <span class="su-badge {{ $v->status }}">{{ $labels[$v->status] ?? $v->status }}</span>
            </div>
            @if($v->message)<div class="su-text">{{ $v->message }}</div>@endif
            @if($v->owner_note)<div class="su-note"><b>Votre réponse :</b> {{ $v->owner_note }}</div>@endif

            @if($v->status === 'pending')
                <form method="POST" action="{{ route('owner.visits.update', $v->id) }}" class="su-actions">
                    @csrf @method('PATCH')
                    <input class="su-input" style="max-width:320px" type="text" name="owner_note" maxlength="500" placeholder="Note pour l'étudiant (facultatif)">
                    <button class="su-small su-green" name="status" value="accepted">Confirmer</button>
                    <button class="su-small su-red" name="status" value="rejected">Refuser</button>
                </form>
            @endif
        </div>
    @empty
        <div class="su-empty">Aucune visite dans cette catégorie.</div>
    @endforelse

    {{ $visits->links() }}
</div>
@endsection
