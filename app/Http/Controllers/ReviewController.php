<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Store or update a user's review for a product.
     */
    public function store(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:120'],
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        $user = $request->user();

        $hasPurchased = Order::where('user_id', $user->id)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->exists();

        Review::updateOrCreate(
            [
                'product_id' => $product->id,
                'user_id' => $user->id,
            ],
            [
                'rating' => $validated['rating'],
                'title' => $validated['title'] ?? null,
                'comment' => $validated['comment'],
                'is_verified_purchase' => $hasPurchased,
            ]
        );

        return redirect()->route('products.show', $product)->with('success', 'Thank you! Your review has been published.');
    }

    /**
     * Delete a product review (author or admin).
     */
    public function destroy(Request $request, Review $review): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isAdmin() && $review->user_id !== $user->id) {
            abort(403);
        }

        $productId = $review->product_id;
        $review->delete();

        return redirect()->route('products.show', $productId)->with('success', 'Review deleted.');
    }
}
