<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    /**
     * Display the back-office product catalog & stock table for Shop Owners and Admins.
     */
    public function index(Request $request): View
    {
        $this->authorize('access-shop');

        $user = $request->user();
        $shop = $user->shop;
        $scopeToShop = $user->isShopOwner();

        $search = trim((string) $request->input('search', ''));
        $categorySlug = (string) $request->input('category', '');
        $stockFilter = (string) $request->input('stock', '');

        $products = Product::query()
            ->with(['category', 'shop', 'activeVariants'])
            ->withCount('variants')
            ->when($scopeToShop, function ($q) use ($shop): void {
                if ($shop) {
                    $q->where('shop_id', $shop->id);
                } else {
                    $q->whereRaw('1 = 0');
                }
            })
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('material', 'like', "%{$search}%")
                        ->orWhereHas('activeVariants', fn ($v) => $v->where('sku', 'like', "%{$search}%"));
                });
            })
            ->when($categorySlug !== '', fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $categorySlug)))
            ->when($stockFilter === 'low', function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where(function ($noVar): void {
                        $noVar->whereDoesntHave('activeVariants')->where('stock', '<=', 5);
                    })->orWhereHas('activeVariants', fn ($v) => $v->where('stock', '<=', 5));
                });
            })
            ->when($stockFilter === 'out', function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where(function ($noVar): void {
                        $noVar->whereDoesntHave('activeVariants')->where('stock', '<=', 0);
                    })->orWhere(function ($withVar): void {
                        $withVar->whereHas('activeVariants')
                            ->whereDoesntHave('activeVariants', fn ($v) => $v->where('stock', '>', 0));
                    });
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('shop.products.index', compact('products', 'categories', 'search', 'categorySlug', 'stockFilter', 'shop', 'scopeToShop'));
    }
}
