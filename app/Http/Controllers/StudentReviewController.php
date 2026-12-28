<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentReviewController extends Controller
{
    /** Un avis reste modifiable 30 jours, tant que le propriétaire n'a pas répondu. */
    public const EDIT_DAYS = 30;

    private function guard(): void
    {
        abort_unless(auth()->user()->role === 'student', 403);
    }

    public function index()
    {
        $this->guard();

        $reviews = DB::table('reviews as r')
            ->join('listings as l', 'l.id', '=', 'r.listing_id')
            ->where('r.student_id', auth()->id())
            ->select('r.*', 'l.title as listing_title', 'l.city as listing_city')
            ->orderByDesc('r.created_at')
            ->get()
            ->map(function ($r) {
                $r->editable = empty($r->owner_reply)
                    && \Illuminate\Support\Carbon::parse($r->created_at)->gte(now()->subDays(self::EDIT_DAYS));
                return $r;
            });

        return view('student.reviews', ['reviews' => $reviews, 'editDays' => self::EDIT_DAYS]);
    }

    /** Publier un avis sur un logement (un seul par logement ; s'il existe déjà, il est mis à jour selon les règles). */
    public function store(Request $request)
    {
        $this->guard();

        $data = $request->validate([
            'listing_id' => 'required|integer|exists:listings,id',
            'rating'     => 'required|integer|min:1|max:5',
            'comment'    => 'nullable|string|max:1000',
        ], [
            'rating.required' => 'Choisissez une note de 1 à 5 étoiles.',
        ]);

        $listing = DB::table('listings')->where('id', $data['listing_id'])->where('status', 'approved')->first();
        if (! $listing) {
            return back()->withErrors(['rating' => 'Ce logement n\'est pas disponible.']);
        }

        $existing = DB::table('reviews')
            ->where('listing_id', $data['listing_id'])->where('student_id', auth()->id())->first();

        if ($existing) {
            if (! empty($existing->owner_reply)) {
                return back()->withErrors(['rating' => 'Le propriétaire a déjà répondu : votre avis ne peut plus être modifié.']);
            }
            if (\Illuminate\Support\Carbon::parse($existing->created_at)->lt(now()->subDays(self::EDIT_DAYS))) {
                return back()->withErrors(['rating' => 'Votre avis a plus de ' . self::EDIT_DAYS . ' jours : il ne peut plus être modifié.']);
            }
            DB::table('reviews')->where('id', $existing->id)->update([
                'rating' => $data['rating'], 'comment' => $data['comment'] ?? null, 'updated_at' => now(),
            ]);
            return back()->with('success', 'Votre avis a été mis à jour.');
        }

        DB::table('reviews')->insert([
            'listing_id' => $data['listing_id'],
            'student_id' => auth()->id(),
            'rating'     => $data['rating'],
            'comment'    => $data['comment'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Merci ! Votre avis a été publié.');
    }

    public function update(Request $request, int $id)
    {
        $this->guard();

        $data = $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $review = DB::table('reviews')->where('id', $id)->where('student_id', auth()->id())->first();
        abort_unless($review, 404);

        if (! empty($review->owner_reply)) {
            return back()->withErrors(['rating' => 'Le propriétaire a déjà répondu : cet avis ne peut plus être modifié.']);
        }
        if (\Illuminate\Support\Carbon::parse($review->created_at)->lt(now()->subDays(self::EDIT_DAYS))) {
            return back()->withErrors(['rating' => 'Cet avis a plus de ' . self::EDIT_DAYS . ' jours : il ne peut plus être modifié.']);
        }

        DB::table('reviews')->where('id', $id)->update([
            'rating'     => $data['rating'],
            'comment'    => $data['comment'] ?? null,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Avis mis à jour.');
    }

    public function destroy(int $id)
    {
        $this->guard();

        $deleted = DB::table('reviews')->where('id', $id)->where('student_id', auth()->id())->delete();
        abort_unless($deleted, 404);

        return back()->with('success', 'Avis supprimé.');
    }
}
