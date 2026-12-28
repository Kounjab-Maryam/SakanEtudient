{{-- resources/views/owner/reviews.blade.php --}}
@extends('layouts.app')

@section('content')
@include('partials.owner-ui')
<div class="ou-page">
    <h1 class="ou-h1">Avis et évaluations</h1>
    <p class="ou-sub">Consultez les avis des étudiants sur vos logements et répondez-leur.</p>

    @if (session('success')) <div class="ou-flash">{{ session('success') }}</div> @endif
    @if ($errors->any())     <div class="ou-flash ou-flash--error">{{ $errors->first() }}</div> @endif

    <div class="ou-card">
        <div class="ou-row" style="align-items:center">
            <div style="text-align:center;min-width:140px">
                <div style="font-size:52px;font-weight:800;color:#1e3a2f;line-height:1">{{ $average ?? '—' }}</div>
                <div class="ou-stars" style="font-size:20px">{{ str_repeat('★', (int) round($average ?? 0)) }}{{ str_repeat('☆', 5 - (int) round($average ?? 0)) }}</div>
                <div class="ou-meta">{{ $total }} avis</div>
            </div>
            <div style="flex:1;min-width:240px">
                @foreach ([5, 4, 3, 2, 1] as $star)
                    @php $n = (int) ($distribution[$star] ?? 0); $pct = $total ? round($n * 100 / $total) : 0; @endphp
                    <div style="display:flex;align-items:center;gap:10px;margin:6px 0;font-size:14px">
                        <span style="width:32px">{{ $star }} ★</span>
                        <div style="flex:1;height:10px;border-radius:999px;background:#eaf0ec;overflow:hidden">
                            <div style="width:{{ $pct }}%;height:100%;background:#e8a33d"></div>
                        </div>
                        <span style="width:28px;text-align:right" class="ou-meta">{{ $n }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="ou-tabs">
        <a href="{{ route('owner.reviews.index') }}" class="{{ $filter !== 'unanswered' ? 'is-active' : '' }}">Tous les avis</a>
        <a href="{{ route('owner.reviews.index', ['filter' => 'unanswered']) }}" class="{{ $filter === 'unanswered' ? 'is-active' : '' }}">
            Sans réponse @if ($unanswered) <span>{{ $unanswered }}</span> @endif
        </a>
    </div>

    @forelse ($reviews as $r)
        <article class="ou-card">
            <div class="ou-row">
                <div>
                    <strong style="color:#1e3a2f">{{ $r->listing_title }}</strong>
                    <div class="ou-meta">{{ $r->student_name ?? 'Étudiant' }} · {{ \Carbon\Carbon::parse($r->created_at)->diffForHumans() }}</div>
                </div>
                <span class="ou-stars" style="font-size:18px">{{ str_repeat('★', $r->rating) }}{{ str_repeat('☆', 5 - $r->rating) }}</span>
            </div>

            @if ($r->comment) <p style="margin:12px 0">{{ $r->comment }}</p> @endif

            @if ($r->owner_reply)
                <div style="margin-top:10px;padding:12px 16px;border-radius:14px;background:#eef6f1">
                    <b style="color:#1e3a2f">Votre réponse</b>
                    <div class="ou-meta" style="margin:2px 0 6px">{{ \Carbon\Carbon::parse($r->replied_at)->diffForHumans() }}</div>
                    {{ $r->owner_reply }}
                </div>
            @endif

            <form method="POST" action="{{ route('owner.reviews.reply', $r->id) }}" class="ou-inline" style="margin-top:12px">
                @csrf @method('PATCH')
                <input class="ou-input" type="text" name="owner_reply" maxlength="1000" required
                       placeholder="{{ $r->owner_reply ? 'Modifier votre réponse…' : 'Répondre à cet avis…' }}">
                <button class="ou-btn">{{ $r->owner_reply ? 'Mettre à jour' : 'Répondre' }}</button>
            </form>
        </article>
    @empty
        <div class="ou-empty">Aucun avis pour le moment.</div>
    @endforelse

    {{ $reviews->links() }}
</div>
@endsection
