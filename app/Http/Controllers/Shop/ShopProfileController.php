<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShopProfileController extends Controller
{
    /**
     * Edit the signed-in Shop Owner's store identity, showroom address, pickup rules, and coordinates.
     */
    public function edit(Request $request): View
    {
        $this->authorize('access-shop');

        $user = $request->user();
        $shop = $this->resolveEditableShop($request);
        $allShops = $user->isAdmin() ? Shop::orderBy('name')->get(['id', 'name', 'slug', 'city']) : collect();

        return view('shop.profile.edit', compact('shop', 'allShops'));
    }

    /**
     * Create or update the Shop Owner's shop location & fulfillment profile.
     */
    public function update(Request $request): RedirectResponse
    {
        $this->authorize('access-shop');

        $user = $request->user();
        $shop = $this->resolveEditableShop($request);

        $rawSlug = trim((string) $request->input('slug', ''));
        $source = $rawSlug !== '' ? $rawSlug : (string) $request->input('name', '');
        $slug = Str::slug($source);
        if ($slug === '' && $source !== '') {
            $slug = 'shop-'.Str::lower(Str::random(6));
        }
        $request->merge(['slug' => $slug]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', 'alpha_dash', Rule::unique('shops', 'slug')->ignore($shop?->id)],
            'description' => ['nullable', 'string', 'max:1500'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address_line' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:30'],
            'country' => ['required', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'opening_hours' => ['nullable', 'string', 'max:160'],
            'delivery_zones' => ['nullable', 'string', 'max:255'],
            'standard_shipping_fee' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'free_shipping_threshold' => ['nullable', 'numeric', 'min:0', 'max:50000'],
            'express_shipping_fee' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'interprovince_surcharge' => ['nullable', 'numeric', 'min:0', 'max:5000'],
        ]);

        $validated['pickup_enabled'] = $request->boolean('pickup_enabled');
        $validated['standard_shipping_fee'] = (float) ($validated['standard_shipping_fee'] ?? ($shop?->standard_shipping_fee ?? 10.00));
        $validated['free_shipping_threshold'] = (float) ($validated['free_shipping_threshold'] ?? ($shop?->free_shipping_threshold ?? 150.00));
        $validated['express_shipping_fee'] = (float) ($validated['express_shipping_fee'] ?? ($shop?->express_shipping_fee ?? 25.00));
        $validated['interprovince_surcharge'] = (float) ($validated['interprovince_surcharge'] ?? ($shop?->interprovince_surcharge ?? 0.00));

        if ($shop) {
            $shop->update($validated);
        } else {
            $shop = Shop::create([
                ...$validated,
                'user_id' => $user->id,
                'is_verified' => $user->isAdmin(),
                'is_active' => true,
            ]);
        }

        $user->setRelation('shop', $shop);

        return redirect()
            ->route('shop.profile.edit', $user->isAdmin() ? ['shop' => $shop->slug] : [])
            ->with('success', 'Shop profile and showroom location saved.');
    }

    private function resolveEditableShop(Request $request): ?Shop
    {
        $user = $request->user();

        if ($user->isAdmin() && $request->filled('shop')) {
            return Shop::where('slug', (string) $request->query('shop'))
                ->orWhere('id', (int) $request->query('shop'))
                ->first() ?? $user->shop;
        }

        if ($user->isAdmin() && ! $user->shop) {
            return Shop::orderBy('id')->first();
        }

        return $user->shop;
    }
}
