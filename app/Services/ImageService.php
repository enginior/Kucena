<?php

namespace App\Services;

use App\Support\UrlGuard;
use GdImage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageService
{
    /**
     * Maximum allowed upload size in bytes (10 MB).
     */
    public const MAX_BYTES = 10_485_760;

    /**
     * Maximum image dimension (px) on the longest side after resizing.
     */
    public const MAX_DIMENSION = 1600;

    /**
     * Thumbnail dimension (px) on the longest side.
     */
    public const THUMB_DIMENSION = 400;

    /**
     * WebP encode quality (0-100).
     */
    private const QUALITY = 85;

    /**
     * Allowed MIME types.
     */
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    /**
     * Validate an uploaded file is an acceptable image.
     */
    public function isValid(UploadedFile $file): bool
    {
        return in_array($file->getMimeType(), self::ALLOWED_MIMES, true)
            && $file->getSize() <= self::MAX_BYTES;
    }

    /**
     * Store an image: downscale large uploads, convert to WebP, and generate a
     * smaller thumbnail. Returns the storage path of the main image (or null
     * on failure). Falls back to storing the original if WebP is unavailable.
     */
    public function store(UploadedFile $file, string $directory = 'inventory'): ?string
    {
        if (! $this->isValid($file)) {
            return null;
        }

        if (! function_exists('imagewebp')) {
            return $file->store($directory, 'public');
        }

        $source = $this->createFromUpload($file);
        if ($source === null) {
            return null;
        }

        return $this->write($source, $directory);
    }

    /**
     * Fetch a remote image and store it through the same optimisation
     * pipeline. Returns null when the URL is unsafe, unreachable, or not an
     * acceptable image.
     */
    public function storeRemote(string $url, string $directory = 'recipes'): ?string
    {
        if (! UrlGuard::isSafe($url)) {
            return null;
        }

        try {
            $response = Http::withHeaders(['User-Agent' => 'KuCena/1.0'])->timeout(15)->get($url);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $body = $response->body();

        if ($body === '' || strlen($body) > self::MAX_BYTES) {
            return null;
        }

        $mime = strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0]));

        if ($mime !== '' && ! in_array($mime, self::ALLOWED_MIMES, true)) {
            return null;
        }

        $source = @imagecreatefromstring($body);

        if ($source === false) {
            return null;
        }

        if (! function_exists('imagewebp')) {
            imagedestroy($source);
            $path = trim($directory, '/').'/'.Str::random(40).'.'.$this->extensionFor($mime);
            Storage::disk('public')->put($path, $body);

            return $path;
        }

        return $this->write($source, $directory);
    }

    /**
     * Resize, encode, and persist an image plus its thumbnail.
     */
    protected function write(GdImage $source, string $directory): string
    {
        $dir = trim($directory, '/');
        $name = Str::random(40);

        $main = $this->resize($source, self::MAX_DIMENSION);
        $thumb = $this->resize($source, self::THUMB_DIMENSION);

        $mainPath = "{$dir}/{$name}.webp";
        $thumbPath = "{$dir}/thumb-{$name}.webp";

        $this->writeWebp($main, $mainPath);
        $this->writeWebp($thumb, $thumbPath);

        $this->free($source);
        $this->free($main);
        $this->free($thumb);

        return $mainPath;
    }

    /**
     * File extension for a MIME type, used when WebP is unavailable.
     */
    protected function extensionFor(string $mime): string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            default => 'img',
        };
    }

    /**
     * Derive the thumbnail storage path from the main image path, if one exists.
     */
    public function thumbPath(?string $mainPath): ?string
    {
        if ($mainPath === null) {
            return null;
        }

        $dir = dirname($mainPath);
        $base = pathinfo($mainPath, PATHINFO_FILENAME);

        return "{$dir}/thumb-{$base}.webp";
    }

    /**
     * Remove a stored image path and its thumbnail if they exist.
     */
    public function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        $paths = [$path, $this->thumbPath($path)];
        Storage::disk('public')->delete(array_filter($paths));
    }

    /**
     * Load a GD image resource from an uploaded file.
     */
    protected function createFromUpload(UploadedFile $file): ?GdImage
    {
        $mime = $file->getMimeType();
        $image = match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($file->getRealPath()),
            'image/png' => imagecreatefrompng($file->getRealPath()),
            'image/gif' => imagecreatefromgif($file->getRealPath()),
            'image/webp' => imagecreatefromwebp($file->getRealPath()),
            default => false,
        };

        return $image === false ? null : $image;
    }

    /**
     * Resize an image so its longest side does not exceed $max (aspect preserved).
     */
    protected function resize(GdImage $source, int $max): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);

        if ($width <= 0 || $height <= 0) {
            return $source;
        }

        $ratio = min(1.0, $max / max($width, $height));
        $newWidth = max(1, (int) round($width * $ratio));
        $newHeight = max(1, (int) round($height * $ratio));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);

        imagecopyresampled(
            $canvas, $source,
            0, 0, 0, 0,
            $newWidth, $newHeight,
            $width, $height
        );

        return $canvas;
    }

    /**
     * Encode (and save) a GD image as WebP to the public disk.
     */
    protected function writeWebp(GdImage $image, string $path): void
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        imagewebp($image, null, self::QUALITY);
        $data = ob_get_clean();

        Storage::disk('public')->put($path, $data);
    }

    /**
     * Free a GD resource (unless it's shared with another reference).
     */
    protected function free(GdImage $image): void
    {
        imagedestroy($image);
    }
}
