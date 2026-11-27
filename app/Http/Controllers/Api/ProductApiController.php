<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Product::query()
            ->with(['category', 'shop', 'activeVariants'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->publiclyVisible();

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhereHas('activeVariants', fn ($v) => $v->where('sku', 'like', "%{$search}%"));
            });
        }

        if ($category = $request->input('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $category));
        }

        if ($request->boolean('in_stock')) {
            $query->where(function ($q): void {
                $q->whereHas('activeVariants', fn ($v) => $v->where('stock', '>', 0))
                    ->orWhere(function ($noVar): void {
                        $noVar->whereDoesntHave('activeVariants')->where('stock', '>', 0);
                    });
            });
        }

        $products = $query->latest()->paginate(min(50, max(1, (int) $request->input('per_page', 12))));

        return ProductResource::collection($products);
    }

    public function show(Product $product): ProductResource
    {
        $product->load(['category', 'shop', 'images', 'activeVariants'])
            ->loadAvg('reviews', 'rating')
            ->loadCount('reviews');

        abort_unless($product->isPubliclyVisible(), 404);

        return new ProductResource($product);
    }

    public function categories(): AnonymousResourceCollection
    {
        $categories = Category::withCount([
            'products' => fn ($q) => $q->publiclyVisible(),
        ])->orderBy('name')->get();

        return CategoryResource::collection($categories);
    }
}
