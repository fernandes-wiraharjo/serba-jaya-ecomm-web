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
     * Omit `parent` to list provinces. Send a province, city, or district `kode` as `parent` to list its children. Only areas that can receive delivery are returned: a parent stays listed when one of its villages is active.
     */
    public function index(IndexWilayahRequest $request): JsonResponse
    {
        $parent = $request->validated('parent');

        return $this->success(
            data: [
                'wilayah' => array_map(fn (array $item): array => [
                    /**
                     * @example 61
                     */
                    'kode' => $item['kode'],
                    /**
                     * @example Kalimantan Barat
                     */
                    'nama' => $item['nama'],
                    /**
                     * @example 1
                     */
                    'level' => $item['level'],
                    /**
                     * @example true
                     */
                    'has_children' => $item['has_children'],
                ], $this->wilayah->children(is_string($parent) && $parent !== '' ? $parent : null)),
            ],
            message: 'Wilayah retrieved.',
        );
    }
}
