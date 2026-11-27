<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductMediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductTrashController extends Controller
{
    public function __construct(private ProductMediaService $media) {}

    public function index(): View
    {
        $this->authorize('access-admin');

        $trashedProducts = Product::onlyTrashed()
            ->with('category')
            ->latest('deleted_at')
            ->paginate(15);

        return view('admin.products.trashed', compact('trashedProducts'));
    }

    public function restore(Product $product): RedirectResponse
    {
        $this->authorize('restore', $product);

        if (! $product->trashed()) {
            return redirect()->route('admin.products.trashed')->with('error', 'Product is not in trash.');
        }

        $product->restore();

        return redirect()->route('admin.products.trashed')->with('success', "Product '{$product->name}' restored to catalog.");
    }

    public function forceDelete(Product $product): RedirectResponse
    {
        $this->authorize('forceDelete', $product);

        if (! $product->trashed()) {
            return redirect()->route('admin.products.trashed')->with('error', 'Move product to trash before permanently deleting it.');
        }

        $this->media->delete($product->image_url);
        foreach ($product->images()->get() as $galleryImage) {
            $this->media->delete($galleryImage->image_url);
        }

        $name = $product->name;
        $product->forceDelete();

        return redirect()->route('admin.products.trashed')->with('success', "Product '{$name}' permanently deleted.");
    }
}
