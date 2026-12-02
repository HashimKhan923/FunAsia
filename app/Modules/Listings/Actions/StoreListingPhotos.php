<?php

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingPhoto;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Saves uploaded photos for a listing.
 *
 * Every image is decoded and re-encoded as WebP. Re-encoding drops all metadata,
 * including the GPS position phones embed in photos (master plan, section 7),
 * and normalises size: at most `max_edge_px` on the long edge, plus a thumbnail.
 */
class StoreListingPhotos
{
    /**
     * @param  list<UploadedFile>  $files
     * @return list<ListingPhoto>
     *
     * @throws ValidationException
     */
    public function handle(Listing $listing, array $files): array
    {
        $config = config('funasia.listings.photos');
        $existing = $listing->photos()->count();
        $max = $listing->user?->photoLimit() ?? $config['max_count'];

        if ($existing + count($files) > $max) {
            throw ValidationException::withMessages([
                'photos' => __('You can add up to :count photos.', ['count' => $max]),
            ]);
        }

        $saved = [];

        foreach ($files as $index => $file) {
            $image = $this->decode($file);

            $full = $this->fit($image, $config['max_edge_px']);
            $thumb = $this->fit($image, $config['thumb_edge_px']);

            $base = "listings/{$listing->id}/".Str::ulid()->toBase32();
            $disk = Storage::disk($config['disk']);
            $disk->put("{$base}.webp", $this->webp($full, 82));
            $disk->put("{$base}-thumb.webp", $this->webp($thumb, 75));

            $saved[] = $listing->photos()->create([
                'disk' => $config['disk'],
                'path' => "{$base}.webp",
                'thumb_path' => "{$base}-thumb.webp",
                'width' => imagesx($full),
                'height' => imagesy($full),
                'sort_order' => $existing + $index,
            ]);
        }

        return $saved;
    }

    /**
     * @throws ValidationException
     */
    private function decode(UploadedFile $file): GdImage
    {
        $path = $file->getRealPath();
        $contents = $path !== false ? file_get_contents($path) : false;
        $image = $contents !== false && $contents !== '' ? @imagecreatefromstring($contents) : false;

        if ($image === false) {
            throw ValidationException::withMessages([
                'photos' => __('":name" could not be read as an image. Use a JPG, PNG or WebP photo.', ['name' => $file->getClientOriginalName()]),
            ]);
        }

        return $this->applyExifOrientation($image, (string) $path);
    }

    /**
     * Phone cameras store rotation in EXIF instead of rotating pixels. Since EXIF is
     * discarded on re-encode, apply the rotation to the pixels first.
     */
    private function applyExifOrientation(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $angle = match ($orientation) {
            3 => 180,
            6 => 270, // imagerotate turns counter-clockwise; 6 means "rotate 90° clockwise"
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated !== false ? $rotated : $image;
    }

    private function fit(GdImage $image, int $maxEdge): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxEdge / max($width, $height));

        if ($scale >= 1) {
            return $image;
        }

        $scaled = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)), IMG_BICUBIC);

        return $scaled !== false ? $scaled : $image;
    }

    private function webp(GdImage $image, int $quality): string
    {
        ob_start();
        imagewebp($image, null, $quality);

        return (string) ob_get_clean();
    }
}
