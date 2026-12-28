{{-- resources/views/partials/home-listings.blade.php --}}
{{-- À inclure dans la page d'accueil :  @include('partials.home-listings') --}}
@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Schema;

    $homeListings = collect();
    $homeImages = collect();
    $verifiedOwners = [];

    try {
        if (Schema::hasTable('listings')) {
            $q = DB::table('listings')
                ->where('listings.status', 'approved')
                ->where('listings.is_available', true)
                ->select('listings.*')
                ->orderByDesc('listings.created_at')
                ->limit(6);

            if (Schema::hasTable('establishments')) {
                $q->leftJoin('establishments', 'establishments.id', '=', 'listings.establishment_id')
                  ->addSelect('establishments.name as establishment_name');
            }

            $homeListings = $q->get();
            $ids = $homeListings->pluck('id')->all();

            if ($ids && Schema::hasTable('listing_images')) {
                $homeImages = DB::table('listing_images')
                    ->whereIn('listing_id', $ids)
                    ->orderByDesc('is_primary')
                    ->orderBy('id')
                    ->get()
                    ->groupBy('listing_id');
            }

            if ($ids && Schema::hasTable('owner_verifications')) {
                $verifiedOwners = DB::table('owner_verifications')
                    ->whereIn('user_id', $homeListings->pluck('user_id')->all())
                    ->where('status', 'approved')
                    ->pluck('user_id')
                    ->all();
            }
        }
    } catch (\Throwable $e) {
    }

    $imageUrl = function ($path) {
        if (! $path) return null;
        return str_starts_with($path, 'http') ? $path : asset('storage/' . ltrim($path, '/'));
    };
@endphp

<style>
    .hl { padding: 64px 0 8px; }
    .hl-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 18px; flex-wrap: wrap; margin-bottom: 26px; }
    .hl-head h2 { margin: 0 0 8px; font-size: clamp(30px, 4vw, 48px); line-height: 1.05; color: #1e3a2f; letter-spacing: -.02em; }
    .hl-head p { margin: 0; color: #5c7468; font-size: 18px; }
    .hl-all { padding: 14px 26px; border-radius: 999px; background: #1e3a2f; color: #fff; text-decoration: none; font-weight: 600; white-space: nowrap; }
    .hl-all:hover { background: #2b5443; }

    .hl-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 22px; }
    .hl-card { display: flex; flex-direction: column; background: #fff; border: 1px solid #e6ece8; border-radius: 28px; overflow: hidden; text-decoration: none; color: #1e3a2f; transition: transform .15s, box-shadow .15s; }
    .hl-card:hover { transform: translateY(-4px); box-shadow: 0 16px 36px rgba(30, 58, 47, .12); }

    .hl-photo { position: relative; aspect-ratio: 4 / 3; background: linear-gradient(135deg, #3f7f65, #1e3a2f); overflow: hidden; }
    .hl-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .hl-photo .hl-noimg { position: absolute; inset: 0; display: grid; place-items: center; color: rgba(255,255,255,.75); font-size: 15px; }
    .hl-tag { position: absolute; top: 14px; left: 14px; padding: 6px 14px; border-radius: 999px; background: rgba(255,255,255,.94); color: #1e3a2f; font-size: 13px; font-weight: 700; }
    .hl-ok { position: absolute; top: 14px; right: 14px; padding: 6px 12px; border-radius: 999px; background: #a8e0c9; color: #1e3a2f; font-size: 12px; font-weight: 700; }

    .hl-body { padding: 20px 22px 24px; display: flex; flex-direction: column; gap: 10px; flex: 1; }
    .hl-body h3 { margin: 0; font-size: 20px; line-height: 1.25; }
    .hl-where { color: #5c7468; font-size: 15px; }
    .hl-chips { display: flex; gap: 8px; flex-wrap: wrap; }
    .hl-chip { padding: 5px 12px; border-radius: 999px; background: #eef6f1; color: #1e3a2f; font-size: 13px; }
    .hl-price { margin-top: auto; padding-top: 6px; font-size: 24px; font-weight: 800; }
    .hl-price small { font-size: 14px; font-weight: 500; color: #5c7468; }
    .hl-empty { padding: 46px; text-align: center; color: #5c7468; background: #fff; border: 1px solid #e6ece8; border-radius: 28px; }
</style>

<section class="hl" id="annonces">
<div class="container">
    <div class="hl-head">
        <div>
            <h2>Les dernières annonces</h2>
            <p>Des logements validés par notre équipe, publiés directement par les propriétaires.</p>
        </div>
        @if (Route::has('listings.index'))
            <a class="hl-all" href="{{ route('listings.index') }}">Voir tous les logements</a>
        @endif
    </div>

    @if ($homeListings->isEmpty())
        <div class="hl-empty">Aucune annonce disponible pour le moment. Revenez bientôt !</div>
    @else
        <div class="hl-grid">
            @foreach ($homeListings as $l)
                @php
                    $img = optional($homeImages->get($l->id))->first();
                    $url = $imageUrl($img->image_path ?? null);
                    $where = collect([$l->neighborhood ?? null, $l->city ?? null])->filter()->implode(', ');
                @endphp

                <a class="hl-card" href="{{ route('listings.show', $l->id) }}">
                    <div class="hl-photo">
                        @if ($url)
                            <img src="{{ $url }}" alt="{{ $l->title }}" loading="lazy">
                        @else
                            <span class="hl-noimg">Photo à venir</span>
                        @endif

                        @if (! empty($l->type)) <span class="hl-tag">{{ ucfirst($l->type) }}</span> @endif
                        @if (in_array($l->user_id, $verifiedOwners)) <span class="hl-ok">✔ Propriétaire vérifié</span> @endif
                    </div>

                    <div class="hl-body">
                        <h3>{{ $l->title }}</h3>
                        @if ($where) <div class="hl-where">{{ $where }}</div> @endif
                        @if (! empty($l->establishment_name)) <div class="hl-where">Près de : {{ $l->establishment_name }}</div> @endif

                        <div class="hl-chips">
                            @if (! empty($l->surface)) <span class="hl-chip">{{ $l->surface }} m²</span> @endif
                            @if (! empty($l->rooms)) <span class="hl-chip">{{ $l->rooms }} {{ $l->rooms > 1 ? 'pièces' : 'pièce' }}</span> @endif
                        </div>

                        <div class="hl-price">{{ number_format((float) $l->price, 0, ',', ' ') }} MAD <small>/ mois</small></div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
</section>
