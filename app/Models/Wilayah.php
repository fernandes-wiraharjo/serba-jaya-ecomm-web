<?php

namespace App\Models;

use Database\Factories\WilayahFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'wilayah', key: 'kode', keyType: 'string', incrementing: false)]
#[Fillable(['kode', 'nama', 'parent_kode', 'level', 'is_active'])]
class Wilayah extends Model
{
    /** @use HasFactory<WilayahFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Wilayah, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_kode', 'kode');
    }

    /**
     * @return HasMany<Wilayah, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_kode', 'kode')->orderBy('kode');
    }

    /**
     * Enable or disable this wilayah and every descendant under it.
     */
    public function setDeliveryActive(bool $active): void
    {
        self::query()
            ->where(function (Builder $query): void {
                $query->where('kode', $this->kode)
                    ->orWhere('kode', 'like', $this->kode.'.%');
            })
            ->update(['is_active' => $active]);
    }

    public static function parentKode(string $kode): ?string
    {
        $position = strrpos($kode, '.');

        if ($position === false) {
            return null;
        }

        return substr($kode, 0, $position);
    }

    public static function levelFor(string $kode): int
    {
        return substr_count($kode, '.') + 1;
    }
}
