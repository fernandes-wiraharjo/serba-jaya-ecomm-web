<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\ShowBannerRequest;
use App\Models\Banner;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Banners')]
class BannerController extends ApiController
{
    /**
     * List banners that are currently visible in the shop.
     *
     * Public. A user token is not required. The API signature headers are required.
     * Banners are ordered by the admin sequence. A banner is omitted when today is before `starts_on` or after `ends_on`. Null dates mean the banner has no start or end limit.
     */
    public function index(): JsonResponse
    {
        return $this->success(
            data: [
                'banners' => Banner::query()
                    ->active()
                    ->ordered()
                    ->get()
                    ->map(fn (Banner $banner): array => $this->payload($banner))
                    ->values()
                    ->all(),
            ],
            message: 'Banners retrieved.',
        );
    }

    /**
     * Show one currently visible banner.
     *
     * Public. A user token is not required. Send the banner `id` in the payload.
     * Expired, not-yet-started, and missing banners return 404.
     */
    public function show(ShowBannerRequest $request): JsonResponse
    {
        $banner = Banner::query()
            ->active()
            ->whereKey((int) $request->validated('id'))
            ->first();

        if (! $banner instanceof Banner) {
            abort(404);
        }

        return $this->success(
            data: $this->payload($banner),
            message: 'Banner retrieved.',
        );
    }

    /**
     * @return array{id: int, title: string, description: string|null, image_url: string|null, starts_on: string|null, ends_on: string|null, sort_order: int}
     */
    private function payload(Banner $banner): array
    {
        return [
            /**
             * @example 1
             */
            'id' => $banner->id,
            /**
             * @example "Kebutuhan keluarga, harga bersahabat"
             */
            'title' => $banner->title,
            /**
             * @example "<p>Temukan produk bertanda promo.</p><p>Syarat promo</p><ul><li>Berlaku pada produk bertanda promo.</li></ul>"
             */
            'description' => $banner->description,
            /**
             * @example null
             */
            'image_url' => $banner->image_url,
            /**
             * @example 2026-12-01
             */
            'starts_on' => $banner->starts_on?->toDateString(),
            /**
             * @example 2026-12-25
             */
            'ends_on' => $banner->ends_on?->toDateString(),
            /**
             * @example 1
             */
            'sort_order' => $banner->sort_order,
        ];
    }
}
