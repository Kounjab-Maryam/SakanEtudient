<?php

namespace App\Http\Controllers;

use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminVisitController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->get('status'), ['pending', 'accepted', 'rejected', 'cancelled']) ? $request->get('status') : null;
        $when = in_array($request->get('when'), ['upcoming', 'past']) ? $request->get('when') : null;
        $q = trim((string) $request->get('q', ''));
        $today = now()->toDateString();

        $byStatus = DB::table('visit_appointments')->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $total = (int) $byStatus->sum();
        $accepted = (int) ($byStatus['accepted'] ?? 0);
        $rejected = (int) ($byStatus['rejected'] ?? 0);
        $stats = [
            'total'     => $total,
            'pending'   => (int) ($byStatus['pending'] ?? 0),
            'accepted'  => $accepted,
            'rejected'  => $rejected,
            'cancelled' => (int) ($byStatus['cancelled'] ?? 0),
            'rate'      => ($accepted + $rejected) > 0 ? round($accepted / ($accepted + $rejected) * 100) : null,
            'upcoming'  => DB::table('visit_appointments')->where('status', 'accepted')->where('visit_date', '>=', $today)->count(),
        ];

        $query = DB::table('visit_appointments as v')
            ->join('listings as l', 'l.id', '=', 'v.listing_id')
            ->join('users as s', 's.id', '=', 'v.student_id')
            ->leftJoin('users as o', 'o.id', '=', 'l.user_id')
            ->select('v.*', 'l.title as listing_title', 'l.city as listing_city',
                's.name as student_name', 's.email as student_email', 'o.name as owner_name');

        if ($status) $query->where('v.status', $status);
        if ($when === 'upcoming') $query->where('v.visit_date', '>=', $today);
        if ($when === 'past') $query->where('v.visit_date', '<', $today);
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('l.title', 'like', "%$q%")->orWhere('s.name', 'like', "%$q%")
                  ->orWhere('o.name', 'like', "%$q%")->orWhere('l.city', 'like', "%$q%");
            });
        }

        $visits = $query->orderByDesc('v.visit_date')->orderByDesc('v.visit_time')->paginate(15)->withQueryString();

        return view('admin.visits', compact('visits', 'stats', 'status', 'when', 'q'));
    }

    /** Intervention de l'admin en cas de problème : annule une visite en attente ou confirmée. */
    public function cancel(int $id)
    {
        $updated = DB::table('visit_appointments')->where('id', $id)
            ->whereIn('status', ['pending', 'accepted'])
            ->update(['status' => 'cancelled', 'updated_at' => now()]);
        abort_unless($updated, 404);

        if (class_exists(ActivityLog::class)) {
            ActivityLog::record('visit.cancelled', "Visite #{$id} annulée par l'administrateur");
        }

        return back()->with('success', 'Visite annulée.');
    }
}
