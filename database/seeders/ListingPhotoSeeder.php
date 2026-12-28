<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/*
 * Ajoute des photos aux annonces qui n'en ont pas encore.
 *
 * 1) Mets quelques vraies photos (jpg, png, webp) dans :  storage/app/seed-photos
 * 2) Lance :  php artisan db:seed --class=ListingPhotoSeeder
 *
 * S'il n'y a aucune photo dans ce dossier, des images de remplacement (SVG) sont créées.
 * Les annonces qui ont déjà des photos ne sont pas modifiées.
 */
class ListingPhotoSeeder extends Seeder
{
    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

    public function run(): void
    {
        $userDir = storage_path('app/seed-photos');
        File::ensureDirectoryExists($userDir);

        $files = $this->imagesIn($userDir);

        if ($files->isEmpty()) {
            $this->command->warn('Aucune photo dans ' . $userDir . ' : des images de remplacement sont utilisées.');
            $files = $this->placeholders(storage_path('app/seed-photos-placeholder'));
        }

        $listings = DB::table('listings')->orderBy('id')->pluck('id');
        $offset = 0;
        $added = 0;

        foreach ($listings as $listingId) {
            // Annonce qui a déjà des photos : on ne touche à rien
            if (DB::table('listing_images')->where('listing_id', $listingId)->exists()) {
                continue;
            }

            // 3 photos par annonce, en tournant sur les images disponibles
            $perListing = min(3, $files->count());

            for ($k = 0; $k < $perListing; $k++) {
                $file = $files[($offset + $k) % $files->count()];
                $extension = strtolower($file->getExtension());
                $path = 'listings/seed_' . $listingId . '_' . $k . '.' . $extension;

                Storage::disk('public')->put($path, File::get($file->getPathname()));

                DB::table('listing_images')->insert([
                    'listing_id' => $listingId,
                    'image_path' => $path,
                    'is_primary' => $k === 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $added++;
            }

            $offset++;
        }

        $this->command->info($added . ' photo(s) ajoutée(s).');
    }

    private function imagesIn(string $dir)
    {
        return collect(File::files($dir))
            ->filter(fn ($f) => in_array(strtolower($f->getExtension()), self::EXTENSIONS, true))
            ->values();
    }

    // Images SVG simples, sans extension PHP particulière
    private function placeholders(string $dir)
    {
        File::ensureDirectoryExists($dir);

        $items = [
            ['Chambre',       '#3f7a63', '#1d3a2f'],
            ['Salon',         '#2d5a4a', '#6b7a74'],
            ['Cuisine',       '#1d3a2f', '#3f7a63'],
            ['Salle de bain', '#6b7a74', '#2d5a4a'],
        ];

        foreach ($items as $n => [$label, $c1, $c2]) {
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="500" viewBox="0 0 800 500">'
                . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
                . '<stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/>'
                . '</linearGradient></defs>'
                . '<rect width="800" height="500" fill="url(#g)"/>'
                . '<text x="400" y="270" font-family="Arial, sans-serif" font-size="56" font-weight="700" '
                . 'fill="#ffffff" text-anchor="middle">' . $label . '</text>'
                . '</svg>';

            File::put($dir . DIRECTORY_SEPARATOR . 'placeholder-' . ($n + 1) . '.svg', $svg);
        }

        return $this->imagesIn($dir);
    }
}
