<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OwnerReservationController extends Controller
{
    /** Réservations reçues sur MES annonces. */
    private function mine()
    {
        return DB::table('reservations')
            ->join('listings', 'listings.id', '=', 'reservations.listing_id')
            ->leftJoin('users', 'users.id', '=', 'reservations.student_id')
            ->where('listings.user_id', auth()->id());
    }

    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');

        $counts = $this->mine()
            ->select('reservations.status', DB::raw('COUNT(*) as n'))
            ->groupBy('reservations.status')
            ->pluck('n', 'status');

        $query = $this->mine()
            ->select(
                'reservations.*',
                'listings.title as listing_title',
                'users.name as student_name',
                'users.email as student_email'
            )
            ->orderByDesc('reservations.created_at');

        if (Schema::hasColumn('users', 'phone')) {
            $query->addSelect('users.phone as student_phone');
        }

        if (in_array($status, ['pending', 'accepted', 'refused', 'cancelled'], true)) {
            $query->where('reservations.status', $status);
        }

        return view('owner.reservations', [
            'reservations' => $query->paginate(10)->withQueryString(),
            'status'       => $status,
            'counts'       => $counts,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'decision'   => 'required|in:accepted,refused',
            'owner_note' => 'nullable|string|max:500',
        ]);

        $res = $this->mine()->where('reservations.id', $id)->select('reservations.*')->first();
        abort_unless($res, 404);

        if ($res->status !== 'pending') {
            return back()->with('error', 'Cette réservation a déjà été traitée.');
        }

        if ($data['decision'] === 'accepted') {
            $overlap = DB::table('reservations')
                ->where('listing_id', $res->listing_id)
                ->where('status', 'accepted')
                ->where('id', '!=', $id)
                ->where('start_date', '<=', $res->end_date)
                ->where('end_date', '>=', $res->start_date)
                ->exists();

            if ($overlap) {
                return back()->with('error', 'Ces dates chevauchent une autre réservation déjà acceptée pour ce logement.');
            }
        }

        DB::table('reservations')->where('id', $id)->update([
            'status'     => $data['decision'],
            'owner_note' => $data['owner_note'] ?? null,
            'decided_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', $data['decision'] === 'accepted' ? 'Réservation acceptée.' : 'Réservation refusée.');
    }
}
