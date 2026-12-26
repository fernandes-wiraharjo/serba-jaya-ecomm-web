<?php

namespace App\Support;

use App\Models\Wilayah;
use Illuminate\Support\Collection;

class WilayahPicker
{
    /**
     * List wilayah the buyer can open while choosing a delivery address.
     *
     * A node is included when it is active or when any descendant is active,
     * so a village enabled on its own still appears under its parents.
     *
     * @return list<array{kode: string, nama: string, level: int, has_children: bool}>
     */
    public function children(?string $parentKode): array
    {
        $nodes = Wilayah::query()
            ->when(
                $parentKode === null,
                fn ($query) => $query->whereNull('parent_kode'),
                fn ($query) => $query->where('parent_kode', $parentKode),
            )
            ->orderBy('kode')
            ->get(['kode', 'nama', 'level', 'is_active']);

        if ($nodes->isEmpty()) {
            return [];
        }

        $activeKodes = $this->activeKodes($parentKode);
        $childParents = Wilayah::query()
            ->whereIn('parent_kode', $nodes->pluck('kode'))
            ->distinct()
            ->pluck('parent_kode');

        return $nodes
            ->filter(fn (Wilayah $wilayah): bool => $this->isReachable($wilayah, $activeKodes))
            ->map(fn (Wilayah $wilayah): array => [
                'kode' => $wilayah->kode,
                'nama' => $wilayah->nama,
                'level' => $wilayah->level,
                'has_children' => $childParents->contains($wilayah->kode),
            ])
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, string>
     */
    private function activeKodes(?string $parentKode): Collection
    {
        return Wilayah::query()
            ->where('is_active', true)
            ->when(
                $parentKode !== null,
                fn ($query) => $query->where(function ($query) use ($parentKode): void {
                    $query->where('kode', $parentKode)
                        ->orWhere('kode', 'like', $parentKode.'.%');
                }),
            )
            ->pluck('kode');
    }

    /**
     * @param  Collection<int, string>  $activeKodes
     */
    private function isReachable(Wilayah $wilayah, Collection $activeKodes): bool
    {
        if ($wilayah->is_active) {
            return true;
        }

        return $activeKodes->contains(
            fn (string $kode): bool => $kode === $wilayah->kode || str_starts_with($kode, $wilayah->kode.'.'),
        );
    }
}
