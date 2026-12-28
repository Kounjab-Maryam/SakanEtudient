<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OwnerReportController extends Controller
{
    /** Jours de chevauchement entre [start, end[ et [from, to[. */
    private function overlap(Carbon $s, Carbon $e, Carbon $from, Carbon $to): int
    {
        $a = $s->greaterThan($from) ? $s : $from;
        $b = $e->lessThan($to) ? $e : $to;

        return $b->greaterThan($a) ? (int) round($a->diffInDays($b, true)) : 0;
    }

    private function reservations()
    {
        return DB::table('reservations')
            ->join('listings', 'listings.id', '=', 'reservations.listing_id')
            ->leftJoin('users', 'users.id', '=', 'reservations.student_id')
            ->where('listings.user_id', auth()->id())
            ->select('reservations.*', 'listings.title as listing_title', 'users.name as student_name')
            ->orderByDesc('reservations.start_date')
            ->get();
    }

    private function compute(): array
    {
        $all      = $this->reservations();
        $accepted = $all->where('status', 'accepted');

        $today    = Carbon::today();
        $tomorrow = $today->copy()->addDay();

        $byMonth   = [];   // 'Y-m' => montant
        $byListing = [];   // titre => montant
        $received  = 0.0;
        $total     = 0.0;
        $rows      = [];

        foreach ($accepted as $r) {
            $price = (float) $r->monthly_price;
            $s = Carbon::parse($r->start_date)->startOfDay();
            $e = Carbon::parse($r->end_date)->startOfDay();

            $resTotal = 0.0;
            $cursor = $s->copy()->startOfMonth();

            while ($cursor->lessThanOrEqualTo($e)) {
                $mStart = $cursor->copy();
                $mEnd   = $cursor->copy()->addMonth();
                $dim    = $mStart->daysInMonth;

                $days = $this->overlap($s, $e, $mStart, $mEnd);
                $amount = $price * $days / $dim;

                $paidDays = $this->overlap($s, $e, $mStart, $mEnd->lessThan($tomorrow) ? $mEnd : $tomorrow);
                $received += $price * $paidDays / $dim;

                $key = $mStart->format('Y-m');
                $byMonth[$key] = ($byMonth[$key] ?? 0) + $amount;
                $resTotal += $amount;

                $cursor->addMonth();
            }

            $total += $resTotal;
            $byListing[$r->listing_title] = ($byListing[$r->listing_title] ?? 0) + $resTotal;

            $state = $e->lessThan($today) ? 'Terminée' : ($s->greaterThan($today) ? 'À venir' : 'En cours');

            $rows[] = [
                'listing' => $r->listing_title,
                'student' => $r->student_name ?? '—',
                'start'   => $s->format('d/m/Y'),
                'end'     => $e->format('d/m/Y'),
                'price'   => $price,
                'total'   => round($resTotal),
                'state'   => $state,
            ];
        }

        // 12 mois : 6 passés, mois courant, 5 à venir
        $labels = []; $values = []; $future = [];
        $first = $today->copy()->startOfMonth()->subMonths(6);
        for ($i = 0; $i < 12; $i++) {
            $m = $first->copy()->addMonths($i);
            $labels[] = $m->locale('fr')->translatedFormat('M Y');
            $values[] = round($byMonth[$m->format('Y-m')] ?? 0);
            $future[] = $m->greaterThan($today->copy()->endOfMonth());
        }

        // Taux d'occupation sur les 30 derniers jours (annonces approuvées)
        $approvedCount = DB::table('listings')->where('user_id', auth()->id())->where('status', 'approved')->count();
        $from = $today->copy()->subDays(30);
        $occupied = 0;
        foreach ($accepted as $r) {
            $occupied += $this->overlap(Carbon::parse($r->start_date)->startOfDay(), Carbon::parse($r->end_date)->startOfDay(), $from, $today);
        }
        $occupancy = $approvedCount ? min(100, round($occupied * 100 / ($approvedCount * 30))) : 0;

        arsort($byListing);

        return [
            'kpis' => [
                'month'     => round($byMonth[$today->format('Y-m')] ?? 0),
                'received'  => round($received),
                'upcoming'  => round(max(0, $total - $received)),
                'total'     => round($total),
                'accepted'  => $accepted->count(),
                'occupancy' => $occupancy,
            ],
            'charts' => [
                'monthly'    => ['labels' => $labels, 'values' => $values, 'future' => $future],
                'perListing' => ['labels' => array_map(fn ($t) => \Illuminate\Support\Str::limit($t, 28), array_keys($byListing)), 'values' => array_map('round', array_values($byListing))],
                'status'     => [
                    'labels' => ['Acceptées', 'En attente', 'Refusées', 'Annulées'],
                    'values' => [
                        $all->where('status', 'accepted')->count(),
                        $all->where('status', 'pending')->count(),
                        $all->where('status', 'refused')->count(),
                        $all->where('status', 'cancelled')->count(),
                    ],
                ],
            ],
            'rows'      => $rows,
            'allCount'  => $all->count(),
        ];
    }

    public function index()
    {
        return view('owner.reports', $this->compute());
    }

    public function export()
    {
        $data = $this->compute();

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Annonce', 'Étudiant', 'Arrivée', 'Départ', 'Loyer mensuel (MAD)', 'Total (MAD)', 'État'], ';');
            foreach ($data['rows'] as $r) {
                fputcsv($out, [$r['listing'], $r['student'], $r['start'], $r['end'], $r['price'], $r['total'], $r['state']], ';');
            }
            fclose($out);
        }, 'rapport-revenus-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
