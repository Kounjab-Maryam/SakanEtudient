<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class StudentVisitController extends Controller
{
    public const SLOTS = ['09:00', '10:00', '11:00', '12:00', '14:00', '15:00', '16:00', '17:00', '18:00'];

    private function guard(): void
    {
        abort_unless(auth()->user()->role === 'student', 403);
    }

    public function index()
    {
        $this->guard();

        $visits = DB::table('visit_appointments as v')
            ->join('listings as l', 'l.id', '=', 'v.listing_id')
            ->where('v.student_id', auth()->id())
            ->select('v.*', 'l.title as listing_title', 'l.city as listing_city', 'l.neighborhood as listing_neighborhood')
            ->orderBy('v.visit_date')->orderBy('v.visit_time')
            ->get();

        $today = now()->toDateString();
        $isUpcoming = fn ($v) => $v->visit_date >= $today && in_array($v->status, ['pending', 'accepted']);

        $upcoming = $visits->filter($isUpcoming)->values();
        $past = $visits->reject($isUpcoming)->sortByDesc('visit_date')->values();

        // Réponses du propriétaire pas encore vues : affichées « Nouveau », puis marquées comme lues
        $newIds = [];
        if (Schema::hasColumn('visit_appointments', 'student_seen_at')) {
            $newIds = $visits->filter(fn ($v) => in_array($v->status, ['accepted', 'rejected']) && empty($v->student_seen_at))
                ->pluck('id')->all();
            if ($newIds) {
                DB::table('visit_appointments')->whereIn('id', $newIds)->update(['student_seen_at' => now()]);
            }
        }

        return view('student.visits', compact('upcoming', 'past', 'newIds'));
    }

    public function store(Request $request)
    {
        $this->guard();

        $data = $request->validate([
            'listing_id' => 'required|integer|exists:listings,id',
            'visit_date' => 'required|date|after_or_equal:today|before_or_equal:' . now()->addDays(60)->toDateString(),
            'visit_time' => ['required', Rule::in(self::SLOTS)],
            'message'    => 'nullable|string|max:500',
        ], [
            'visit_date.after_or_equal' => 'Choisissez une date à partir d\'aujourd\'hui.',
            'visit_date.before_or_equal' => 'Les visites se programment jusqu\'à 60 jours à l\'avance.',
            'visit_time.in' => 'Choisissez un créneau proposé.',
        ]);

        $listing = DB::table('listings')->where('id', $data['listing_id'])
            ->where('status', 'approved')->where('is_available', true)->first();
        if (! $listing) {
            return back()->withErrors(['listing_id' => 'Ce logement n\'est plus disponible.']);
        }

        $dup = DB::table('visit_appointments')
            ->where('student_id', auth()->id())
            ->where('listing_id', $data['listing_id'])
            ->whereIn('status', ['pending', 'accepted'])
            ->where('visit_date', '>=', now()->toDateString())
            ->exists();
        if ($dup) {
            return back()->withErrors(['listing_id' => 'Vous avez déjà une visite programmée pour ce logement.']);
        }

        DB::table('visit_appointments')->insert([
            'listing_id' => $data['listing_id'],
            'student_id' => auth()->id(),
            'visit_date' => $data['visit_date'],
            'visit_time' => $data['visit_time'],
            'message'    => $data['message'] ?? null,
            'status'     => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('student.visits.index')->with('success', 'Votre demande de visite a été envoyée au propriétaire.');
    }

    public function destroy(int $id)
    {
        $this->guard();

        $updated = DB::table('visit_appointments')
            ->where('id', $id)->where('student_id', auth()->id())
            ->whereIn('status', ['pending', 'accepted'])
            ->update(['status' => 'cancelled', 'updated_at' => now()]);

        abort_unless($updated, 404);

        return back()->with('success', 'Visite annulée.');
    }
}
