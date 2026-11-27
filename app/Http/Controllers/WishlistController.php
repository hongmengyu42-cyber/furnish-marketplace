<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    /**
     * Display the authenticated user's saved wishlist products.
     */
    public function index(Request $request): View
    {
        $products = $request->user()
            ->wishlistProducts()
            ->with('category')
            ->latest('wishlists.created_at')
            ->paginate(12);

        return view('wishlist.index', compact('products'));
    }

    /**
     * Toggle a product in or out of the user's wishlist.
     */
    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $existing = Wishlist::where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return back()->with('success', "{$product->name} removed from your wishlist.");
        }

        Wishlist::create([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
        ]);

        return back()->with('success', "{$product->name} saved to your wishlist.");
    }
}
