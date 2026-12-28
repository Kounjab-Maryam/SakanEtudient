<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerReviewController extends Controller
{
    /** Avis laissés sur MES annonces. */
    private function mine()
    {
        return DB::table('reviews')
            ->join('listings', 'listings.id', '=', 'reviews.listing_id')
            ->leftJoin('users', 'users.id', '=', 'reviews.student_id')
            ->where('listings.user_id', auth()->id());
    }

    public function index(Request $request)
    {
        $filter = $request->query('filter', 'all');

        $summary = $this->mine()
            ->selectRaw('COUNT(*) as total, AVG(reviews.rating) as average, SUM(reviews.owner_reply IS NULL) as unanswered')
            ->first();

        $distribution = $this->mine()
            ->select('reviews.rating', DB::raw('COUNT(*) as n'))
            ->groupBy('reviews.rating')
            ->pluck('n', 'rating');

        $query = $this->mine()
            ->select('reviews.*', 'listings.title as listing_title', 'users.name as student_name')
            ->orderByDesc('reviews.created_at');

        if ($filter === 'unanswered') {
            $query->whereNull('reviews.owner_reply');
        }

        return view('owner.reviews', [
            'reviews'      => $query->paginate(10)->withQueryString(),
            'filter'       => $filter,
            'total'        => (int) ($summary->total ?? 0),
            'average'      => $summary->average ? round($summary->average, 1) : null,
            'unanswered'   => (int) ($summary->unanswered ?? 0),
            'distribution' => $distribution,
        ]);
    }

    public function reply(Request $request, int $id)
    {
        $data = $request->validate(['owner_reply' => 'required|string|max:1000']);

        $review = $this->mine()->where('reviews.id', $id)->select('reviews.id')->first();
        abort_unless($review, 404);

        DB::table('reviews')->where('id', $id)->update([
            'owner_reply' => $data['owner_reply'],
            'replied_at'  => now(),
            'updated_at'  => now(),
        ]);

        return back()->with('success', 'Votre réponse a été publiée.');
    }
}
