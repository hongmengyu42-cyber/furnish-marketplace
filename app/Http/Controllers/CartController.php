<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    /**
     * Display the shopping cart.
     */
    public function index(): View
    {
        $items = $this->cart->items();
        $summary = $this->cart->calculateSummary();

        return view('cart.index', compact('items', 'summary'));
    }

    /**
     * Add a product (or specific variant) to the shopping cart.
     */
    public function add(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
        ]);

        $quantity = (int) ($validated['quantity'] ?? 1);
        $variant = ! empty($validated['variant_id'])
            ? ProductVariant::find((int) $validated['variant_id'])
            : null;

        try {
            $this->cart->add($product, $quantity, $variant);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $label = $variant ? "{$product->name} ({$variant->label()})" : $product->name;

        return back()->with('success', "{$label} added to your cart.");
    }

    /**
     * Update the quantity of a product (or variant) in the cart.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
            'variant_id' => ['nullable', 'integer'],
        ]);

        $variant = ! empty($validated['variant_id'])
            ? ProductVariant::find((int) $validated['variant_id'])
            : null;

        try {
            $this->cart->update($product, (int) $validated['quantity'], $variant);
        } catch (RuntimeException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        return redirect()->route('cart.index')->with('success', 'Cart updated.');
    }

    /**
     * Remove a product (or variant) from the cart.
     */
    public function remove(Request $request, Product $product): RedirectResponse
    {
        $variant = $request->filled('variant_id')
            ? ProductVariant::find($request->integer('variant_id'))
            : null;

        $this->cart->remove($product, $variant);

        $label = $variant ? "{$product->name} ({$variant->label()})" : $product->name;

        return redirect()->route('cart.index')->with('success', "{$label} removed from cart.");
    }

    /**
     * Empty the entire cart.
     */
    public function clear(): RedirectResponse
    {
        $this->cart->clear();

        return redirect()->route('cart.index')->with('success', 'Cart cleared.');
    }

    /**
     * Apply a promotional coupon code to the cart.
     */
    public function applyCoupon(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:50'],
        ]);

        try {
            $coupon = $this->cart->applyCoupon($validated['coupon_code']);
        } catch (RuntimeException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        return redirect()->route('cart.index')->with('success', "Coupon {$coupon->code} applied.");
    }

    /**
     * Remove the applied coupon code from the cart.
     */
    public function removeCoupon(): RedirectResponse
    {
        $this->cart->removeCoupon();

        return redirect()->route('cart.index')->with('success', 'Coupon removed.');
    }
}
