<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Services\OrderNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopManagementController extends Controller
{
    public function __construct(private OrderNotificationService $notifications) {}

    /**
     * Display all partner shops, locations, verification state, and moderation actions.
     */
    public function index(Request $request): View
    {
        $this->authorize('access-admin');

        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');

        $shops = Shop::query()
            ->with('owner')
            ->withCount('products')
            ->when($status === 'pending', fn ($q) => $q->where('is_verified', false))
            ->when($status === 'verified', fn ($q) => $q->where('is_verified', true)->where('is_active', true))
            ->when($status === 'suspended', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('country', 'like', "%{$search}%")
                        ->orWhereHas('owner', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->orderBy('is_verified')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all' => Shop::count(),
            'pending' => Shop::where('is_verified', false)->count(),
            'verified' => Shop::where('is_verified', true)->where('is_active', true)->count(),
            'suspended' => Shop::where('is_active', false)->count(),
        ];

        return view('admin.shops.index', compact('shops', 'search', 'status', 'counts'));
    }

    /**
     * Approve or revoke verification for a partner shop location.
     */
    public function verify(Shop $shop): RedirectResponse
    {
        $this->authorize('access-admin');

        $shop->update(['is_verified' => ! $shop->is_verified]);
        $this->notifications->sendShopStatusUpdate($shop, $shop->is_verified ? 'verified' : 'unverified');

        $label = $shop->is_verified ? 'verified and published to storefront' : 'moved back to pending review';

        return back()->with('success', "Shop '{$shop->name}' {$label}.");
    }

    /**
     * Activate or suspend a partner shop from the marketplace.
     */
    public function toggleActive(Shop $shop): RedirectResponse
    {
        $this->authorize('access-admin');

        $shop->update(['is_active' => ! $shop->is_active]);
        $this->notifications->sendShopStatusUpdate($shop, $shop->is_active ? 'reactivated' : 'suspended');

        $label = $shop->is_active ? 'reactivated' : 'suspended from storefront';

        return back()->with('success', "Shop '{$shop->name}' {$label}.");
    }
}
