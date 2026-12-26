<?php

namespace App\Models;

use Database\Factories\BannerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'title',
    'description',
    'image_disk',
    'image_path',
    'starts_on',
    'ends_on',
    'sort_order',
])]
class Banner extends Model
{
    /** @use HasFactory<BannerFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $disk = $this->image_disk;
            $path = $this->image_path;

            if (! is_string($disk) || $disk === '' || ! is_string($path) || $path === '') {
                return null;
            }

            if (! is_array(config('filesystems.disks.'.$disk))) {
                return null;
            }

            return Storage::disk($disk)->url($path);
        });
    }

    /**
     * @return Collection<int, Banner>
     */
    public static function visibleInShop(): Collection
    {
        return static::query()->active()->ordered()->get();
    }

    /**
     * @param  Builder<Banner>  $query
     * @return Builder<Banner>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query
            ->where(function (Builder $query) use ($today): void {
                $query->whereNull('starts_on')->orWhereDate('starts_on', '<=', $today);
            })
            ->where(function (Builder $query) use ($today): void {
                $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today);
            });
    }

    /**
     * @param  Builder<Banner>  $query
     * @return Builder<Banner>
     */
    #[Scope]
    protected function ordered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function isActive(): bool
    {
        $today = now()->toDateString();

        if ($this->starts_on !== null && $this->starts_on->toDateString() > $today) {
            return false;
        }

        if ($this->ends_on !== null && $this->ends_on->toDateString() < $today) {
            return false;
        }

        return true;
    }
}
