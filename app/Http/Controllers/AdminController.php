<?php

namespace App\Http\Controllers;

use App\Models\Candidature;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    // =====================================================
    //  CANDIDATURES (code d'origine, inchangé)
    // =====================================================

    public function index()
    {
        $candidatures = Candidature::with('etudiant', 'documents')->latest()->get();
        return view('admin.candidatures', compact('candidatures'));
    }

    public function valider(Candidature $candidature)
    {
        $candidature->update(['statut' => 'validee']);
        return back()->with('success', 'Candidature validée.');
    }

    public function rejeter(Candidature $candidature)
    {
        $candidature->update(['statut' => 'rejetee']);
        return back()->with('success', 'Candidature rejetée.');
    }

    public function notes(Request $request, Candidature $candidature)
    {
        $request->validate([
            'note_ecrit' => 'nullable|numeric|min:0|max:20',
            'note_oral'  => 'nullable|numeric|min:0|max:20',
        ]);
        $candidature->update($request->only('note_ecrit', 'note_oral'));
        return back()->with('success', 'Notes enregistrées.');
    }

    // =====================================================
    //  ANNONCES : valider / refuser / supprimer
    // =====================================================

    public function listings(Request $request)
    {
        $this->ensureAdmin($request);

        $status = $request->query('status', 'pending');

        $listings = DB::table('listings')
            ->join('users', 'users.id', '=', 'listings.user_id')
            ->leftJoin('establishments', 'establishments.id', '=', 'listings.establishment_id')
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true),
                fn ($q) => $q->where('listings.status', $status))
            ->select(
                'listings.*',
                'users.name as owner_name',
                'users.phone as owner_phone',
                'establishments.name as establishment_name'
            )
            ->orderByDesc('listings.created_at')
            ->paginate(10)
            ->withQueryString();

        $counts = DB::table('listings')
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        // Photos des annonces affichées (groupées par annonce)
        $images = DB::table('listing_images')
            ->whereIn('listing_id', $listings->getCollection()->pluck('id'))
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get()
            ->groupBy('listing_id');

        return view('admin.listings', compact('listings', 'status', 'counts', 'images'));
    }

    public function approveListing(Request $request, int $id)
    {
        return $this->setListingStatus($request, $id, 'approved', 'Annonce approuvée : elle est visible par les étudiants.');
    }

    public function rejectListing(Request $request, int $id)
    {
        return $this->setListingStatus($request, $id, 'rejected', 'Annonce refusée.');
    }

    public function destroyListing(Request $request, int $id)
    {
        $this->ensureAdmin($request);

        foreach (DB::table('listing_images')->where('listing_id', $id)->pluck('image_path') as $path) {
            Storage::disk('public')->delete($path);
        }

        DB::table('listings')->where('id', $id)->delete();

        return back()->with('status', 'Annonce supprimée.');
    }

    private function setListingStatus(Request $request, int $id, string $status, string $message)
    {
        $this->ensureAdmin($request);

        abort_unless(DB::table('listings')->where('id', $id)->exists(), 404);

        DB::table('listings')->where('id', $id)->update([
            'status'     => $status,
            'updated_at' => now(),
        ]);

        return back()->with('status', $message);
    }

    // =====================================================
    //  UTILISATEURS
    // =====================================================

    public function users(Request $request)
    {
        $this->ensureAdmin($request);

        $role = $request->query('role');
        $q = trim((string) $request->query('q', ''));

        $users = DB::table('users')
            ->when(in_array($role, ['student', 'owner', 'admin'], true), fn ($qq) => $qq->where('role', $role))
            ->when($q !== '', function ($qq) use ($q) {
                $qq->where(function ($w) use ($q) {
                    $w->where('name', 'like', '%' . $q . '%')->orWhere('email', 'like', '%' . $q . '%');
                });
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $roleCounts = DB::table('users')
            ->select('role', DB::raw('count(*) as total'))
            ->groupBy('role')
            ->pluck('total', 'role');

        return view('admin.users', compact('users', 'role', 'q', 'roleCounts'));
    }

    public function destroyUser(Request $request, int $id)
    {
        $this->ensureAdmin($request);

        abort_if($id === (int) $request->user()->id, 403, 'Vous ne pouvez pas supprimer votre propre compte.');

        $user = DB::table('users')->where('id', $id)->first();
        abort_if(! $user, 404);
        abort_if($user->role === 'admin', 403, 'Un compte administrateur ne peut pas être supprimé ici.');

        // Fichiers des photos des annonces de cet utilisateur
        $paths = DB::table('listing_images')
            ->join('listings', 'listings.id', '=', 'listing_images.listing_id')
            ->where('listings.user_id', $id)
            ->pluck('listing_images.image_path');

        try {
            DB::table('users')->where('id', $id)->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'Impossible de supprimer ce compte : des données y sont encore liées.');
        }

        foreach ($paths as $path) {
            Storage::disk('public')->delete($path);
        }

        return back()->with('status', 'Compte supprimé.');
    }

    // =====================================================
    //  ÉTABLISSEMENTS
    // =====================================================

    public function establishments(Request $request)
    {
        $this->ensureAdmin($request);

        $q = trim((string) $request->query('q', ''));
        $city = $request->query('city');

        $establishments = DB::table('establishments')
            ->when($q !== '', fn ($qq) => $qq->where('name', 'like', '%' . $q . '%'))
            ->when($city, fn ($qq) => $qq->where('city', $city))
            ->select('establishments.*')
            ->selectSub(
                DB::table('listings')->selectRaw('count(*)')->whereColumn('listings.establishment_id', 'establishments.id'),
                'listings_count'
            )
            ->orderBy('city')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $cities = DB::table('establishments')->distinct()->orderBy('city')->pluck('city');

        return view('admin.establishments', compact('establishments', 'cities', 'q', 'city'));
    }

    public function storeEstablishment(Request $request)
    {
        $this->ensureAdmin($request);

        $data = $this->validatedEstablishment($request);

        DB::table('establishments')->insert([
            'name'       => $data['name'],
            'city'       => $data['city'],
            'address'    => $data['address'] ?: $data['city'],
            'type'       => $data['type'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.establishments.index')->with('status', 'Établissement ajouté.');
    }

    public function editEstablishment(Request $request, int $id)
    {
        $this->ensureAdmin($request);

        $establishment = DB::table('establishments')->where('id', $id)->first();
        abort_if(! $establishment, 404);

        return view('admin.establishment-edit', compact('establishment'));
    }

    public function updateEstablishment(Request $request, int $id)
    {
        $this->ensureAdmin($request);

        abort_unless(DB::table('establishments')->where('id', $id)->exists(), 404);

        $data = $this->validatedEstablishment($request, $id);

        DB::table('establishments')->where('id', $id)->update([
            'name'       => $data['name'],
            'city'       => $data['city'],
            'address'    => $data['address'] ?: $data['city'],
            'type'       => $data['type'],
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.establishments.index')->with('status', 'Établissement mis à jour.');
    }

    public function destroyEstablishment(Request $request, int $id)
    {
        $this->ensureAdmin($request);

        $linked = DB::table('listings')->where('establishment_id', $id)->count();
        if ($linked > 0) {
            return back()->with('error', "Impossible de supprimer : {$linked} annonce(s) sont rattachées à cet établissement.");
        }

        DB::table('establishments')->where('id', $id)->delete();

        return back()->with('status', 'Établissement supprimé.');
    }

    private function validatedEstablishment(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name'    => ['required', 'string', 'max:150', 'unique:establishments,name' . ($ignoreId ? ',' . $ignoreId : '')],
            'city'    => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'type'    => ['required', 'in:École,Faculté'],
        ], [
            'name.required' => 'Indiquez le nom de l\'établissement.',
            'name.unique'   => 'Cet établissement existe déjà.',
            'city.required' => 'Indiquez la ville.',
            'type.required' => 'Choisissez un type.',
            'type.in'       => 'Type non valide.',
        ]);
    }

    // =====================================================
    //  STATISTIQUES
    // =====================================================

    public function stats(Request $request)
    {
        $this->ensureAdmin($request);

        $totals = [
            'Utilisateurs'       => DB::table('users')->count(),
            'Étudiants'          => DB::table('users')->where('role', 'student')->count(),
            'Propriétaires'      => DB::table('users')->where('role', 'owner')->count(),
            'Annonces'           => DB::table('listings')->count(),
            'Approuvées'         => DB::table('listings')->where('status', 'approved')->count(),
            'En attente'         => DB::table('listings')->where('status', 'pending')->count(),
            'Établissements'     => DB::table('establishments')->count(),
            'Favoris'            => DB::table('favorites')->count(),
            'Conversations'      => DB::table('conversations')->count(),
            'Demandes de visite' => DB::table('visit_requests')->count(),
            'Colocations'        => DB::table('roommate_posts')->count(),
        ];

        $byCity = DB::table('listings')
            ->where('status', 'approved')
            ->select('city', DB::raw('count(*) as total'), DB::raw('round(avg(price)) as avg_price'))
            ->groupBy('city')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $byType = DB::table('listings')
            ->where('status', 'approved')
            ->select('type', DB::raw('count(*) as total'), DB::raw('round(avg(price)) as avg_price'))
            ->groupBy('type')
            ->orderByDesc('total')
            ->get();

        $topEstablishments = DB::table('establishments')
            ->join('listings', 'listings.establishment_id', '=', 'establishments.id')
            ->where('listings.status', 'approved')
            ->select('establishments.name', DB::raw('count(*) as total'))
            ->groupBy('establishments.id', 'establishments.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $recentUsers = DB::table('users')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get(['name', 'email', 'role', 'created_at']);

        return view('admin.stats', compact('totals', 'byCity', 'byType', 'topEstablishments', 'recentUsers'));
    }

    // =====================================================

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()->role === 'admin', 403, 'Espace réservé aux administrateurs.');
    }
}
