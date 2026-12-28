<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Côté étudiant : laisser (ou modifier) un avis sur un logement. */
class ReviewController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(auth()->user()->role === 'student', 403);

        $data = $request->validate([
            'listing_id' => 'required|integer',
            'rating'     => 'required|integer|min:1|max:5',
            'comment'    => 'nullable|string|max:600',
        ]);

        $listing = DB::table('listings')->where('id', $data['listing_id'])->where('status', 'approved')->first();
        abort_unless($listing, 404);

        $me = auth()->id();
        $existing = DB::table('reviews')->where('listing_id', $listing->id)->where('student_id', $me)->first();

        if ($existing) {
            // L'étudiant modifie son avis : on garde la réponse du propriétaire
            DB::table('reviews')->where('id', $existing->id)->update([
                'rating'     => $data['rating'],
                'comment'    => $data['comment'] ?? null,
                'updated_at' => now(),
            ]);
            return back()->with('success', 'Votre avis a été mis à jour.');
        }

        DB::table('reviews')->insert([
            'listing_id' => $listing->id,
            'student_id' => $me,
            'rating'     => $data['rating'],
            'comment'    => $data['comment'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Merci ! Votre avis a été publié.');
    }
}
