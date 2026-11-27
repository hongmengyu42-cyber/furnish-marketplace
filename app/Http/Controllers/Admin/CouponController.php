<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Shop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $portal = $this->authorizePortal($request);
        $user = $request->user();

        $query = Coupon::with('shop');

        if ($portal === 'shop' && $user->isShopOwner()) {
            $shop = $user->shop;
            if ($shop) {
                $query->where('shop_id', $shop->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $coupons = $query->latest()->paginate(15);
        $shops = $portal === 'admin' ? Shop::orderBy('name')->get(['id', 'name', 'city']) : collect();

        return view('admin.coupons.index', compact('coupons', 'portal', 'shops'));
    }

    public function store(Request $request): RedirectResponse
    {
        $portal = $this->authorizePortal($request);
        $user = $request->user();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('coupons', 'code')],
            'type' => ['required', Rule::in([Coupon::TYPE_PERCENT, Coupon::TYPE_FIXED])],
            'value' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
            'shop_id' => ['nullable', 'integer', 'exists:shops,id'],
        ]);

        if ($validated['type'] === Coupon::TYPE_PERCENT && (float) $validated['value'] > 100) {
            return back()->withInput()->withErrors(['value' => 'Percentage discount cannot exceed 100%.']);
        }

        $shopId = null;
        if ($portal === 'shop' && $user->isShopOwner()) {
            if (! $user->shop) {
                return back()->withInput()->with('error', 'Please complete your Shop Profile before creating studio coupons.');
            }
            $shopId = $user->shop->id;
        } elseif ($portal === 'admin' && ! empty($validated['shop_id'])) {
            $shopId = (int) $validated['shop_id'];
        }

        Coupon::create([
            ...$validated,
            'shop_id' => $shopId,
            'code' => strtoupper($validated['code']),
            'is_active' => true,
        ]);

        return redirect()->route("{$portal}.coupons.index")->with('success', 'Coupon created.');
    }

    public function toggle(Request $request, Coupon $coupon): RedirectResponse
    {
        $portal = $this->authorizePortal($request);
        $this->authorizeCouponOwnership($request, $portal, $coupon);

        $coupon->update(['is_active' => ! $coupon->is_active]);

        return redirect()->route("{$portal}.coupons.index")->with('success', "Coupon {$coupon->code} status updated.");
    }

    public function destroy(Request $request, Coupon $coupon): RedirectResponse
    {
        $portal = $this->authorizePortal($request);
        $this->authorizeCouponOwnership($request, $portal, $coupon);

        $coupon->delete();

        return redirect()->route("{$portal}.coupons.index")->with('success', 'Coupon deleted.');
    }

    private function authorizePortal(Request $request): string
    {
        $isAdminPortal = $request->routeIs('admin.*');
        $this->authorize($isAdminPortal ? 'access-admin' : 'access-shop');

        return $isAdminPortal ? 'admin' : 'shop';
    }

    private function authorizeCouponOwnership(Request $request, string $portal, Coupon $coupon): void
    {
        $user = $request->user();
        if ($portal === 'shop' && $user && $user->isShopOwner()) {
            if (! $user->shop || $coupon->shop_id !== $user->shop->id) {
                abort(403);
            }
        }
    }
}
