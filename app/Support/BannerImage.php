<?php

namespace App\Support;

use App\Models\Banner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

class BannerImage
{
    public const int WIDTH = 1280;

    public const int HEIGHT = 720;

    /**
     * Cover-crop the upload to 16:9 and store it as a 1280x720 WebP.
     *
     * @return array{disk: string, path: string}
     */
    public function store(UploadedFile $image, Banner $banner, mixed $previousDisk, mixed $previousPath): array
    {
        $encoded = (new ImageManager(Driver::class))
            ->decodePath($image->getPathname())
            ->cover(self::WIDTH, self::HEIGHT)
            ->encode(new WebpEncoder(quality: 82));

        $path = 'images/banners/'.$banner->id.'/'.Str::uuid().'.webp';
        Storage::put($path, (string) $encoded);
        $this->delete($previousDisk, $previousPath);

        return [
            'disk' => (string) config('filesystems.default'),
            'path' => $path,
        ];
    }

    /**
     * Remove a previously stored banner image.
     */
    public function delete(mixed $disk, mixed $path): void
    {
        if (! is_string($disk) || $disk === '' || ! is_string($path) || $path === '') {
            return;
        }

        if (! is_array(config('filesystems.disks.'.$disk))) {
            return;
        }

        Storage::disk($disk)->delete($path);
    }
}
