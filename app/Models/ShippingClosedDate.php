<?php

namespace App\Models;

use Database\Factories\ShippingClosedDateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'closed_on',
    'reason',
])]
class ShippingClosedDate extends Model
{
    /** @use HasFactory<ShippingClosedDateFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'closed_on' => 'date:Y-m-d',
        ];
    }

    /**
     * @param  Builder<ShippingClosedDate>  $query
     * @return Builder<ShippingClosedDate>
     */
    #[Scope]
    protected function ordered(Builder $query): Builder
    {
        return $query->orderBy('closed_on')->orderBy('id');
    }

    public function statusOn(string $today): string
    {
        $closedOn = $this->closed_on?->toDateString();

        if ($closedOn === $today) {
            return 'active';
        }

        return is_string($closedOn) && $closedOn > $today ? 'upcoming' : 'ended';
    }

    public function statusLabel(string $today): string
    {
        return match ($this->statusOn($today)) {
            'upcoming' => 'Mendatang',
            'active' => 'Aktif',
            default => 'Selesai',
        };
    }
}
