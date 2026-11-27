<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Display the storefront landing page with dynamic featured collections and customer reviews.
     */
    public function __invoke(): View
    {
        $baseProducts = Product::with(['category', 'shop', 'activeVariants'])
            ->publiclyVisible();

        $featuredProducts = (clone $baseProducts)
            ->where('is_featured', true)
            ->latest()
            ->take(8)
            ->get();

        if ($featuredProducts->isEmpty()) {
            $featuredProducts = (clone $baseProducts)
                ->latest()
                ->take(8)
                ->get();
        }

        $categories = Category::withCount('products')
            ->orderBy('name')
            ->get();

        $topReview = Review::with(['user', 'product'])
            ->where('rating', '>=', 4)
            ->latest()
            ->first();

        $spotlightTestimonial = $topReview
            ? [
                'quote' => $topReview->comment,
                'author' => $topReview->user?->name ?? 'Verified Customer',
                'context' => 'Verified buyer'.($topReview->product ? ' · '.$topReview->product->name : ''),
            ]
            : [
                'quote' => 'The oak dining table arrived impeccably finished, and picking up our accent chairs directly from the Phnom Penh showroom made the whole experience effortless.',
                'author' => 'Sophea Lim',
                'context' => 'Interior Architect · Phnom Penh',
            ];

        return view('index', compact('featuredProducts', 'categories', 'spotlightTestimonial'));
    }
}
