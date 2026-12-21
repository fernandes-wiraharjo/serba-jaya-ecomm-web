<?php

namespace App\Support;

use App\Models\GfProduct;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

class ProductImage
{
    /**
     * Resize the upload so its longest edge is 1200 pixels and store it as WebP.
     *
     * The previous file is deleted from the disk recorded on the detail, including
     * when that disk is no longer the one receiving new uploads.
     *
     * @return array{disk: string, path: string}
     */
    public function store(UploadedFile $image, GfProduct $product, mixed $previousDisk, mixed $previousPath): array
    {
        $encoded = (new ImageManager(Driver::class))
            ->decodePath($image->getPathname())
            ->scaleDown(width: 1200, height: 1200)
            ->encode(new WebpEncoder(quality: 82));

        $path = 'images/products/'.$product->id.'/'.Str::uuid().'.webp';
        Storage::put($path, (string) $encoded);
        $this->delete($previousDisk, $previousPath);

        return [
            'disk' => (string) config('filesystems.default'),
            'path' => $path,
        ];
    }

    /**
     * Remove a previously stored product image.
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
