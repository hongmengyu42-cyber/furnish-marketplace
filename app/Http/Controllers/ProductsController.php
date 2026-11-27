<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Services\ProductMediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductsController extends Controller
{
    public function __construct(private ProductMediaService $media) {}

    /**
     * Display a filtered, sorted, and paginated listing of products.
     */
    public function index(Request $request)
    {
        $query = Product::query()
            ->with(['category', 'shop', 'activeVariants'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->publiclyVisible();

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('material', 'like', "%{$search}%")
                    ->orWhereHas('activeVariants', fn ($v) => $v->where('sku', 'like', "%{$search}%"));
            });
        }

        if ($categorySlug = $request->input('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($city = trim((string) $request->input('city', ''))) {
            $query->whereHas('shop', fn ($s) => $s->publiclyVisible()->where('city', $city));
        }

        if ($request->boolean('pickup_only')) {
            $query->whereHas('shop', fn ($s) => $s->publiclyVisible()->where('pickup_enabled', true));
        }

        $priceRanges = (array) $request->input('price', []);
        if (! empty($priceRanges)) {
            $query->where(function ($q) use ($priceRanges) {
                if (in_array('under_100', $priceRanges, true)) {
                    $q->orWhere('price', '<', 100);
                }
                if (in_array('100_300', $priceRanges, true)) {
                    $q->orWhereBetween('price', [100, 300]);
                }
                if (in_array('above_300', $priceRanges, true)) {
                    $q->orWhere('price', '>', 300);
                }
            });
        }

        $colors = array_filter((array) $request->input('color', []));
        if (! empty($colors)) {
            $query->where(function ($q) use ($colors) {
                $q->whereIn('color', $colors)
                    ->orWhereHas('activeVariants', fn ($v) => $v->whereIn('color', $colors));
            });
        }

        if ($request->boolean('in_stock')) {
            $query->where(function ($q) {
                $q->whereHas('activeVariants', fn ($v) => $v->where('stock', '>', 0))
                    ->orWhere(function ($noVar) {
                        $noVar->whereDoesntHave('activeVariants')
                            ->where('stock', '>', 0);
                    });
            });
        }

        match ($request->input('sort', 'newest')) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'name_asc' => $query->orderBy('name', 'asc'),
            default => $query->orderBy('created_at', 'desc'),
        };

        $products = $query->paginate(12)->withQueryString();
        $categories = Category::withCount('products')->orderBy('name')->get();
        $cities = Shop::publiclyVisible()->select('city')->distinct()->orderBy('city')->pluck('city');
        $colorsList = Product::COLORS;
        $wishlistProductIds = Auth::check()
            ? Auth::user()->wishlists()->pluck('product_id')->all()
            : [];

        return view('products.page', compact('products', 'categories', 'cities', 'colorsList', 'wishlistProductIds'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $this->authorize('create', Product::class);

        $user = $request->user();
        if ($user->isShopOwner() && ! $user->shop) {
            return redirect()
                ->route('shop.profile.edit')
                ->with('error', 'Please complete your Shop Profile & Location before adding products.');
        }

        $categories = Category::orderBy('name')->get();
        $colorsList = Product::COLORS;
        $shops = $user->isAdmin() ? Shop::orderBy('name')->get(['id', 'name', 'city']) : collect();
        $portal = $this->resolveProductPortal($request);

        return view('products.create', compact('categories', 'colorsList', 'shops', 'portal'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request)
    {
        $user = $request->user();
        if ($user->isShopOwner() && ! $user->shop) {
            return redirect()
                ->route('shop.profile.edit')
                ->with('error', 'Please complete your Shop Profile & Location before adding products.');
        }

        $data = $request->safe()->except(['image_file', 'gallery_files', 'remove_gallery_ids', 'variants', 'variants_submitted']);
        $data['is_featured'] = $request->boolean('is_featured');
        if ($user->isShopOwner()) {
            $data['shop_id'] = $user->shop->id;
        }

        if ($request->hasFile('image_file')) {
            $data['image_url'] = $this->media->store($request->file('image_file'), 'products');
        }

        DB::transaction(function () use ($request, $data): void {
            $product = Product::create($data);
            $this->storeGalleryImages($request, $product);
            $this->syncVariants($request, $product);
        });

        if ($request->input('redirect_to') === 'shop') {
            return redirect()->route('shop.products.index')->with('success', 'Product created successfully.');
        }

        return redirect()->route('products.index')->with('success', 'Product created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product)
    {
        $product->load(['category', 'shop', 'images', 'activeVariants', 'reviews.user'])
            ->loadAvg('reviews', 'rating')
            ->loadCount('reviews');

        if (! $product->isPubliclyVisible()) {
            $viewer = Auth::user();
            $canPreview = $viewer && ($viewer->isAdmin() || $viewer->can('update', $product));
            abort_unless($canPreview, 404);
        }

        $isWishlisted = Auth::check()
            && Auth::user()->wishlists()->where('product_id', $product->id)->exists();

        $relatedProducts = Product::query()
            ->with('shop')
            ->where('id', '!=', $product->id)
            ->publiclyVisible()
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->latest()
            ->take(4)
            ->get();

        return view('products.show', compact('product', 'relatedProducts', 'isWishlisted'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, Product $product)
    {
        $this->authorize('update', $product);

        $product->load(['images', 'variants', 'shop']);
        $categories = Category::orderBy('name')->get();
        $colorsList = Product::COLORS;
        $shops = $request->user()->isAdmin() ? Shop::orderBy('name')->get(['id', 'name', 'city']) : collect();
        $portal = $this->resolveProductPortal($request);

        return view('products.update', compact('product', 'categories', 'colorsList', 'shops', 'portal'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, Product $product)
    {
        $user = $request->user();
        $data = $request->safe()->except(['image_file', 'gallery_files', 'remove_gallery_ids', 'variants', 'variants_submitted']);
        $data['is_featured'] = $request->boolean('is_featured');
        if ($user->isShopOwner()) {
            $data['shop_id'] = $user->shop->id;
        } elseif (! array_key_exists('shop_id', $data)) {
            $data['shop_id'] = $product->shop_id;
        }

        if ($request->hasFile('image_file')) {
            $this->media->delete($product->image_url);
            $data['image_url'] = $this->media->store($request->file('image_file'), 'products');
        }

        DB::transaction(function () use ($request, $product, $data): void {
            $product->update($data);

            $removeIds = (array) $request->input('remove_gallery_ids', []);
            if (! empty($removeIds)) {
                $imagesToDelete = $product->images()->whereIn('id', $removeIds)->get();
                foreach ($imagesToDelete as $galleryImage) {
                    $this->media->delete($galleryImage->image_url);
                    $galleryImage->delete();
                }
            }

            $this->storeGalleryImages($request, $product);
            $this->syncVariants($request, $product);
        });

        if ($request->input('redirect_to') === 'shop') {
            return redirect()->route('shop.products.index')->with('success', 'Product updated successfully.');
        }

        return redirect()->route('products.show', $product)->with('success', 'Product updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Product $product)
    {
        $this->authorize('delete', $product);

        $product->delete();

        if ($request->input('redirect_to') === 'shop') {
            return redirect()->route('shop.products.index')->with('success', 'Product moved to trash.');
        }

        return redirect()->route('products.index')->with('success', 'Product deleted successfully.');
    }

    private function resolveProductPortal(Request $request): string
    {
        if ($request->query('portal') === 'shop') {
            return 'shop';
        }

        if ($request->query('portal') === 'admin' && $request->user()?->isAdmin()) {
            return 'admin';
        }

        return $request->user()?->isAdmin() ? 'admin' : 'shop';
    }

    /**
     * Persist variants submitted from the product form.
     */
    private function syncVariants(StoreProductRequest $request, Product $product): void
    {
        if (! $request->boolean('variants_submitted') && ! $request->has('variants')) {
            return;
        }

        $variantsData = (array) ($request->validated('variants') ?? []);
        $keptIds = [];

        foreach ($variantsData as $row) {
            $payload = [
                'sku' => $row['sku'] ?? null,
                'color' => $row['color'] ?? null,
                'size' => $row['size'] ?? null,
                'price_adjustment' => (float) ($row['price_adjustment'] ?? 0),
                'stock' => (int) ($row['stock'] ?? 0),
                'is_active' => array_key_exists('is_active', $row) ? (bool) $row['is_active'] : true,
            ];

            $existing = ! empty($row['id'])
                ? $product->variants()->find((int) $row['id'])
                : null;

            if ($existing) {
                $existing->update($payload);
                $keptIds[] = $existing->id;
            } else {
                $created = $product->variants()->create($payload);
                $keptIds[] = $created->id;
            }
        }

        $product->variants()
            ->when(! empty($keptIds), fn ($q) => $q->whereNotIn('id', $keptIds))
            ->delete();
    }

    /**
     * Store uploaded gallery images for a product.
     */
    private function storeGalleryImages(Request $request, Product $product): void
    {
        if (! $request->hasFile('gallery_files')) {
            return;
        }

        $nextOrder = ((int) $product->images()->max('sort_order')) + 1;

        foreach ((array) $request->file('gallery_files') as $file) {
            if (! $file) {
                continue;
            }
            $product->images()->create([
                'image_url' => $this->media->store($file, 'products/gallery'),
                'sort_order' => $nextOrder++,
            ]);
        }
    }
}
