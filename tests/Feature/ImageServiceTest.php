<?php

namespace Tests\Feature;

use App\Services\ImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageServiceTest extends TestCase
{
    public function test_it_converts_uploaded_image_to_webp(): void
    {
        Storage::fake('public');

        $service = app(ImageService::class);
        $file = UploadedFile::fake()->image('tomato.png', 100, 100);

        $path = $service->store($file, 'inventory');

        $this->assertNotNull($path);
        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_it_downscales_large_images_to_max_dimension(): void
    {
        Storage::fake('public');

        $service = app(ImageService::class);
        $file = UploadedFile::fake()->image('big.png', 4000, 3000);

        $path = $service->store($file, 'inventory');

        $this->assertNotNull($path);
        $data = Storage::disk('public')->get($path);
        $image = @imagecreatefromstring($data);
        $this->assertNotFalse($image);
        $this->assertLessThanOrEqual(ImageService::MAX_DIMENSION, max(imagesx($image), imagesy($image)));
        imagedestroy($image);
    }

    public function test_it_generates_a_thumbnail(): void
    {
        Storage::fake('public');

        $service = app(ImageService::class);
        $file = UploadedFile::fake()->image('chicken.jpg', 800, 600);

        $path = $service->store($file, 'recipes');
        $thumb = $service->thumbPath($path);

        $this->assertNotNull($thumb);
        Storage::disk('public')->assertExists($thumb);

        $data = Storage::disk('public')->get($thumb);
        $image = @imagecreatefromstring($data);
        $this->assertNotFalse($image);
        $this->assertLessThanOrEqual(ImageService::THUMB_DIMENSION, max(imagesx($image), imagesy($image)));
        imagedestroy($image);
    }

    public function test_it_keeps_small_images_at_original_size(): void
    {
        Storage::fake('public');

        $service = app(ImageService::class);
        $file = UploadedFile::fake()->image('small.png', 120, 80);

        $path = $service->store($file, 'inventory');

        $data = Storage::disk('public')->get($path);
        $image = @imagecreatefromstring($data);
        $this->assertNotFalse($image);
        $this->assertSame(120, imagesx($image));
        $this->assertSame(80, imagesy($image));
        imagedestroy($image);
    }

    public function test_delete_removes_main_image_and_thumbnail(): void
    {
        Storage::fake('public');

        $service = app(ImageService::class);
        $file = UploadedFile::fake()->image('tomato.png', 500, 500);

        $path = $service->store($file, 'inventory');
        $thumb = $service->thumbPath($path);

        Storage::disk('public')->assertExists($path);
        Storage::disk('public')->assertExists($thumb);

        $service->delete($path);

        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertMissing($thumb);
    }

    public function test_invalid_file_is_rejected(): void
    {
        $service = app(ImageService::class);
        $file = UploadedFile::fake()->create('notes.txt', 100);

        $this->assertFalse($service->isValid($file));
        $this->assertNull($service->store($file, 'inventory'));
    }

    public function test_oversized_file_is_rejected(): void
    {
        $service = app(ImageService::class);
        $file = UploadedFile::fake()->image('huge.png', 100, 100)->size(ImageService::MAX_BYTES + 1);

        $this->assertFalse($service->isValid($file));
    }

    public function test_thumb_path_derives_from_main_path(): void
    {
        $service = app(ImageService::class);

        $this->assertSame('inventory/thumb-abc.webp', $service->thumbPath('inventory/abc.webp'));
        $this->assertNull($service->thumbPath(null));
    }
}
