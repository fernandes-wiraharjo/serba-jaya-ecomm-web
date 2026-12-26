<?php

namespace App\Support;

use App\Models\StoreBankAccount;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

class StoreBankLogo
{
    public const int MAX_WIDTH = 480;

    public const int MAX_HEIGHT = 240;

    /**
     * Scale the logo down so it fits in 480x240 and store it as WebP.
     *
     * @return array{disk: string, path: string}
     */
    public function store(UploadedFile $logo, StoreBankAccount $account, mixed $previousDisk, mixed $previousPath): array
    {
        $encoded = (new ImageManager(Driver::class))
            ->decodePath($logo->getPathname())
            ->scaleDown(width: self::MAX_WIDTH, height: self::MAX_HEIGHT)
            ->encode(new WebpEncoder(quality: 82));

        $path = 'images/store-banks/'.$account->id.'/'.Str::uuid().'.webp';
        Storage::put($path, (string) $encoded);
        $this->delete($previousDisk, $previousPath);

        return [
            'disk' => (string) config('filesystems.default'),
            'path' => $path,
        ];
    }

    /**
     * Remove a previously stored bank logo.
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
