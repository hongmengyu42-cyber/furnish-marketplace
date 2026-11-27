<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Models\ShopOrder;
use App\Services\CartService;
use App\Services\OrderNotificationService;
use App\Services\PaymentService;
use App\Services\StoreSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cart,
        private PaymentService $payments,
        private OrderNotificationService $notifications,
        private StoreSettingsService $settings,
    ) {}

    /**
     * Show the checkout page.
     */
    public function index(): View|RedirectResponse
    {
        $items = $this->cart->items();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty. Add products before checking out.');
        }

        $destinationCity = old('shipping_city', auth()->user()?->shipping_city);
        $shopGroups = $this->cart->shopGroups($items, is_string($destinationCity) ? $destinationCity : null);
        $fallbackMethod = old('shipping_method', Order::SHIPPING_STANDARD);
        if ($fallbackMethod === Order::SHIPPING_MIXED) {
            $fallbackMethod = Order::SHIPPING_STANDARD;
        }

        $oldShopShipping = old('shop_shipping', []);
        $selectedShopShipping = [];
        foreach ($shopGroups as $groupKey => $group) {
            $candidate = is_array($oldShopShipping) && isset($oldShopShipping[$groupKey])
                ? $oldShopShipping[$groupKey]
                : $fallbackMethod;

            if ($candidate === Order::SHIPPING_PICKUP && ! $group['pickup_available']) {
                $candidate = Order::SHIPPING_STANDARD;
            }

            $selectedShopShipping[$groupKey] = $candidate;
        }

        $summary = $this->cart->calculateSummaryForItems(
            $items,
            $selectedShopShipping,
            $fallbackMethod,
            is_string($destinationCity) ? $destinationCity : null,
        );
        $cartShops = $shopGroups->pluck('shop')->filter()->values();
        $singleShop = $cartShops->count() === 1 && $shopGroups->count() === 1 ? $cartShops->first() : null;
        $shippingOptions = $this->cart->shippingOptions(
            $summary['subtotal'],
            $singleShop,
            allowDirectPickup: false,
            destinationCity: is_string($destinationCity) ? $destinationCity : null,
        );
        $pickupShops = $cartShops
            ->filter(fn (Shop $s): bool => $s->pickup_enabled && $s->is_active && $s->is_verified)
            ->values();

        return view('checkout.index', compact(
            'items',
            'summary',
            'shippingOptions',
            'shopGroups',
            'selectedShopShipping',
            'cartShops',
            'pickupShops'
        ));
    }

    /**
     * Place an order from the active cart with per-shop fulfillment records.
     */
    public function store(CheckoutRequest $request): RedirectResponse
    {
        $items = $this->cart->items();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        $validated = $request->validated();
        $fallbackMethod = ($validated['shipping_method'] ?? Order::SHIPPING_STANDARD) === Order::SHIPPING_MIXED
            ? Order::SHIPPING_STANDARD
            : ($validated['shipping_method'] ?? Order::SHIPPING_STANDARD);
        $requestedShopShipping = is_array($validated['shop_shipping'] ?? null)
            ? $validated['shop_shipping']
            : [];

        try {
            $result = DB::transaction(function () use ($validated, $items, $requestedShopShipping, $fallbackMethod) {
                $productIds = $items->map(fn ($item) => $item['product']->id)->unique()->all();
                $lockedProducts = Product::with('shop')
                    ->whereIn('id', $productIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $variantIds = $items->map(fn ($item) => $item['variant']?->id)->filter()->unique()->all();
                $lockedVariants = ! empty($variantIds)
                    ? ProductVariant::whereIn('id', $variantIds)->lockForUpdate()->get()->keyBy('id')
                    : collect();

                /** @var Collection<int, array{key: string, product: Product, variant: ?ProductVariant, quantity: int, unit_price: float, line_total: float}> $lockedItems */
                $lockedItems = collect();

                foreach ($items as $item) {
                    $lockedProduct = $lockedProducts->get($item['product']->id);
                    if (! $lockedProduct) {
                        throw new RuntimeException("Product {$item['product']->name} is no longer available.");
                    }

                    if ($lockedProduct->shop && (! $lockedProduct->shop->is_verified || ! $lockedProduct->shop->is_active)) {
                        throw new RuntimeException("{$lockedProduct->name} from {$lockedProduct->shop->name} is currently unavailable for checkout.");
                    }

                    $lockedVariant = null;
                    if ($item['variant'] !== null) {
                        $lockedVariant = $lockedVariants->get($item['variant']->id);
                        if (! $lockedVariant || ! $lockedVariant->is_active || $lockedVariant->product_id !== $lockedProduct->id) {
                            throw new RuntimeException("Selected option for {$lockedProduct->name} is no longer available.");
                        }
                        if ($lockedVariant->stock < $item['quantity']) {
                            throw new RuntimeException("Insufficient stock for {$lockedProduct->name} ({$lockedVariant->label()}). Available: {$lockedVariant->stock}.");
                        }
                    } else {
                        if ($lockedProduct->hasActiveVariants()) {
                            throw new RuntimeException("Please select an option for {$lockedProduct->name}.");
                        }
                        if ($lockedProduct->stock < $item['quantity']) {
                            throw new RuntimeException("Insufficient stock for {$lockedProduct->name}. Available: {$lockedProduct->stock}.");
                        }
                    }

                    $unitPrice = $lockedVariant ? $lockedVariant->effectivePrice($lockedProduct) : (float) $lockedProduct->price;
                    $lockedItems->push([
                        'key' => $item['key'],
                        'product' => $lockedProduct,
                        'variant' => $lockedVariant,
                        'quantity' => $item['quantity'],
                        'unit_price' => $unitPrice,
                        'line_total' => round($unitPrice * $item['quantity'], 2),
                    ]);
                }

                $destinationCity = filled($validated['shipping_city'] ?? null)
                    ? (string) $validated['shipping_city']
                    : null;
                $shopGroups = $this->cart->shopGroups($lockedItems, $destinationCity);
                $resolvedShopShipping = [];
                $chosenPickupShops = collect();

                foreach ($shopGroups as $groupKey => $group) {
                    /** @var ?Shop $shop */
                    $shop = $group['shop'];
                    $method = $requestedShopShipping[$groupKey] ?? $fallbackMethod;

                    if ($method === Order::SHIPPING_PICKUP) {
                        if ($shop === null) {
                            throw ValidationException::withMessages([
                                "shop_shipping.{$groupKey}" => 'Furnish Direct warehouse items ship by courier only and are not eligible for showroom pickup.',
                            ]);
                        }

                        if (! $shop->pickup_enabled || ! $shop->is_active || ! $shop->is_verified) {
                            throw ValidationException::withMessages([
                                "shop_shipping.{$groupKey}" => "{$shop->name} does not offer local showroom pickup. Please choose Standard or Express delivery.",
                            ]);
                        }

                        if ($shopGroups->count() === 1 && ! empty($validated['pickup_shop_id']) && (int) $validated['pickup_shop_id'] !== $shop->id) {
                            throw ValidationException::withMessages([
                                'pickup_shop_id' => 'The selected pickup showroom does not stock the items in your cart.',
                            ]);
                        }

                        $chosenPickupShops->push($shop);
                    }

                    $resolvedShopShipping[$groupKey] = $method;
                }

                $summary = $this->cart->calculateSummaryForItems($lockedItems, $resolvedShopShipping, $fallbackMethod, $destinationCity);

                $appliedCoupon = null;
                if (! empty($summary['coupon_code'])) {
                    $appliedCoupon = Coupon::where('code', $summary['coupon_code'])
                        ->lockForUpdate()
                        ->first();

                    $eligibleSubtotal = $appliedCoupon ? $appliedCoupon->eligibleSubtotalForItems($lockedItems) : 0.00;

                    if (! $appliedCoupon || ($appliedCoupon->shop_id !== null && $eligibleSubtotal <= 0) || ! $appliedCoupon->isValidForSubtotal($eligibleSubtotal)) {
                        throw new RuntimeException('The applied coupon is no longer valid.');
                    }
                }

                $uniqueMethods = collect($resolvedShopShipping)->unique()->values();
                $orderShippingMethod = $uniqueMethods->count() === 1
                    ? $uniqueMethods->first()
                    : Order::SHIPPING_MIXED;

                /** @var ?Shop $primaryPickupShop */
                $primaryPickupShop = $chosenPickupShops->first();
                $pickupAddressSnapshot = null;
                if ($chosenPickupShops->count() === 1 && $primaryPickupShop) {
                    $pickupAddressSnapshot = $primaryPickupShop->name.' — '.$primaryPickupShop->formattedAddress();
                } elseif ($chosenPickupShops->count() > 1) {
                    $pickupAddressSnapshot = 'Multiple Showrooms: '.$chosenPickupShops
                        ->map(fn (Shop $s) => $s->name.' ('.$s->city.')')
                        ->implode('; ');
                }

                $shippingAddress = filled($validated['shipping_address'] ?? null)
                    ? $validated['shipping_address']
                    : ('Showroom Pickup — '.($primaryPickupShop?->address_line ?? 'Partner Showroom'));
                $shippingCity = filled($validated['shipping_city'] ?? null)
                    ? $validated['shipping_city']
                    : ($primaryPickupShop?->city ?? 'N/A');
                $shippingPostalCode = filled($validated['shipping_postal_code'] ?? null)
                    ? $validated['shipping_postal_code']
                    : ($primaryPickupShop?->postal_code ?: '00000');
                $shippingCountry = filled($validated['shipping_country'] ?? null)
                    ? $validated['shipping_country']
                    : ($primaryPickupShop?->country ?? 'Cambodia');

                $order = Order::create([
                    'order_number' => Order::generateOrderNumber(),
                    'user_id' => Auth::id(),
                    'customer_name' => $validated['customer_name'],
                    'customer_email' => $validated['customer_email'],
                    'customer_phone' => $validated['customer_phone'],
                    'shipping_address' => $shippingAddress,
                    'shipping_city' => $shippingCity,
                    'shipping_postal_code' => $shippingPostalCode,
                    'shipping_country' => $shippingCountry,
                    'shipping_method' => $orderShippingMethod,
                    'pickup_shop_id' => $primaryPickupShop?->id,
                    'pickup_address_snapshot' => $pickupAddressSnapshot,
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => Order::PAYMENT_PENDING,
                    'status' => Order::STATUS_PENDING,
                    'subtotal' => $summary['subtotal'],
                    'coupon_code' => $summary['coupon_code'],
                    'discount_amount' => $summary['discount_amount'],
                    'shipping_cost' => $summary['shipping_cost'],
                    'tax_amount' => $summary['tax_amount'],
                    'total' => $summary['total'],
                    'notes' => $validated['notes'] ?? null,
                ]);

                if ($appliedCoupon) {
                    $appliedCoupon->increment('used_count');
                }

                foreach ($shopGroups as $groupKey => $group) {
                    /** @var ?Shop $shop */
                    $shop = $group['shop'];
                    $groupSummary = $summary['group_summaries'][$groupKey];
                    $method = $groupSummary['shipping_method'];

                    $shopPickupAddress = null;
                    $shopPickupHours = null;
                    if ($method === Order::SHIPPING_PICKUP && $shop) {
                        $shopPickupAddress = $shop->name.' — '.$shop->formattedAddress();
                        $shopPickupHours = $shop->opening_hours;
                    } elseif ($shop) {
                        $shopPickupAddress = 'Ships from '.$shop->shortLocation();
                    }

                    $defaultFeeRate = $this->settings->commissionRate();
                    $feeRate = $shop ? $shop->effectiveCommissionRate($defaultFeeRate) : 0.00;
                    $commission = ShopOrder::calculateCommissionBreakdown(
                        (float) $group['subtotal'],
                        (float) $groupSummary['discount_amount'],
                        (float) $groupSummary['shipping_cost'],
                        $feeRate,
                    );

                    $shopOrder = $order->shopOrders()->create([
                        'shop_id' => $shop?->id,
                        'shop_name' => $group['shop_name'],
                        'shipping_method' => $method,
                        'shipping_cost' => $groupSummary['shipping_cost'],
                        'subtotal' => $group['subtotal'],
                        'discount_amount' => $groupSummary['discount_amount'],
                        'platform_fee_rate' => $commission['platform_fee_rate'],
                        'platform_fee_amount' => $commission['platform_fee_amount'],
                        'net_payout_amount' => $commission['net_payout_amount'],
                        'payout_status' => ShopOrder::PAYOUT_UNPAID,
                        'pickup_address_snapshot' => $shopPickupAddress,
                        'pickup_hours_snapshot' => $shopPickupHours,
                        'status' => Order::STATUS_PENDING,
                    ]);

                    foreach ($group['items'] as $item) {
                        $lockedProduct = $item['product'];
                        $lockedVariant = $item['variant'];
                        $itemShop = $lockedProduct->shop;

                        $itemLocationSnapshot = $itemShop
                            ? ($method === Order::SHIPPING_PICKUP && $itemShop->pickup_enabled
                                ? $itemShop->formattedAddress()
                                : ($itemShop->pickup_enabled
                                    ? 'Pickup available ('.$itemShop->shortLocation().')'
                                    : 'Delivery only ('.$itemShop->shortLocation().')'))
                            : null;

                        $order->items()->create([
                            'product_id' => $lockedProduct->id,
                            'shop_id' => $itemShop?->id,
                            'shop_order_id' => $shopOrder->id,
                            'variant_id' => $lockedVariant?->id,
                            'product_name' => $lockedProduct->name,
                            'shop_name' => $itemShop?->name,
                            'variant_label' => $lockedVariant?->label(),
                            'pickup_location_snapshot' => $itemLocationSnapshot,
                            'unit_price' => $item['unit_price'],
                            'quantity' => $item['quantity'],
                            'line_total' => $item['line_total'],
                        ]);

                        if ($lockedVariant) {
                            $lockedVariant->decrement('stock', $item['quantity']);
                        } else {
                            $lockedProduct->decrement('stock', $item['quantity']);
                        }
                    }
                }

                $paymentOutcome = $this->payments->process($order);

                $order->update([
                    'payment_status' => $paymentOutcome['payment_status'],
                    'status' => $paymentOutcome['order_status'],
                    'payment_reference' => $paymentOutcome['reference'],
                ]);

                $payoutStatus = ShopOrder::resolvePayoutStatus($order, $paymentOutcome['order_status']);

                $order->shopOrders()->update([
                    'status' => $paymentOutcome['order_status'],
                    'payout_status' => $payoutStatus,
                ]);

                $this->cart->clear();

                return [
                    'order' => $order,
                    'redirect_url' => $paymentOutcome['redirect_url'],
                ];
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('error', $e->getMessage() ?: 'Unable to place your order. Please try again.');
        }

        /** @var Order $order */
        $order = $result['order'];
        $hasExternalRedirect = ! empty($result['redirect_url']);

        $this->notifications->sendOrderPlacedNotifications(
            $order,
            notifyCustomer: true,
            notifyMerchants: ! $hasExternalRedirect,
        );

        session(['last_order_number' => $order->order_number]);

        if ($hasExternalRedirect) {
            return redirect()->away($result['redirect_url']);
        }

        return redirect()->route('checkout.success', $order)->with('success', 'Order placed successfully!');
    }

    /**
     * Display the order confirmation page.
     */
    public function success(Order $order): View
    {
        $canViewAsGuestSession = Auth::guest()
            && $order->user_id === null
            && session('last_order_number') === $order->order_number;
        $canViewAsAuthorizedUser = Auth::check() && Auth::user()->can('view', $order);

        if (! $canViewAsGuestSession && ! $canViewAsAuthorizedUser) {
            abort(403);
        }

        $order->load(['items', 'shopOrders.items', 'pickupShop']);

        return view('checkout.success', compact('order'));
    }
}
