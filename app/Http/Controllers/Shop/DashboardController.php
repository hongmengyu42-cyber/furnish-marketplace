<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Services\StoreMetricsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private StoreMetricsService $metrics) {}

    /**
     * Display the Shop Owner store operations workspace overview.
     */
    public function index(Request $request): View
    {
        $this->authorize('access-shop');

        $user = $request->user();
        $shop = $user->shop;
        $scopeToShop = $user->isShopOwner();

        return view('shop.dashboard', array_merge(
            $this->metrics->commerceOverview($shop, $scopeToShop),
            [
                'shop' => $shop,
                'isScopedToOwnerShop' => $scopeToShop,
            ]
        ));
    }
}
