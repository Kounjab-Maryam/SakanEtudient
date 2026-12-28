{{-- resources/views/partials/reviews-section.blade.php --}}
{{-- Utilisation dans la page d'un logement :
     @include('partials.reviews-section', ['listingId' => $listing->id]) --}}
@php
    $reviews = collect();
    $average = null;
    $total = 0;
    $mine = null;

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('reviews')) {
            $reviews = \Illuminate\Support\Facades\DB::table('reviews')
                ->leftJoin('users', 'users.id', '=', 'reviews.student_id')
                ->where('reviews.listing_id', $listingId)
                ->select('reviews.*', 'users.name as student_name')
                ->orderByDesc('reviews.created_at')
                ->limit(10)->get();

            $agg = \Illuminate\Support\Facades\DB::table('reviews')->where('listing_id', $listingId)
                ->selectRaw('COUNT(*) as n, AVG(rating) as a')->first();
            $total = (int) ($agg->n ?? 0);
            $average = ($agg->a ?? null) ? round($agg->a, 1) : null;

            if (auth()->check() && auth()->user()->role === 'student') {
                $mine = \Illuminate\Support\Facades\DB::table('reviews')
                    ->where('listing_id', $listingId)->where('student_id', auth()->id())->first();
            }
        }
    } catch (\Throwable $e) {
    }
@endphp

<section style="background:#fff;border:1px solid #e2ebe6;border-radius:22px;padding:22px 24px;margin-top:20px">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
        <h3 style="margin:0;color:#1e3a2f;font-size:20px">Avis des étudiants</h3>
        @if ($average)
            <div><span style="color:#e8a33d;font-size:20px">★</span> <b style="color:#1e3a2f;font-size:20px">{{ $average }}</b>
                <span style="color:#6b8176">({{ $total }} avis)</span></div>
        @endif
    </div>

    @if (session('success')) <div style="margin-top:12px;padding:10px 14px;border-radius:12px;background:#d8f0e4;color:#1e3a2f">{{ session('success') }}</div> @endif

    @forelse ($reviews as $r)
        <div style="padding:14px 0;border-bottom:1px solid #eef2ef">
            <div style="display:flex;justify-content:space-between;gap:10px">
                <b style="color:#1e3a2f">{{ $r->student_name ?? 'Étudiant' }}</b>
                <span style="color:#e8a33d;letter-spacing:2px">{{ str_repeat('★', $r->rating) }}{{ str_repeat('☆', 5 - $r->rating) }}</span>
            </div>
            @if ($r->comment) <p style="margin:6px 0">{{ $r->comment }}</p> @endif
            @if ($r->owner_reply)
                <div style="margin-top:6px;padding:10px 14px;border-radius:12px;background:#eef6f1;font-size:14px">
                    <b>Réponse du propriétaire :</b> {{ $r->owner_reply }}
                </div>
            @endif
        </div>
    @empty
        <p style="color:#6b8176;margin:14px 0 0">Aucun avis pour le moment.</p>
    @endforelse

    @if (auth()->check() && auth()->user()->role === 'student')
        <form method="POST" action="{{ route('reviews.store') }}" style="margin-top:18px;display:flex;flex-direction:column;gap:10px">
            @csrf
            <input type="hidden" name="listing_id" value="{{ $listingId }}">
            <strong style="color:#1e3a2f">{{ $mine ? 'Modifier mon avis' : 'Laisser un avis' }}</strong>
            @if ($errors->any()) <div style="padding:10px 14px;border-radius:12px;background:#f8dcd7;color:#7a2a1d">{{ $errors->first() }}</div> @endif
            <select name="rating" required style="padding:10px 14px;border:1px solid #cddad3;border-radius:12px;font:inherit">
                @foreach ([5 => '★★★★★ Excellent', 4 => '★★★★ Très bien', 3 => '★★★ Correct', 2 => '★★ Décevant', 1 => '★ Mauvais'] as $v => $label)
                    <option value="{{ $v }}" @selected(old('rating', $mine->rating ?? 5) == $v)>{{ $label }}</option>
                @endforeach
            </select>
            <textarea name="comment" rows="3" maxlength="600" placeholder="Votre expérience avec ce logement…"
                      style="padding:10px 14px;border:1px solid #cddad3;border-radius:12px;font:inherit">{{ old('comment', $mine->comment ?? '') }}</textarea>
            <button style="padding:12px 18px;border:0;border-radius:12px;background:#1e3a2f;color:#fff;font:inherit;cursor:pointer">
                {{ $mine ? 'Mettre à jour mon avis' : 'Publier mon avis' }}
            </button>
        </form>
    @endif
</section>
