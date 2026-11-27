<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use RuntimeException;

class CartService
{
    private const SESSION_KEY = 'cart';

    private const COUPON_SESSION_KEY = 'cart_coupon_code';

    private const MAX_QUANTITY = 99;

    private const TAX_RATE = 0.08;

    private const FREE_STANDARD_SHIPPING_THRESHOLD = 150.00;

    /**
     * Get all cart items with product/variant models and computed line totals.
     *
     * @return Collection<int, array{key: string, product: Product, variant: ?ProductVariant, quantity: int, unit_price: float, line_total: float}>
     */
    public function items(): Collection
    {
        if (Auth::check()) {
            $cartRows = CartItem::with(['product.shop', 'variant'])
                ->where('user_id', Auth::id())
                ->get();

            return $cartRows
                ->filter(function (CartItem $row): bool {
                    if ($row->product === null) {
                        return false;
                    }
                    if ($row->variant_id !== null) {
                        return $row->variant !== null
                            && $row->variant->is_active
                            && $row->variant->product_id === $row->product->id;
                    }

                    return true;
                })
                ->map(fn (CartItem $row) => $this->formatItem($row->product, $row->quantity, $row->variant))
                ->values();
        }

        $sessionCart = $this->normalizeSessionCart();
        if (empty($sessionCart)) {
            return collect();
        }

        $parsed = collect($sessionCart)->map(function (int $quantity, string $key): array {
            [$productId, $variantId] = $this->parseCartKey($key);

            return [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => $quantity,
            ];
        });

        $products = Product::with('shop')
            ->whereIn('id', $parsed->pluck('product_id')->unique()->all())
            ->get()
            ->keyBy('id');

        $variantIds = $parsed->pluck('variant_id')->filter()->unique()->all();
        $variants = ! empty($variantIds)
            ? ProductVariant::whereIn('id', $variantIds)->where('is_active', true)->get()->keyBy('id')
            : collect();

        return $parsed
            ->map(function (array $entry) use ($products, $variants): ?array {
                $product = $products->get($entry['product_id']);
                if (! $product) {
                    return null;
                }

                $variant = null;
                if ($entry['variant_id'] !== null) {
                    $variant = $variants->get($entry['variant_id']);
                    if (! $variant || $variant->product_id !== $product->id) {
                        return null;
                    }
                }

                return $this->formatItem($product, $entry['quantity'], $variant);
            })
            ->filter()
            ->values();
    }

    /**
     * Get the total number of units across all valid items in the cart.
     */
    public function count(): int
    {
        return (int) $this->items()->sum('quantity');
    }

    /**
     * Add a product (or specific variant) to the cart while enforcing stock limits.
     */
    public function add(Product $product, int $quantity = 1, ?ProductVariant $variant = null): void
    {
        $quantity = max(1, $quantity);
        $variant = $this->resolveVariantOrFail($product, $variant);

        $availableStock = $variant ? $variant->stock : $product->stock;
        $label = $variant ? "{$product->name} ({$variant->label()})" : $product->name;

        if ($availableStock <= 0) {
            throw new RuntimeException("{$label} is currently out of stock.");
        }

        $maxAllowed = min(self::MAX_QUANTITY, $availableStock);

        if (Auth::check()) {
            $item = CartItem::firstOrNew([
                'user_id' => Auth::id(),
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
            ]);

            $desired = ($item->exists ? $item->quantity : 0) + $quantity;
            if ($desired > $availableStock) {
                throw new RuntimeException("Only {$availableStock} unit(s) of {$label} available in stock.");
            }

            $item->quantity = min($maxAllowed, $desired);
            $item->save();

            return;
        }

        $cart = $this->normalizeSessionCart();
        $key = $this->makeCartKey($product->id, $variant?->id);
        $current = (int) ($cart[$key] ?? 0);
        $desired = $current + $quantity;

        if ($desired > $availableStock) {
            throw new RuntimeException("Only {$availableStock} unit(s) of {$label} available in stock.");
        }

        $cart[$key] = min($maxAllowed, $desired);
        Session::put(self::SESSION_KEY, $cart);
    }

    /**
     * Set an exact quantity for a product/variant in the cart (or remove if <= 0).
     */
    public function update(Product $product, int $quantity, ?ProductVariant $variant = null): void
    {
        if ($quantity <= 0) {
            $this->remove($product, $variant);

            return;
        }

        $variant = $this->resolveVariantOrFail($product, $variant);
        $availableStock = $variant ? $variant->stock : $product->stock;
        $label = $variant ? "{$product->name} ({$variant->label()})" : $product->name;

        if ($availableStock <= 0) {
            $this->remove($product, $variant);
            throw new RuntimeException("{$label} is currently out of stock and was removed from your cart.");
        }

        if ($quantity > $availableStock) {
            throw new RuntimeException("Only {$availableStock} unit(s) of {$label} available in stock.");
        }

        $quantity = min(self::MAX_QUANTITY, $quantity);

        if (Auth::check()) {
            CartItem::updateOrCreate(
                [
                    'user_id' => Auth::id(),
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                ],
                ['quantity' => $quantity]
            );

            return;
        }

        $cart = $this->normalizeSessionCart();
        $key = $this->makeCartKey($product->id, $variant?->id);
        $cart[$key] = $quantity;
        Session::put(self::SESSION_KEY, $cart);
    }

    /**
     * Remove a product (or specific variant) from the cart.
     */
    public function remove(Product $product, ?ProductVariant $variant = null): void
    {
        if (Auth::check()) {
            $query = CartItem::where('user_id', Auth::id())
                ->where('product_id', $product->id);

            if ($variant) {
                $query->where('variant_id', $variant->id);
            } else {
                $query->whereNull('variant_id');
            }

            $query->delete();

            return;
        }

        $cart = $this->normalizeSessionCart();
        $key = $this->makeCartKey($product->id, $variant?->id);
        unset($cart[$key]);
        Session::put(self::SESSION_KEY, $cart);
    }

    /**
     * Clear all items and active coupon from the cart.
     */
    public function clear(): void
    {
        Session::forget(self::COUPON_SESSION_KEY);

        if (Auth::check()) {
            CartItem::where('user_id', Auth::id())->delete();

            return;
        }

        Session::forget(self::SESSION_KEY);
    }

    /**
     * Validate and apply a coupon code to the active cart session.
     */
    public function applyCoupon(string $code): Coupon
    {
        $normalized = strtoupper(trim($code));
        $coupon = Coupon::with('shop')->where('code', $normalized)->first();

        if (! $coupon) {
            throw new RuntimeException('Invalid coupon code.');
        }

        $items = $this->items();
        $eligibleSubtotal = $coupon->eligibleSubtotalForItems($items);

        if ($coupon->shop_id !== null && $eligibleSubtotal <= 0) {
            $studioName = $coupon->shop?->name ?? 'its issuing studio';
            throw new RuntimeException("Coupon {$coupon->code} applies only to items from {$studioName}.");
        }

        if (! $coupon->isValidForSubtotal($eligibleSubtotal)) {
            if ($coupon->min_order_amount !== null && $eligibleSubtotal < (float) $coupon->min_order_amount) {
                $scopeLabel = $coupon->shop_id !== null ? ' of eligible studio items' : '';
                throw new RuntimeException('This coupon requires a minimum of $'.number_format((float) $coupon->min_order_amount, 2).$scopeLabel.'.');
            }
            throw new RuntimeException('This coupon is expired, inactive, or has reached its usage limit.');
        }

        Session::put(self::COUPON_SESSION_KEY, $coupon->code);

        return $coupon;
    }

    /**
     * Remove any applied coupon from the cart session.
     */
    public function removeCoupon(): void
    {
        Session::forget(self::COUPON_SESSION_KEY);
    }

    /**
     * Retrieve the currently applied coupon if present.
     */
    public function activeCoupon(): ?Coupon
    {
        $code = Session::get(self::COUPON_SESSION_KEY);
        if (! $code) {
            return null;
        }

        return Coupon::with('shop')->where('code', $code)->first();
    }

    /**
     * Merge guest session cart items into an authenticated user's database cart.
     */
    public function mergeSessionCartToUser(User $user): void
    {
        $sessionCart = $this->normalizeSessionCart();
        if (empty($sessionCart)) {
            return;
        }

        $parsed = collect($sessionCart)->map(function (int $qty, string $key): array {
            [$productId, $variantId] = $this->parseCartKey($key);

            return ['product_id' => $productId, 'variant_id' => $variantId, 'quantity' => max(1, $qty)];
        });

        $validProducts = Product::whereIn('id', $parsed->pluck('product_id')->unique()->all())
            ->pluck('id')
            ->flip();

        $variantIds = $parsed->pluck('variant_id')->filter()->unique()->all();
        $validVariants = ! empty($variantIds)
            ? ProductVariant::whereIn('id', $variantIds)->where('is_active', true)->get()->keyBy('id')
            : collect();

        foreach ($parsed as $entry) {
            if (! $validProducts->has($entry['product_id'])) {
                continue;
            }

            if ($entry['variant_id'] !== null) {
                $variant = $validVariants->get($entry['variant_id']);
                if (! $variant || $variant->product_id !== $entry['product_id']) {
                    continue;
                }
            }

            $item = CartItem::firstOrNew([
                'user_id' => $user->id,
                'product_id' => $entry['product_id'],
                'variant_id' => $entry['variant_id'],
            ]);

            $item->quantity = min(self::MAX_QUANTITY, ($item->exists ? $item->quantity : 0) + $entry['quantity']);
            $item->save();
        }

        Session::forget(self::SESSION_KEY);
    }

    /**
     * Resolve a deterministic grouping key for a cart item's fulfilling shop.
     */
    public function groupKeyForShop(?Shop $shop): string
    {
        return $shop ? (string) $shop->id : 'direct';
    }

    /**
     * Group cart items by fulfilling studio/shop with pickup eligibility and per-studio shipping options.
     *
     * @param  Collection<int, array<string, mixed>>|null  $items
     * @return Collection<string, array{group_key: string, shop: ?Shop, shop_id: ?int, shop_name: string, items: Collection<int, array<string, mixed>>, item_count: int, subtotal: float, pickup_available: bool, shipping_options: array<string, array{label: string, description: string, cost: float}>}>
     */
    public function shopGroups(?Collection $items = null, ?string $destinationCity = null): Collection
    {
        $items = $items ?? $this->items();

        return $items
            ->groupBy(fn (array $item): string => $this->groupKeyForShop($item['product']->shop))
            ->map(function (Collection $groupItems, string $groupKey) use ($destinationCity): array {
                /** @var ?Shop $shop */
                $shop = $groupItems->first()['product']->shop;
                $subtotal = round((float) $groupItems->sum('line_total'), 2);
                $pickupAvailable = $shop !== null
                    && $shop->pickup_enabled
                    && $shop->is_active
                    && $shop->is_verified;

                return [
                    'group_key' => $groupKey,
                    'shop' => $shop,
                    'shop_id' => $shop?->id,
                    'shop_name' => $shop?->name ?? 'Furnish Direct',
                    'items' => $groupItems->values(),
                    'item_count' => (int) $groupItems->sum('quantity'),
                    'subtotal' => $subtotal,
                    'pickup_available' => $pickupAvailable,
                    'shipping_options' => $this->shippingOptions($subtotal, $shop, allowDirectPickup: false, destinationCity: $destinationCity),
                ];
            });
    }

    /**
     * Get available shipping methods and their computed cost for a given subtotal, optional shop, and destination city.
     *
     * @return array<string, array{label: string, description: string, base_cost: float, surcharge: float, cost: float}>
     */
    public function shippingOptions(float $subtotal, ?Shop $shop = null, bool $allowDirectPickup = true, ?string $destinationCity = null): array
    {
        $stdFee = ($shop && $shop->standard_shipping_fee !== null) ? (float) $shop->standard_shipping_fee : 10.00;
        $freeThreshold = ($shop && $shop->free_shipping_threshold !== null) ? (float) $shop->free_shipping_threshold : self::FREE_STANDARD_SHIPPING_THRESHOLD;
        $expressFee = ($shop && $shop->express_shipping_fee !== null) ? (float) $shop->express_shipping_fee : 25.00;
        $surchargeRate = ($shop && $shop->interprovince_surcharge !== null) ? (float) $shop->interprovince_surcharge : 0.00;

        $isCrossCity = $shop !== null
            && $subtotal > 0
            && $surchargeRate > 0
            && filled($destinationCity)
            && mb_strtolower(trim($destinationCity)) !== mb_strtolower(trim($shop->city));

        $appliedSurcharge = $isCrossCity ? $surchargeRate : 0.00;

        $baseStandardCost = ($subtotal > 0 && ($freeThreshold <= 0 || $subtotal < $freeThreshold))
            ? ($freeThreshold <= 0 ? 0.00 : $stdFee)
            : 0.00;
        if ($freeThreshold > 0 && $subtotal >= $freeThreshold) {
            $baseStandardCost = 0.00;
        } elseif ($subtotal > 0) {
            $baseStandardCost = $stdFee;
        } else {
            $baseStandardCost = 0.00;
        }

        $standardTotal = round($baseStandardCost + $appliedSurcharge, 2);
        $baseExpressCost = $subtotal > 0 ? $expressFee : 0.00;
        $expressTotal = round($baseExpressCost + $appliedSurcharge, 2);

        $thresholdText = $freeThreshold > 0
            ? 'Free on orders over $'.number_format($freeThreshold, 2)
            : 'Free local dispatch';

        $standardDescription = $shop && filled($shop->delivery_zones)
            ? $thresholdText.' · Zones: '.$shop->delivery_zones
            : $thresholdText;

        if ($appliedSurcharge > 0 && $shop) {
            $standardDescription .= ' (+$'.number_format($appliedSurcharge, 2).' freight outside '.$shop->city.')';
        }

        $options = [
            Order::SHIPPING_STANDARD => [
                'label' => 'Standard Delivery (3-5 business days)',
                'description' => $standardDescription,
                'base_cost' => round($baseStandardCost, 2),
                'surcharge' => round($appliedSurcharge, 2),
                'cost' => $standardTotal,
            ],
            Order::SHIPPING_EXPRESS => [
                'label' => 'Express Delivery (1-2 business days)',
                'description' => $appliedSurcharge > 0 && $shop
                    ? 'Priority insured courier (+$'.number_format($appliedSurcharge, 2).' freight outside '.$shop->city.')'
                    : 'Priority insured courier shipping',
                'base_cost' => round($baseExpressCost, 2),
                'surcharge' => round($appliedSurcharge, 2),
                'cost' => $expressTotal,
            ],
        ];

        if ($shop !== null) {
            if ($shop->pickup_enabled && $shop->is_active && $shop->is_verified) {
                $pickupDesc = $shop->formattedAddress();
                if (filled($shop->opening_hours)) {
                    $pickupDesc .= ' · '.$shop->opening_hours;
                }

                $options[Order::SHIPPING_PICKUP] = [
                    'label' => 'Showroom Pickup — '.$shop->city,
                    'description' => $pickupDesc,
                    'base_cost' => 0.00,
                    'surcharge' => 0.00,
                    'cost' => 0.00,
                ];
            }
        } elseif ($allowDirectPickup) {
            $options[Order::SHIPPING_PICKUP] = [
                'label' => 'Showroom Pickup',
                'description' => 'Ready within 24 hours at a verified Furnish pickup showroom',
                'base_cost' => 0.00,
                'surcharge' => 0.00,
                'cost' => 0.00,
            ];
        }

        return $options;
    }

    /**
     * Calculate cart subtotal, coupon discount, per-shop shipping, tax, and grand total.
     *
     * @param  array<string, string>  $requestedShopShipping
     * @return array{subtotal: float, coupon_code: ?string, discount_amount: float, shipping_cost: float, tax_amount: float, total: float, group_summaries: array<string, array{shipping_method: string, shipping_cost: float, subtotal: float, discount_amount: float, pickup_available: bool}>}
     */
    public function calculateSummaryForItems(
        ?Collection $items = null,
        array $requestedShopShipping = [],
        string $fallbackMethod = Order::SHIPPING_STANDARD,
        ?string $destinationCity = null,
    ): array {
        $items = $items ?? $this->items();
        $groups = $this->shopGroups($items, $destinationCity);

        $subtotal = round((float) $items->sum('line_total'), 2);
        $coupon = $this->activeCoupon();
        $eligibleSubtotal = $coupon ? $coupon->eligibleSubtotalForItems($items) : 0.00;
        $discountAmount = $coupon ? $coupon->calculateDiscount($eligibleSubtotal) : 0.00;
        $couponCode = ($coupon && $discountAmount > 0) ? $coupon->code : null;
        $discountedSubtotal = max(0, round($subtotal - $discountAmount, 2));

        $shippingCost = 0.00;
        $groupSummaries = [];
        $remainingDiscount = $discountAmount;
        $groupKeys = $groups->keys()->values();
        $lastGroupKey = $groupKeys->last();

        foreach ($groups as $groupKey => $group) {
            $options = $group['shipping_options'];
            $chosenMethod = $requestedShopShipping[$groupKey] ?? $fallbackMethod;
            if (! isset($options[$chosenMethod])) {
                $chosenMethod = Order::SHIPPING_STANDARD;
            }
            $groupShipping = (float) $options[$chosenMethod]['cost'];
            $shippingCost += $groupShipping;

            $groupDiscount = 0.00;
            if ($discountAmount > 0 && $coupon) {
                if ($coupon->shop_id !== null) {
                    $groupDiscount = $group['shop_id'] === $coupon->shop_id ? $discountAmount : 0.00;
                } elseif ($subtotal > 0) {
                    $groupDiscount = $groupKey === $lastGroupKey
                        ? round(max(0, $remainingDiscount), 2)
                        : round($discountAmount * ($group['subtotal'] / $subtotal), 2);
                    $remainingDiscount = round($remainingDiscount - $groupDiscount, 2);
                }
            }

            $groupSummaries[$groupKey] = [
                'shipping_method' => $chosenMethod,
                'shipping_cost' => round($groupShipping, 2),
                'subtotal' => $group['subtotal'],
                'discount_amount' => $groupDiscount,
                'pickup_available' => $group['pickup_available'],
            ];
        }

        $shippingCost = round($shippingCost, 2);
        $taxAmount = round($discountedSubtotal * self::TAX_RATE, 2);
        $total = round($discountedSubtotal + $shippingCost + $taxAmount, 2);

        return [
            'subtotal' => $subtotal,
            'coupon_code' => $couponCode,
            'discount_amount' => $discountAmount,
            'shipping_cost' => $shippingCost,
            'tax_amount' => $taxAmount,
            'total' => $total,
            'group_summaries' => $groupSummaries,
        ];
    }

    /**
     * Calculate cart subtotal, coupon discount, shipping, tax, and grand total.
     *
     * @return array{subtotal: float, coupon_code: ?string, discount_amount: float, shipping_cost: float, tax_amount: float, total: float}
     */
    public function calculateSummary(string $shippingMethod = Order::SHIPPING_STANDARD): array
    {
        $summary = $this->calculateSummaryForItems(null, [], $shippingMethod);
        unset($summary['group_summaries']);

        return $summary;
    }

    private function resolveVariantOrFail(Product $product, ?ProductVariant $variant): ?ProductVariant
    {
        if ($variant !== null) {
            if ($variant->product_id !== $product->id || ! $variant->is_active) {
                throw new RuntimeException('Selected product option is unavailable.');
            }

            return $variant;
        }

        if ($product->activeVariants()->exists()) {
            throw new RuntimeException("Please select a color/size option for {$product->name}.");
        }

        return null;
    }

    /**
     * @return array<string, int>
     */
    private function normalizeSessionCart(): array
    {
        $raw = Session::get(self::SESSION_KEY, []);
        $normalized = [];

        foreach ($raw as $key => $qty) {
            [$productId, $variantId] = $this->parseCartKey($key);
            if ($productId <= 0 || (int) $qty <= 0) {
                continue;
            }
            $canonical = $this->makeCartKey($productId, $variantId);
            $normalized[$canonical] = min(self::MAX_QUANTITY, ($normalized[$canonical] ?? 0) + (int) $qty);
        }

        return $normalized;
    }

    private function makeCartKey(int $productId, ?int $variantId): string
    {
        return $productId.':'.($variantId ?? 0);
    }

    /**
     * @return array{0: int, 1: ?int}
     */
    private function parseCartKey(int|string $key): array
    {
        $parts = explode(':', (string) $key, 2);
        $productId = (int) $parts[0];
        $variantId = isset($parts[1]) && (int) $parts[1] > 0 ? (int) $parts[1] : null;

        return [$productId, $variantId];
    }

    /**
     * Format a product/variant and quantity into a standardized cart item payload.
     *
     * @return array{key: string, product: Product, variant: ?ProductVariant, quantity: int, unit_price: float, line_total: float}
     */
    private function formatItem(Product $product, int $quantity, ?ProductVariant $variant = null): array
    {
        $unitPrice = $variant ? $variant->effectivePrice($product) : (float) $product->price;

        return [
            'key' => $this->makeCartKey($product->id, $variant?->id),
            'product' => $product,
            'variant' => $variant,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'line_total' => round($unitPrice * $quantity, 2),
        ];
    }
}
