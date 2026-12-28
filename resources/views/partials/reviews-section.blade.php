{{-- Avis d'un logement. Usage : @include('partials.reviews-section', ['listingId' => (int) request()->route('id')]) --}}
@include('partials.student-ui')
@php
    $lid = (int) $listingId;
    $reviews = \Illuminate\Support\Facades\DB::table('reviews as r')
        ->join('users as u', 'u.id', '=', 'r.student_id')
        ->where('r.listing_id', $lid)
        ->select('r.*', 'u.name as student_name')
        ->orderByDesc('r.created_at')->get();
    $avg = $reviews->count() ? round($reviews->avg('rating'), 1) : null;
    $me = auth()->user();
    $isStudent = $me && $me->role === 'student';
    $mine = $isStudent ? $reviews->firstWhere('student_id', $me->id) : null;
    $locked = $mine && (! empty($mine->owner_reply)
        || \Illuminate\Support\Carbon::parse($mine->created_at)->lt(now()->subDays(30)));
    $short = function ($name) {
        $p = preg_split('/\s+/', trim((string) $name));
        return ($p[0] ?? 'Étudiant') . (isset($p[1]) ? ' ' . mb_substr($p[1], 0, 1) . '.' : '');
    };
@endphp

<style>
.rv-stars{display:inline-flex;flex-direction:row-reverse;gap:4px}
.rv-stars input{display:none}
.rv-stars label{font-size:30px;color:#d1d5db;cursor:pointer;line-height:1}
.rv-stars input:checked ~ label,.rv-stars label:hover,.rv-stars label:hover ~ label{color:#f59e0b}
.rv-avg{display:flex;align-items:center;gap:12px;margin-bottom:14px}
.rv-avg b{font-size:34px;color:#1f3d2b}
</style>

<section class="su-card" id="avis" style="margin:24px 0">
    <div class="su-title" style="font-size:20px;margin-bottom:12px">Avis des étudiants</div>

    @if(session('success'))<div class="su-ok">{{ session('success') }}</div>@endif
    @if($errors->has('rating') || $errors->has('comment') || $errors->has('listing_id'))
        <div class="su-err"><ul>@foreach(['listing_id','rating','comment'] as $f)@error($f)<li>{{ $message }}</li>@enderror @endforeach</ul></div>
    @endif

    @if($avg !== null)
        <div class="rv-avg">
            <b>{{ number_format($avg, 1, ',', '') }}</b>
            <div>
                <div class="su-stars">{{ str_repeat('★', (int) round($avg)) }}{{ str_repeat('☆', 5 - (int) round($avg)) }}</div>
                <div class="su-meta">{{ $reviews->count() }} avis</div>
            </div>
        </div>
    @else
        <div class="su-meta" style="margin-bottom:12px">Aucun avis pour le moment.</div>
    @endif

    {{-- Formulaire --}}
    @if($isStudent)
        @if($locked)
            <div class="su-note" style="margin:0 0 14px">Votre avis est publié et ne peut plus être modifié.
                <a href="{{ route('student.reviews.index') }}">Voir mes avis</a></div>
        @else
            <form method="POST" action="{{ route('student.reviews.store') }}" class="su-form" style="margin-bottom:16px">
                @csrf
                <input type="hidden" name="listing_id" value="{{ $lid }}">
                <div class="full">
                    <label>{{ $mine ? 'Modifier votre avis' : 'Laisser votre avis' }}</label>
                    <div class="rv-stars">
                        @for($i = 5; $i >= 1; $i--)
                            <input type="radio" name="rating" id="rv{{ $i }}" value="{{ $i }}" {{ (int) old('rating', $mine->rating ?? 0) === $i ? 'checked' : '' }} required>
                            <label for="rv{{ $i }}" title="{{ $i }} / 5">★</label>
                        @endfor
                    </div>
                </div>
                <div class="full">
                    <textarea name="comment" rows="3" maxlength="1000" placeholder="Racontez votre expérience (facultatif)">{{ old('comment', $mine->comment ?? '') }}</textarea>
                </div>
                <div><button class="su-btn" type="submit">{{ $mine ? 'Mettre à jour' : 'Publier mon avis' }}</button></div>
            </form>
        @endif
    @elseif(! auth()->check())
        <div class="su-note" style="margin:0 0 14px">Connectez-vous avec un compte étudiant pour laisser un avis.</div>
    @endif

    {{-- Liste --}}
    @foreach($reviews as $r)
        <div style="border-top:1px solid #eef2ef;padding:12px 0">
            <div class="su-top">
                <div><b>{{ $short($r->student_name) }}</b>
                    <span class="su-meta">· {{ \Illuminate\Support\Carbon::parse($r->created_at)->format('d/m/Y') }}</span></div>
                <div class="su-stars">{{ str_repeat('★', (int) $r->rating) }}{{ str_repeat('☆', 5 - (int) $r->rating) }}</div>
            </div>
            @if($r->comment)<div class="su-text">{{ $r->comment }}</div>@endif
            @if($r->owner_reply)<div class="su-note"><b>Réponse du propriétaire :</b> {{ $r->owner_reply }}</div>@endif
        </div>
    @endforeach
</section>
