<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\IndexWilayahRequest;
use App\Support\WilayahPicker;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Addresses')]
class WilayahController extends ApiController
{
    public function __construct(private WilayahPicker $wilayah) {}

    /**
     * List wilayah the buyer can pick for a delivery address.
     *
     * Requires the Sanctum bearer token and the API signature headers.
     * Omit `parent` to list provinces, for example `61` Kalimantan Barat.
     * Send `parent=61` to list cities, for example `61.71` Kota Pontianak.
     * Send `parent=61.71` to list districts, for example `61.71.01` Pontianak Selatan.
     * Send `parent=61.71.01` to list villages, for example `61.71.01.1002` Benuamelayu Laut.
     * Only areas that can receive delivery are returned: a parent stays listed when one of its villages is active.
     *
     * ```json
     * {
     *   "provinces": [{"kode": "61", "nama": "Kalimantan Barat"}],
     *   "cities": [{"kode": "61.71", "nama": "Kota Pontianak"}],
     *   "districts": [{"kode": "61.71.01", "nama": "Pontianak Selatan"}],
     *   "villages": [{"kode": "61.71.01.1002", "nama": "Benuamelayu Laut"}]
     * }
     * ```
     */
    public function index(IndexWilayahRequest $request): JsonResponse
    {
        $parent = $request->validated('parent');

        return $this->success(
            data: [
                'wilayah' => collect($this->wilayah->children(is_string($parent) && $parent !== '' ? $parent : null))
                    ->map(fn (array $item): array => [
                        /**
                         * @example "61"
                         */
                        'kode' => (string) $item['kode'],
                        /**
                         * @example "Kalimantan Barat"
                         */
                        'nama' => $item['nama'],
                        /**
                         * @example 1
                         */
                        'level' => (int) $item['level'],
                        /**
                         * @example true
                         */
                        'has_children' => (bool) $item['has_children'],
                    ])
                    ->values()
                    ->all(),
            ],
            message: 'Wilayah retrieved.',
        );
    }
}
