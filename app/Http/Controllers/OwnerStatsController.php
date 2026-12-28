<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class OwnerStatsController extends Controller
{
    /** Nombre de lignes par listing_id dans une table (vide si la table n'existe pas). */
    private function perListing(string $table, array $ids)
    {
        try {
            if (! $ids || ! Schema::hasTable($table) || ! Schema::hasColumn($table, 'listing_id')) return collect();

            return DB::table($table)
                ->whereIn('listing_id', $ids)
                ->select('listing_id', DB::raw('COUNT(*) as n'))
                ->groupBy('listing_id')
                ->pluck('n', 'listing_id');
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /** Évolution sur 6 mois d'une table liée aux annonces du propriétaire. */
    private function monthly(string $table, array $ids): array
    {
        $start = now()->startOfMonth()->subMonths(5);
        $counts = collect();

        try {
            if ($ids && Schema::hasTable($table) && Schema::hasColumn($table, 'listing_id') && Schema::hasColumn($table, 'created_at')) {
                $counts = DB::table($table)
                    ->whereIn('listing_id', $ids)
                    ->where('created_at', '>=', $start)
                    ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as m, COUNT(*) as n")
                    ->groupBy('m')
                    ->pluck('n', 'm');
            }
        } catch (\Throwable $e) {
        }

        $labels = [];
        $values = [];
        for ($i = 0; $i < 6; $i++) {
            $d = $start->copy()->addMonths($i);
            $labels[] = $d->locale('fr')->translatedFormat('M Y');
            $values[] = (int) ($counts[$d->format('Y-m')] ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    public function index()
    {
        $me = auth()->id();

        $listings = DB::table('listings')->where('user_id', $me)->orderByDesc('id')->get();
        $ids = $listings->pluck('id')->all();

        $favorites     = $this->perListing('favorites', $ids);
        $conversations = $this->perListing('conversations', $ids);
        $requests      = $this->perListing('visit_requests', $ids);

        $city  = Schema::hasColumn('listings', 'city') ? 'city' : (Schema::hasColumn('listings', 'ville') ? 'ville' : null);
        $price = Schema::hasColumn('listings', 'price') ? 'price' : (Schema::hasColumn('listings', 'rent') ? 'rent' : null);

        $rows = $listings->map(function ($l) use ($favorites, $conversations, $requests, $city, $price) {
            $f = (int) ($favorites[$l->id] ?? 0);
            $c = (int) ($conversations[$l->id] ?? 0);
            $r = (int) ($requests[$l->id] ?? 0);

            return [
                'title'         => $l->title ?? ('Annonce #' . $l->id),
                'short'         => Str::limit($l->title ?? ('Annonce #' . $l->id), 30),
                'city'          => $city ? ($l->{$city} ?? null) : null,
                'price'         => $price ? ($l->{$price} ?? null) : null,
                'status'        => $l->status ?? 'approved',
                'favorites'     => $f,
                'conversations' => $c,
                'requests'      => $r,
                'score'         => $f + $c * 2 + $r * 3,
            ];
        })->values();

        $status = [
            'approved' => $rows->where('status', 'approved')->count(),
            'pending'  => $rows->where('status', 'pending')->count(),
            'rejected' => $rows->where('status', 'rejected')->count(),
        ];

        $totals = [
            'listings'      => $rows->count(),
            'favorites'     => $rows->sum('favorites'),
            'conversations' => $rows->sum('conversations'),
            'requests'      => $rows->sum('requests'),
        ];

        $top = $rows->sortByDesc('score')->first();
        if ($top && $top['score'] === 0) $top = null;

        $charts = [
            'status' => [
                'labels' => ['Approuvées', 'En attente', 'Refusées'],
                'values' => array_values($status),
            ],
            'perListing' => [
                'labels'        => $rows->pluck('short')->all(),
                'favorites'     => $rows->pluck('favorites')->all(),
                'conversations' => $rows->pluck('conversations')->all(),
                'requests'      => $rows->pluck('requests')->all(),
            ],
            'conversationsMonthly' => $this->monthly('conversations', $ids),
            'requestsMonthly'      => $this->monthly('visit_requests', $ids),
        ];

        return view('owner.statistics', compact('rows', 'status', 'totals', 'top', 'charts'));
    }
}
