<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OwnerVerificationController extends Controller
{
    public function index()
    {
        $verification = DB::table('owner_verifications')->where('user_id', auth()->id())->first();

        return view('owner.verification', compact('verification'));
    }

    public function store(Request $request)
    {
        $me = auth()->id();
        $current = DB::table('owner_verifications')->where('user_id', $me)->first();

        if ($current && $current->status === 'pending') {
            return back()->with('error', 'Votre dossier est déjà en cours d\'examen.');
        }
        if ($current && $current->status === 'approved') {
            return back()->with('error', 'Votre compte est déjà vérifié.');
        }

        $data = $request->validate([
            'full_name'             => 'required|string|max:150',
            'id_number'             => 'required|string|max:50',
            'phone'                 => 'nullable|string|max:30',
            'establishment_name'    => 'required|string|max:190',
            'establishment_address' => 'required|string|max:255',
            'id_document'           => 'required|file|mimes:jpg,jpeg,png,pdf|max:4096',
            'proof_document'        => 'required|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        // Documents sensibles : stockés sur le disque privé (jamais accessibles par URL publique)
        $idPath    = $request->file('id_document')->store("verifications/{$me}", 'local');
        $proofPath = $request->file('proof_document')->store("verifications/{$me}", 'local');

        if ($current) {
            Storage::disk('local')->delete(array_filter([$current->id_document, $current->proof_document]));
        }

        $payload = [
            'full_name'             => $data['full_name'],
            'id_number'             => $data['id_number'],
            'phone'                 => $data['phone'] ?? null,
            'establishment_name'    => $data['establishment_name'],
            'establishment_address' => $data['establishment_address'],
            'id_document'           => $idPath,
            'proof_document'        => $proofPath,
            'status'                => 'pending',
            'admin_note'            => null,
            'reviewed_at'           => null,
            'updated_at'            => now(),
        ];

        if ($current) {
            DB::table('owner_verifications')->where('user_id', $me)->update($payload);
        } else {
            DB::table('owner_verifications')->insert($payload + ['user_id' => $me, 'created_at' => now()]);
        }

        return redirect()->route('owner.verification')->with('success', 'Dossier envoyé. L\'administrateur va l\'examiner.');
    }
}
