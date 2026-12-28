@extends('layouts.app')

@section('content')
@include('partials.student-ui')

<div class="su-wrap">
    <div class="su-head">
        <h1>Mes avis</h1>
        <p>Les avis que vous avez publiés. Un avis reste modifiable {{ $editDays }} jours, tant que le propriétaire n'a pas répondu. Vous pouvez le supprimer à tout moment.</p>
    </div>

    @if(session('success'))<div class="su-ok">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="su-err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    @forelse($reviews as $r)
        <div class="su-card">
            <div class="su-top">
                <div>
                    <div class="su-title"><a href="{{ route('listings.show', $r->listing_id) }}">{{ $r->listing_title }}</a></div>
                    <div class="su-meta">{{ $r->listing_city }} · publié le {{ \Illuminate\Support\Carbon::parse($r->created_at)->format('d/m/Y') }}</div>
                </div>
                <div class="su-stars">{{ str_repeat('★', (int)$r->rating) }}{{ str_repeat('☆', 5 - (int)$r->rating) }}</div>
            </div>

            @if($r->comment)<div class="su-text">{{ $r->comment }}</div>@endif
            @if($r->owner_reply)<div class="su-note"><b>Réponse du propriétaire :</b> {{ $r->owner_reply }}</div>@endif

            <div class="su-actions">
                @if($r->editable)
                    <details class="su-edit">
                        <summary class="su-small su-gray">Modifier</summary>
                        <form method="POST" action="{{ route('student.reviews.update', $r->id) }}" class="su-form" style="margin-top:10px">
                            @csrf @method('PATCH')
                            <div>
                                <label>Note</label>
                                <select name="rating">
                                    @for($i=5;$i>=1;$i--)<option value="{{ $i }}" {{ (int)$r->rating===$i?'selected':'' }}>{{ $i }} / 5</option>@endfor
                                </select>
                            </div>
                            <div class="full">
                                <label>Commentaire</label>
                                <textarea name="comment" rows="3" maxlength="1000">{{ $r->comment }}</textarea>
                            </div>
                            <div><button class="su-btn" type="submit">Enregistrer</button></div>
                        </form>
                    </details>
                @else
                    <span class="su-meta">Non modifiable ({{ $r->owner_reply ? 'le propriétaire a répondu' : 'délai de '.$editDays.' jours dépassé' }}).</span>
                @endif
                <form method="POST" action="{{ route('student.reviews.destroy', $r->id) }}" onsubmit="return confirm('Supprimer cet avis ?')">
                    @csrf @method('DELETE')
                    <button class="su-small su-red">Supprimer</button>
                </form>
            </div>
        </div>
    @empty
        <div class="su-empty">
            Vous n'avez publié aucun avis.<br>
            Ouvrez un logement et laissez votre avis depuis sa page.
        </div>
    @endforelse
</div>
@endsection
