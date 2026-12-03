<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\HomeBanner;
use Illuminate\Http\JsonResponse;

class BannerController extends Controller
{
    public function index(): JsonResponse
    {
        $banners = HomeBanner::query()
            ->activeNow()
            ->with(['formation:id,title,price', 'service:id,title,price'])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(function (HomeBanner $banner): array {
                $originalPrice = null;
                $discountedPrice = null;

                if ($banner->target_type === HomeBanner::TARGET_FORMATION && $banner->formation !== null) {
                    $originalPrice = (int) $banner->formation->price;
                    $discountedPrice = $banner->discount_percent
                        ? HomeBanner::discountedPrice($originalPrice, (int) $banner->discount_percent)
                        : $originalPrice;
                } elseif ($banner->target_type === HomeBanner::TARGET_SERVICE && $banner->service !== null && $banner->service->price !== null) {
                    $originalPrice = (int) $banner->service->price;
                    $discountedPrice = $banner->discount_percent
                        ? HomeBanner::discountedPrice($originalPrice, (int) $banner->discount_percent)
                        : $originalPrice;
                }

                return [
                    'id' => $banner->id,
                    'title' => $banner->title,
                    'subtitle' => $banner->subtitle,
                    'cta_label' => $banner->cta_label ?: 'Découvrir',
                    'image_url' => $banner->imageUrl(),
                    'target_type' => $banner->target_type,
                    'formation_id' => $banner->formation_id,
                    'service_id' => $banner->service_id,
                    'action_url' => $banner->action_url,
                    'discount_percent' => $banner->discount_percent,
                    'original_price' => $originalPrice,
                    'discounted_price' => $discountedPrice,
                    'starts_at' => $banner->starts_at?->toIso8601String(),
                    'ends_at' => $banner->ends_at?->toIso8601String(),
                ];
            });

        return response()->json(['data' => $banners]);
    }
}
