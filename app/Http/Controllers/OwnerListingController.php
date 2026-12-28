<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OwnerListingController extends Controller
{
    private const TYPES = ['chambre', 'studio', 'appartement', 'colocation'];

    public function index(Request $request)
    {
        $this->ensureOwner($request);
        $listings = $this->ownerListings($request->user()->id);
        return view('owner.listings.index', compact('listings'));
    }

    public function create(Request $request)
    {
        $this->ensureOwner($request);
        return view('owner.listings.create', $this->formData());
    }

    public function store(Request $request)
    {
        $this->ensureOwner($request);
        $data = $this->validated($request);

        $listingId = DB::table('listings')->insertGetId([
            'user_id'          => $request->user()->id,
            'establishment_id' => $data['establishment_id'],
            'title'            => $data['title'],
            'description'      => $data['description'] ?? '',
            'type'             => $data['type'],
            'price'            => $data['price'],
            'city'             => $data['city'],
            'neighborhood'     => $data['neighborhood'],
            'address'          => $data['address'] ?: $data['neighborhood'] . ', ' . $data['city'],
            'surface'          => $data['surface'] ?? 0,
            'rooms'            => $data['rooms'] ?? 0,
            'is_available'     => true,
            'status'           => 'pending',
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        $this->saveImages($request, $listingId);

        return redirect()->route('owner.listings.index')
            ->with('status', 'Annonce enregistrée. Elle sera visible par les étudiants après validation par un administrateur.');
    }

    public function edit(Request $request, int $id)
    {
        $this->ensureOwner($request);
        $listing = $this->findOwn($request, $id);
        $images = DB::table('listing_images')->where('listing_id', $id)->get();

        return view('owner.listings.edit', array_merge($this->formData(), compact('listing', 'images')));
    }

    public function update(Request $request, int $id)
    {
        $this->ensureOwner($request);
        $this->findOwn($request, $id);
        $data = $this->validated($request);

        DB::table('listings')->where('id', $id)->update([
            'establishment_id' => $data['establishment_id'],
            'title'            => $data['title'],
            'description'      => $data['description'] ?? '',
            'type'             => $data['type'],
            'price'            => $data['price'],
            'city'             => $data['city'],
            'neighborhood'     => $data['neighborhood'],
            'address'          => $data['address'] ?: $data['neighborhood'] . ', ' . $data['city'],
            'surface'          => $data['surface'] ?? 0,
            'rooms'            => $data['rooms'] ?? 0,
            'updated_at'       => now(),
        ]);

        $this->saveImages($request, $id);

        return redirect()->route('owner.listings.index')->with('status', 'Annonce mise à jour.');
    }

    public function toggle(Request $request, int $id)
    {
        $this->ensureOwner($request);
        $listing = $this->findOwn($request, $id);

        DB::table('listings')->where('id', $id)->update([
            'is_available' => ! $listing->is_available,
            'updated_at'   => now(),
        ]);

        return redirect()->route('owner.listings.index')->with(
            'status',
            $listing->is_available ? 'Annonce marquée comme indisponible.' : 'Annonce marquée comme disponible.'
        );
    }

    public function destroy(Request $request, int $id)
    {
        $this->ensureOwner($request);
        $this->findOwn($request, $id);

        $images = DB::table('listing_images')->where('listing_id', $id)->get();
        foreach ($images as $img) {
            Storage::disk('public')->delete($img->image_path);
        }
        DB::table('listing_images')->where('listing_id', $id)->delete();

        DB::table('listings')->where('id', $id)->delete();

        return redirect()->route('owner.listings.index')->with('status', 'Annonce supprimée.');
    }

    public function stats(Request $request)
    {
        $this->ensureOwner($request);
        $rows = $this->ownerListings($request->user()->id);

        $totals = [
            'Annonces'            => $rows->count(),
            'Approuvées'          => $rows->where('status', 'approved')->count(),
            'En attente'          => $rows->where('status', 'pending')->count(),
            'Refusées'            => $rows->where('status', 'rejected')->count(),
            'Favoris reçus'       => (int) $rows->sum('favorites_count'),
            'Conversations'       => (int) $rows->sum('conversations_count'),
            'Demandes de visite'  => (int) $rows->sum('requests_count'),
        ];

        return view('owner.stats', compact('rows', 'totals'));
    }

    private function ensureOwner(Request $request): void
    {
        abort_unless($request->user()->role === 'owner', 403, 'Espace réservé aux propriétaires.');
    }

    private function findOwn(Request $request, int $id)
    {
        $listing = DB::table('listings')
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_if(! $listing, 404);

        return $listing;
    }

    private function ownerListings(int $ownerId)
    {
        return DB::table('listings')
            ->leftJoin('establishments', 'establishments.id', '=', 'listings.establishment_id')
            // Ajout de la jointure pour l'image principale
            ->leftJoin('listing_images', function($join) {
                $join->on('listings.id', '=', 'listing_images.listing_id')
                     ->where('listing_images.is_primary', '=', true);
            })
            ->where('listings.user_id', $ownerId)
            // Ajout de l'image dans la sélection
            ->select('listings.*', 'establishments.name as establishment_name', 'listing_images.image_path as primary_image')
            ->selectSub(
                DB::table('favorites')->selectRaw('count(*)')->whereColumn('favorites.listing_id', 'listings.id'),
                'favorites_count'
            )
            ->selectSub(
                DB::table('conversations')->selectRaw('count(*)')->whereColumn('conversations.listing_id', 'listings.id'),
                'conversations_count'
            )
            ->selectSub(
                DB::table('visit_requests')->selectRaw('count(*)')->whereColumn('visit_requests.listing_id', 'listings.id'),
                'requests_count'
            )
            ->orderByDesc('listings.created_at')
            ->get();
    }

    private function formData(): array
    {
        $establishments = DB::table('establishments')->orderBy('city')->orderBy('name')->get(['id', 'name', 'city']);
        $cities = $establishments->pluck('city')->unique()->sort()->values();

        return [
            'establishments' => $establishments,
            'cities'         => $cities,
            'types'          => ['chambre' => 'Chambre', 'studio' => 'Studio', 'appartement' => 'Appartement', 'colocation' => 'Colocation'],
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title'            => ['required', 'string', 'max:150'],
            'description'      => ['nullable', 'string', 'max:2000'],
            'type'             => ['required', 'in:' . implode(',', self::TYPES)],
            'price'            => ['required', 'integer', 'min:0', 'max:100000'],
            'city'             => ['required', 'string', 'max:100'],
            'neighborhood'     => ['required', 'string', 'max:100'],
            'address'          => ['nullable', 'string', 'max:255'],
            'surface'          => ['nullable', 'integer', 'min:1', 'max:1000'],
            'rooms'            => ['nullable', 'integer', 'min:1', 'max:50'],
            'establishment_id' => ['required', 'integer', 'exists:establishments,id'],
            'images.*'         => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'title.required'            => 'Donnez un titre à votre annonce.',
            'type.required'             => 'Choisissez un type de logement.',
            'type.in'                   => 'Type de logement non valide.',
            'price.required'            => 'Indiquez le loyer mensuel.',
            'price.integer'             => 'Le loyer doit être un nombre entier.',
            'city.required'             => 'Choisissez une ville.',
            'neighborhood.required'     => 'Indiquez le quartier.',
            'establishment_id.required' => 'Choisissez l\'établissement le plus proche.',
            'establishment_id.exists'   => 'Établissement non valide.',
            'surface.integer'           => 'La surface doit être un nombre entier.',
            'rooms.integer'             => 'Le nombre de pièces doit être un nombre entier.',
            'images.*.image'            => 'Le fichier doit être une image.',
            'images.*.max'              => 'Chaque image ne doit pas dépasser 2 Mo.',
        ]);
    }

    private function saveImages(Request $request, int $listingId): void
    {
        if ($request->hasFile('images')) {
            $hasPrimary = DB::table('listing_images')->where('listing_id', $listingId)->where('is_primary', true)->exists();

            foreach ($request->file('images') as $file) {
                $path = $file->store('listings', 'public');

                DB::table('listing_images')->insert([
                    'listing_id' => $listingId,
                    'image_path' => $path,
                    'is_primary' => !$hasPrimary,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $hasPrimary = true;
            }
        }
    }
}
