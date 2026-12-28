<?php

namespace App\Http\Controllers;

use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminVerificationController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');

        $query = DB::table('owner_verifications')
            ->leftJoin('users', 'users.id', '=', 'owner_verifications.user_id')
            ->select('owner_verifications.*', 'users.name as user_name', 'users.email as user_email')
            ->orderByDesc('owner_verifications.updated_at');

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('owner_verifications.status', $status);
        }

        return view('admin.verifications', [
            'verifications' => $query->paginate(10)->withQueryString(),
            'status'        => $status,
            'counts'        => DB::table('owner_verifications')->select('status', DB::raw('COUNT(*) as n'))->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function decide(Request $request, int $id)
    {
        $data = $request->validate([
            'decision'   => 'required|in:approved,rejected',
            'admin_note' => 'nullable|string|max:500|required_if:decision,rejected',
        ]);

        $v = DB::table('owner_verifications')->where('id', $id)->first();
        abort_unless($v, 404);

        DB::table('owner_verifications')->where('id', $id)->update([
            'status'      => $data['decision'],
            'admin_note'  => $data['admin_note'] ?? null,
            'reviewed_at' => now(),
            'updated_at'  => now(),
        ]);

        ActivityLog::record('verification.' . $data['decision'], "Vérification #{$id} : " . ($data['decision'] === 'approved' ? 'approuvée' : 'refusée'));

        return back()->with('success', $data['decision'] === 'approved' ? 'Compte propriétaire vérifié.' : 'Dossier refusé.');
    }

    /** Affiche un document (pièce d'identité ou justificatif) : réservé à l'administrateur. */
    public function document(int $id, string $type)
    {
        abort_unless(in_array($type, ['id', 'proof'], true), 404);

        $v = DB::table('owner_verifications')->where('id', $id)->first();
        abort_unless($v, 404);

        $path = $type === 'id' ? $v->id_document : $v->proof_document;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
