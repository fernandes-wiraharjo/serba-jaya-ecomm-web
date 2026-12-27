<?php

namespace App\Support;

use App\Models\Transaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

class PaymentProofImage
{
    /**
     * Keep the receipt readable: shrink the longest edge to 1600 pixels and store WebP.
     *
     * @return array{disk: string, path: string}
     */
    public function store(UploadedFile $image, Transaction $transaction, mixed $previousDisk, mixed $previousPath): array
    {
        $encoded = (new ImageManager(Driver::class))
            ->decodePath($image->getPathname())
            ->scaleDown(width: 1600, height: 1600)
            ->encode(new WebpEncoder(quality: 82));

        $path = 'images/payment-proofs/'.$transaction->id.'/'.Str::uuid().'.webp';
        Storage::put($path, (string) $encoded);
        $this->delete($previousDisk, $previousPath);

        return [
            'disk' => (string) config('filesystems.default'),
            'path' => $path,
        ];
    }

    /**
     * Remove a previously stored payment proof.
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
