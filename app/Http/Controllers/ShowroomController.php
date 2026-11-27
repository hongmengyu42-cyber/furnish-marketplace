<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ShowroomController extends Controller
{
    /**
     * Display verified partner showrooms filterable by city, pickup readiness, search, and browser proximity.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $city = trim((string) $request->input('city', ''));
        $pickupOnly = $request->boolean('pickup_only');

        $userLat = is_numeric($request->input('lat')) ? (float) $request->input('lat') : null;
        $userLng = is_numeric($request->input('lng')) ? (float) $request->input('lng') : null;
        if ($userLat !== null && ($userLat < -90 || $userLat > 90)) {
            $userLat = null;
        }
        if ($userLng !== null && ($userLng < -180 || $userLng > 180)) {
            $userLng = null;
        }
        $hasUserCoords = $userLat !== null && $userLng !== null;

        $shops = Shop::publiclyVisible()
            ->withCount('products')
            ->when($city !== '', fn ($q) => $q->where('city', $city))
            ->when($pickupOnly, fn ($q) => $q->where('pickup_enabled', true))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('country', 'like', "%{$search}%")
                        ->orWhere('address_line', 'like', "%{$search}%")
                        ->orWhere('delivery_zones', 'like', "%{$search}%");
                });
            })
            ->orderBy('city')
            ->orderBy('name')
            ->get()
            ->map(function (Shop $shop) use ($hasUserCoords, $userLat, $userLng): Shop {
                $shop->setAttribute('distance_km', $hasUserCoords ? $shop->distanceToKm($userLat, $userLng) : null);

                return $shop;
            });

        if ($hasUserCoords) {
            $shops = $shops->sortBy(fn (Shop $s) => $s->distance_km ?? INF)->values();
        }

        $cities = Shop::publiclyVisible()
            ->select('city')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        $mapShops = $shops
            ->filter(fn (Shop $s): bool => $s->hasCoordinates())
            ->values()
            ->map(fn (Shop $s): array => [
                'id' => $s->id,
                'slug' => $s->slug,
                'name' => $s->name,
                'city' => $s->city,
                'address' => $s->formattedAddress(),
                'hours' => $s->opening_hours,
                'pickup' => $s->pickup_enabled,
                'lat' => $s->latitude,
                'lng' => $s->longitude,
                'distance_km' => $s->getAttribute('distance_km'),
                'products_count' => $s->products_count,
                'url' => route('shops.show', $s),
                'directions_url' => $s->directionsUrl(),
            ])
            ->all();

        return view('shops.index', compact(
            'shops',
            'cities',
            'mapShops',
            'search',
            'city',
            'pickupOnly',
            'userLat',
            'userLng',
            'hasUserCoords',
        ));
    }

    /**
     * Display a partner shop's public boutique storefront and catalog.
     */
    public function show(Shop $shop): View
    {
        $canPreviewUnverified = Auth::check() && (Auth::user()->isAdmin() || Auth::id() === $shop->user_id);

        if ((! $shop->is_verified || ! $shop->is_active) && ! $canPreviewUnverified) {
            abort(404);
        }

        $products = $shop->products()
            ->with(['category', 'shop', 'activeVariants'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->latest()
            ->paginate(12);

        $wishlistProductIds = Auth::check()
            ? Auth::user()->wishlists()->pluck('product_id')->all()
            : [];

        return view('shops.show', compact('shop', 'products', 'wishlistProductIds'));
    }
}
