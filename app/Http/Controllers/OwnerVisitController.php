<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerVisitController extends Controller
{
    private function base()
    {
        return DB::table('visit_appointments as v')
            ->join('listings as l', 'l.id', '=', 'v.listing_id')
            ->join('users as s', 's.id', '=', 'v.student_id')
            ->where('l.user_id', auth()->id());
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->role === 'owner', 403);

        $tab = in_array($request->get('tab'), ['pending', 'accepted', 'rejected', 'all']) ? $request->get('tab') : 'pending';

        $counts = [
            'pending'  => (clone $this->base())->where('v.status', 'pending')->count(),
            'accepted' => (clone $this->base())->where('v.status', 'accepted')->count(),
            'rejected' => (clone $this->base())->where('v.status', 'rejected')->count(),
            'all'      => (clone $this->base())->count(),
        ];

        $q = $this->base()->select(
            'v.*', 'l.title as listing_title', 's.name as student_name', 's.email as student_email', 's.phone as student_phone'
        );
        if ($tab !== 'all') $q->where('v.status', $tab);

        $visits = $q->orderBy('v.visit_date')->orderBy('v.visit_time')->paginate(12)->withQueryString();

        return view('owner.visits', compact('visits', 'tab', 'counts'));
    }

    public function update(Request $request, int $id)
    {
        abort_unless(auth()->user()->role === 'owner', 403);

        $data = $request->validate([
            'status'     => 'required|in:accepted,rejected',
            'owner_note' => 'nullable|string|max:500',
        ]);

        $visit = $this->base()->where('v.id', $id)->where('v.status', 'pending')->select('v.*')->first();
        abort_unless($visit, 404);

        if ($data['status'] === 'accepted') {
            $conflict = DB::table('visit_appointments')
                ->where('listing_id', $visit->listing_id)
                ->where('visit_date', $visit->visit_date)
                ->where('visit_time', $visit->visit_time)
                ->where('status', 'accepted')
                ->where('id', '!=', $id)
                ->exists();
            if ($conflict) {
                return back()->withErrors(['status' => 'Un autre rendez-vous est déjà confirmé sur ce créneau.']);
            }
        }

        DB::table('visit_appointments')->where('id', $id)->update([
            'status'     => $data['status'],
            'owner_note' => $data['owner_note'] ?? null,
            'decided_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', $data['status'] === 'accepted' ? 'Visite confirmée.' : 'Visite refusée.');
    }
}
