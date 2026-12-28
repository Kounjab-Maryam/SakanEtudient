<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerRequestController extends Controller
{
    // Demandes de visite reçues
    public function index(Request $request)
    {
        $this->ensureOwner($request);

        $requests = DB::table('visit_requests')
            ->join('listings', 'listings.id', '=', 'visit_requests.listing_id')
            ->join('users as student', 'student.id', '=', 'visit_requests.student_id')
            ->where('listings.user_id', $request->user()->id)
            ->orderByRaw("case when visit_requests.status = 'pending' then 0 else 1 end")
            ->orderByDesc('visit_requests.created_at')
            ->select(
                'visit_requests.*',
                'listings.title as listing_title',
                'student.name as student_name',
                'student.phone as student_phone'
            )
            ->get()
            ->map(function ($r) {
                $r->whatsapp = $this->whatsapp(
                    $r->student_phone,
                    'Bonjour, je vous écris au sujet de votre demande de visite pour « ' . $r->listing_title . ' » sur SakanEtudiant.'
                );
                return $r;
            });

        return view('owner.requests.index', compact('requests'));
    }

    // Accepter ou refuser
    public function update(Request $request, int $id)
    {
        $this->ensureOwner($request);

        $data = $request->validate(['status' => ['required', 'in:accepted,rejected']]);

        $allowed = DB::table('visit_requests')
            ->join('listings', 'listings.id', '=', 'visit_requests.listing_id')
            ->where('visit_requests.id', $id)
            ->where('listings.user_id', $request->user()->id)
            ->where('visit_requests.status', 'pending')
            ->exists();

        abort_unless($allowed, 404);

        DB::table('visit_requests')->where('id', $id)->update([
            'status'     => $data['status'],
            'updated_at' => now(),
        ]);

        return redirect()->route('owner.requests.index')->with(
            'status',
            $data['status'] === 'accepted' ? 'Demande acceptée.' : 'Demande refusée.'
        );
    }

    private function ensureOwner(Request $request): void
    {
        abort_unless($request->user()->role === 'owner', 403, 'Espace réservé aux propriétaires.');
    }

    private function whatsapp(?string $phone, string $text): ?string
    {
        if (empty($phone)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($digits, '0')) {
            $digits = '212' . substr($digits, 1);
        }

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($text);
    }
}
