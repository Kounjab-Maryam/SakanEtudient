<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Page publique /logements : recherche, filtres, tri, navigation par ville. */
class CatalogController extends Controller
{
    private const SORTS = [
        'recent'     => 'Plus récentes',
        'price_asc'  => 'Prix croissant',
        'price_desc' => 'Prix décroissant',
        'surface'    => 'Plus grandes surfaces',
    ];

    private function safe(callable $fn, $fallback)
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    public function index(Request $request)
    {
        $f = [
            'q'             => trim((string) $request->query('q', '')),
            'city'          => (string) $request->query('city', ''),
            'establishment' => (string) $request->query('establishment', ''),
            'type'          => (string) $request->query('type', ''),
            'min_price'     => is_numeric($request->query('min_price')) ? (float) $request->query('min_price') : null,
            'max_price'     => is_numeric($request->query('max_price')) ? (float) $request->query('max_price') : null,
            'sort'          => array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'recent',
        ];

        $query = DB::table('listings')
            ->where('listings.status', 'approved')
            ->where('listings.is_available', true)
            ->select('listings.*');

        $hasEstablishments = Schema::hasTable('establishments');
        if ($hasEstablishments) {
            $query->leftJoin('establishments', 'establishments.id', '=', 'listings.establishment_id')
                  ->addSelect('establishments.name as establishment_name');
        }

        if ($f['q'] !== '') {
            $like = '%' . $f['q'] . '%';
            $query->where(function ($w) use ($like) {
                $w->where('listings.title', 'like', $like)
                  ->orWhere('listings.neighborhood', 'like', $like)
                  ->orWhere('listings.address', 'like', $like);
            });
        }
        if ($f['city'] !== '')          $query->where('listings.city', $f['city']);
        if ($f['establishment'] !== '') $query->where('listings.establishment_id', (int) $f['establishment']);
        if ($f['type'] !== '')          $query->where('listings.type', $f['type']);
        if ($f['min_price'] !== null)   $query->where('listings.price', '>=', $f['min_price']);
        if ($f['max_price'] !== null)   $query->where('listings.price', '<=', $f['max_price']);

        match ($f['sort']) {
            'price_asc'  => $query->orderBy('listings.price'),
            'price_desc' => $query->orderByDesc('listings.price'),
            'surface'    => $query->orderByDesc('listings.surface'),
            default      => $query->orderByDesc('listings.created_at'),
        };

        $listings = $query->paginate(12)->withQueryString();
        $ids = $listings->pluck('id')->all();

        // Photos (principale en premier)
        $images = $this->safe(fn () => ($ids && Schema::hasTable('listing_images'))
            ? DB::table('listing_images')->whereIn('listing_id', $ids)->orderByDesc('is_primary')->orderBy('id')->get()->groupBy('listing_id')
            : collect(), collect());

        // Notes moyennes
        $ratings = $this->safe(fn () => ($ids && Schema::hasTable('reviews'))
            ? DB::table('reviews')->whereIn('listing_id', $ids)->select('listing_id', DB::raw('AVG(rating) as a'), DB::raw('COUNT(*) as n'))->groupBy('listing_id')->get()->keyBy('listing_id')
            : collect(), collect());

        // Favoris de l'utilisateur connecté
        $favorites = $this->safe(fn () => (auth()->check() && $ids && Schema::hasTable('favorites'))
            ? DB::table('favorites')->where('user_id', auth()->id())->whereIn('listing_id', $ids)->pluck('listing_id')->all()
            : [], []);

        // Propriétaires vérifiés
        $verified = $this->safe(fn () => ($ids && Schema::hasTable('owner_verifications'))
            ? DB::table('owner_verifications')->whereIn('user_id', $listings->pluck('user_id')->all())->where('status', 'approved')->pluck('user_id')->all()
            : [], []);

        // Listes pour les filtres
        $types = $this->safe(fn () => DB::table('listings')->whereNotNull('type')->distinct()->orderBy('type')->pluck('type'), collect());

        $establishments = $this->safe(function () use ($hasEstablishments) {
            if (! $hasEstablishments) return collect();
            $cols = ['id', 'name'];
            if (Schema::hasColumn('establishments', 'city')) $cols[] = 'city';
            return DB::table('establishments')->orderBy('name')->get($cols);
        }, collect());

        // « Parcourir par ville »
        $estCount = $this->safe(fn () => ($hasEstablishments && Schema::hasColumn('establishments', 'city'))
            ? DB::table('establishments')->whereNotNull('city')->select('city', DB::raw('COUNT(*) as n'))->groupBy('city')->pluck('n', 'city')
            : collect(), collect());

        $listingCount = $this->safe(fn () => DB::table('listings')
            ->where('status', 'approved')->where('is_available', true)->whereNotNull('city')
            ->select('city', DB::raw('COUNT(*) as n'))->groupBy('city')->pluck('n', 'city'), collect());

        $cities = collect($estCount->keys())->merge($listingCount->keys())->unique()
            ->map(fn ($c) => ['name' => $c, 'establishments' => (int) ($estCount[$c] ?? 0), 'listings' => (int) ($listingCount[$c] ?? 0)])
            ->sortBy([['listings', 'desc'], ['name', 'asc']])
            ->values();

        return view('catalog.index', [
            'listings'       => $listings,
            'images'         => $images,
            'ratings'        => $ratings,
            'favorites'      => $favorites,
            'verified'       => $verified,
            'filters'        => $f,
            'sorts'          => self::SORTS,
            'types'          => $types,
            'establishments' => $establishments,
            'cities'         => $cities,
        ]);
    }
}
