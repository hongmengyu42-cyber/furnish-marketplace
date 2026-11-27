<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $portal = $this->authorizePortal($request);

        $categories = Category::query()
            ->withCount([
                'products',
                'products as trashed_products_count' => fn ($q) => $q->onlyTrashed(),
            ])
            ->orderBy('name')
            ->paginate(15);

        return view('admin.categories.index', compact('categories', 'portal'));
    }

    public function store(Request $request): RedirectResponse
    {
        $portal = $this->authorizePortal($request);

        $this->prepareSlug($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')],
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('categories', 'slug')],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        Category::create($validated);

        return redirect()->route("{$portal}.categories.index")->with('success', 'Category created.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $portal = $this->authorizePortal($request);

        $this->prepareSlug($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category->id)],
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('categories', 'slug')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $category->update($validated);

        return redirect()->route("{$portal}.categories.index")->with('success', "Category '{$category->name}' updated.");
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $portal = $this->authorizePortal($request);

        if ($category->products()->withTrashed()->exists()) {
            return redirect()
                ->route("{$portal}.categories.index")
                ->with('error', "Cannot delete '{$category->name}' while products (including trashed items) are assigned to it.");
        }

        $category->delete();

        return redirect()->route("{$portal}.categories.index")->with('success', 'Category deleted.');
    }

    private function authorizePortal(Request $request): string
    {
        $isAdminPortal = $request->routeIs('admin.*');
        $this->authorize($isAdminPortal ? 'access-admin' : 'access-shop');

        return $isAdminPortal ? 'admin' : 'shop';
    }

    private function prepareSlug(Request $request): void
    {
        $rawSlug = trim((string) $request->input('slug', ''));
        $source = $rawSlug !== '' ? $rawSlug : (string) $request->input('name', '');
        $slug = Str::slug($source);

        if ($slug === '' && $source !== '') {
            $slug = 'category-'.Str::lower(Str::random(6));
        }

        $request->merge(['slug' => $slug]);
    }
}
