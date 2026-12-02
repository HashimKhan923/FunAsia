<?php

namespace Tests\Feature\Modules\Listings;

use App\Modules\Listings\Actions\StoreListingPhotos;
use App\Modules\Listings\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StoreListingPhotosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /**
     * A real JPEG with an EXIF segment carrying a GPS-like marker, as phones produce.
     */
    private function jpegWithExif(string $path): UploadedFile
    {
        $image = imagecreatetruecolor(800, 600);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 200, 80, 40));
        ob_start();
        imagejpeg($image);
        $jpeg = (string) ob_get_clean();

        $payload = "Exif\0\0".'GPSLatitude=32.7767;GPSLongitude=-96.7970';
        $app1 = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;
        file_put_contents($path, substr($jpeg, 0, 2).$app1.substr($jpeg, 2)); // after the SOI marker

        return new UploadedFile($path, 'phone.jpg', 'image/jpeg', null, true);
    }

    #[Test]
    public function photos_are_re_encoded_without_location_data(): void
    {
        $listing = Listing::factory()->create();
        $file = $this->jpegWithExif(tempnam(sys_get_temp_dir(), 'fa').'.jpg');
        $this->assertStringContainsString('GPSLatitude', (string) file_get_contents($file->getRealPath()));

        $photo = app(StoreListingPhotos::class)->handle($listing, [$file])[0];

        $stored = Storage::disk('public')->get($photo->path);
        $this->assertStringStartsWith('RIFF', $stored);       // WebP container
        $this->assertStringNotContainsString('Exif', $stored);
        $this->assertStringNotContainsString('GPSLatitude', $stored);
        $this->assertSame([800, 600], [$photo->width, $photo->height]); // small images are not upscaled
    }

    #[Test]
    public function large_photos_are_resized_with_a_thumbnail(): void
    {
        $listing = Listing::factory()->create();

        $photo = app(StoreListingPhotos::class)->handle($listing, [UploadedFile::fake()->image('big.jpg', 3000, 2000)])[0];

        $this->assertSame([1600, 1067], [$photo->width, $photo->height]);
        [$thumbWidth] = getimagesizefromstring((string) Storage::disk('public')->get($photo->thumb_path)) ?: [0];
        $this->assertSame(480, $thumbWidth);
    }

    #[Test]
    public function the_photo_limit_is_enforced(): void
    {
        config(['funasia.listings.photos.max_count' => 2]);
        $listing = Listing::factory()->create();
        $files = [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg'), UploadedFile::fake()->image('c.jpg')];

        $this->expectException(ValidationException::class);
        app(StoreListingPhotos::class)->handle($listing, $files);
    }

    #[Test]
    public function unreadable_files_are_rejected(): void
    {
        $listing = Listing::factory()->create();

        $this->expectException(ValidationException::class);
        app(StoreListingPhotos::class)->handle($listing, [UploadedFile::fake()->createWithContent('fake.jpg', 'not an image')]);
    }
}
