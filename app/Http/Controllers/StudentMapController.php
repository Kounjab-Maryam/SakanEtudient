<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StudentMapController extends Controller
{
    /** Centres de villes, utilisés seulement quand un logement n'a pas de coordonnées (position approximative). */
    private const CITY_CENTERS = [
        'marrakech' => [31.6295, -7.9811], 'casablanca' => [33.5731, -7.5898], 'rabat' => [34.0209, -6.8416],
        'fes' => [34.0331, -5.0003], 'fès' => [34.0331, -5.0003], 'tanger' => [35.7595, -5.8340],
        'agadir' => [30.4278, -9.5981], 'oujda' => [34.6814, -1.9086], 'meknes' => [33.8935, -5.5473],
        'meknès' => [33.8935, -5.5473], 'tetouan' => [35.5785, -5.3684], 'tétouan' => [35.5785, -5.3684],
        'kenitra' => [34.2610, -6.5802], 'kénitra' => [34.2610, -6.5802], 'el jadida' => [33.2316, -8.5007],
        'safi' => [32.2994, -9.2372], 'beni mellal' => [32.3373, -6.3498], 'béni mellal' => [32.3373, -6.3498],
        'nador' => [35.1681, -2.9335], 'settat' => [33.0010, -7.6166], 'mohammedia' => [33.6866, -7.3830],
        'essaouira' => [31.5085, -9.7595], 'ouarzazate' => [30.9189, -6.8934], 'laayoune' => [27.1253, -13.1625],
    ];

    private function center(?string $city): ?array
    {
        return self::CITY_CENTERS[mb_strtolower(trim((string) $city))] ?? null;
    }

    public function index()
    {
        $hasListingCoords = Schema::hasColumn('listings', 'latitude') && Schema::hasColumn('listings', 'longitude');
        $hasEstCoords = Schema::hasColumn('establishments', 'latitude') && Schema::hasColumn('establishments', 'longitude');
        $nameCol = collect(['name', 'nom', 'title'])->first(fn ($c) => Schema::hasColumn('establishments', $c)) ?? 'id';
        $estCityCol = collect(['city', 'ville'])->first(fn ($c) => Schema::hasColumn('establishments', $c));

        $q = DB::table('listings as l')
            ->leftJoin('establishments as e', 'e.id', '=', 'l.establishment_id')
            ->where('l.status', 'approved')->where('l.is_available', true)
            ->select('l.id', 'l.title', 'l.price', 'l.city', 'l.neighborhood', 'l.type', 'l.establishment_id', "e.$nameCol as est_name");
        if ($hasListingCoords) $q->addSelect('l.latitude', 'l.longitude');

        $listings = $q->get()->map(function ($l) use ($hasListingCoords) {
            $lat = $hasListingCoords ? $l->latitude : null;
            $lng = $hasListingCoords ? $l->longitude : null;
            $approx = false;
            if ($lat === null || $lng === null) {
                $c = $this->center($l->city);
                if (! $c) return null;
                [$lat, $lng] = $c;
                $approx = true;
            }
            return [
                'id' => $l->id, 'title' => $l->title, 'price' => (float) $l->price, 'city' => $l->city,
                'neighborhood' => $l->neighborhood, 'type' => $l->type, 'establishment_id' => $l->establishment_id,
                'lat' => (float) $lat, 'lng' => (float) $lng, 'approx' => $approx,
            ];
        })->filter()->values();

        $eq = DB::table('establishments as e')->select('e.id', "e.$nameCol as name");
        if ($estCityCol) $eq->addSelect("e.$estCityCol as city");
        if ($hasEstCoords) $eq->addSelect('e.latitude', 'e.longitude');

        $establishments = $eq->orderBy("e.$nameCol")->get()->map(function ($e) use ($hasEstCoords) {
            $lat = $hasEstCoords ? $e->latitude : null;
            $lng = $hasEstCoords ? $e->longitude : null;
            $approx = false;
            if ($lat === null || $lng === null) {
                $c = $this->center($e->city ?? null);
                if (! $c) return null;
                [$lat, $lng] = $c;
                $approx = true;
            }
            return ['id' => $e->id, 'name' => $e->name, 'lat' => (float) $lat, 'lng' => (float) $lng, 'approx' => $approx];
        })->filter()->values();

        return view('student.map', compact('listings', 'establishments'));
    }
}
