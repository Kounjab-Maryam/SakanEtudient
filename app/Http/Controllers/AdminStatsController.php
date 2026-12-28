<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminStatsController extends Controller
{
    /** Nombre de lignes d'une table (0 si la table n'existe pas). */
    private function total(string $table, array $where = []): int
    {
        try {
            if (! Schema::hasTable($table)) return 0;
            $q = DB::table($table);
            foreach ($where as $col => $val) $q->where($col, $val);
            return $q->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /** Première table qui existe parmi plusieurs noms possibles. */
    private function firstTable(array $names): ?string
    {
        foreach ($names as $n) if (Schema::hasTable($n)) return $n;
        return null;
    }

    /** Première colonne qui existe parmi plusieurs noms possibles. */
    private function firstColumn(string $table, array $names): ?string
    {
        foreach ($names as $n) if (Schema::hasColumn($table, $n)) return $n;
        return null;
    }

    /** Répartition d'une colonne : ['labels' => [...], 'values' => [...]] */
    private function grouped(string $table, ?string $col, array $rename = [], int $limit = 8): array
    {
        $out = ['labels' => [], 'values' => []];
        try {
            if (! $col || ! Schema::hasTable($table)) return $out;

            $rows = DB::table($table)
                ->select($col . ' as label', DB::raw('COUNT(*) as n'))
                ->whereNotNull($col)
                ->groupBy($col)
                ->orderByDesc('n')
                ->limit($limit)
                ->get();

            foreach ($rows as $r) {
                $out['labels'][] = $rename[$r->label] ?? ucfirst((string) $r->label);
                $out['values'][] = (int) $r->n;
            }
        } catch (\Throwable $e) {
        }
        return $out;
    }

    /** Évolution sur les 6 derniers mois. */
    private function monthly(string $table): array
    {
        $start = now()->startOfMonth()->subMonths(5);
        $counts = collect();

        try {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'created_at')) {
                $counts = DB::table($table)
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
        $roommates = $this->firstTable(['roommate_posts', 'roommates', 'roommate_requests', 'colocations']);

        $kpis = [
            ['Utilisateurs',       $this->total('users'),                                  'dark'],
            ['Étudiants',          $this->total('users', ['role' => 'student']),           'green'],
            ['Propriétaires',      $this->total('users', ['role' => 'owner']),             'green'],
            ['Annonces',           $this->total('listings'),                               'white'],
            ['Approuvées',         $this->total('listings', ['status' => 'approved']),     'white'],
            ['En attente',         $this->total('listings', ['status' => 'pending']),      'white'],
            ['Établissements',     $this->total('establishments'),                         'white'],
            ['Favoris',            $this->total('favorites'),                              'white'],
            ['Conversations',      $this->total('conversations'),                          'white'],
            ['Demandes de visite', $this->total('visit_requests'),                         'white'],
            ['Colocations',        $roommates ? $this->total($roommates) : 0,              'white'],
        ];

        $listingCity = Schema::hasTable('listings') ? $this->firstColumn('listings', ['city', 'ville']) : null;
        $listingType = Schema::hasTable('listings') ? $this->firstColumn('listings', ['type', 'property_type']) : null;

        $charts = [
            'roles' => $this->grouped('users', 'role', [
                'student' => 'Étudiants', 'owner' => 'Propriétaires', 'admin' => 'Administrateurs',
            ]),
            'status' => $this->grouped('listings', 'status', [
                'approved' => 'Approuvées', 'pending' => 'En attente', 'rejected' => 'Refusées',
            ]),
            'cities'   => $this->grouped('listings', $listingCity, [], 8),
            'types'    => $this->grouped('listings', $listingType, [], 6),
            'usersMonthly'    => $this->monthly('users'),
            'listingsMonthly' => $this->monthly('listings'),
            'activity' => [
                'labels' => ['Favoris', 'Conversations', 'Demandes de visite', 'Colocations'],
                'values' => [
                    $this->total('favorites'),
                    $this->total('conversations'),
                    $this->total('visit_requests'),
                    $roommates ? $this->total($roommates) : 0,
                ],
            ],
        ];

        return view('admin.statistics', compact('kpis', 'charts'));
    }
}
