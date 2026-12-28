<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Côté étudiant : envoyer une demande de réservation. */
class ReservationController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(auth()->user()->role === 'student', 403);

        $data = $request->validate([
            'listing_id' => 'required|integer',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date'   => 'required|date|after:start_date',
            'message'    => 'nullable|string|max:500',
        ]);

        $listing = DB::table('listings')->where('id', $data['listing_id'])->where('status', 'approved')->first();
        abort_unless($listing, 404);

        $me = auth()->id();

        $already = DB::table('reservations')
            ->where('listing_id', $listing->id)
            ->where('student_id', $me)
            ->where('status', 'pending')
            ->exists();

        if ($already) {
            return back()->with('error', 'Vous avez déjà une demande de réservation en attente pour ce logement.');
        }

        $priceCol = Schema::hasColumn('listings', 'price') ? 'price' : (Schema::hasColumn('listings', 'rent') ? 'rent' : null);

        DB::table('reservations')->insert([
            'listing_id'    => $listing->id,
            'student_id'    => $me,
            'start_date'    => $data['start_date'],
            'end_date'      => $data['end_date'],
            'monthly_price' => $priceCol ? $listing->{$priceCol} : null,
            'status'        => 'pending',
            'message'       => $data['message'] ?? null,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        return back()->with('success', 'Votre demande de réservation a été envoyée au propriétaire.');
    }
}
