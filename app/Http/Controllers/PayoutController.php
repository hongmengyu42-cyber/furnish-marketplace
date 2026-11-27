<?php

namespace App\Http\Controllers;

use App\Mail\ShopPayoutPaidMail;
use App\Models\Shop;
use App\Models\ShopOrder;
use App\Models\ShopPayout;
use App\Services\StoreSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class PayoutController extends Controller
{
    public function __construct(private StoreSettingsService $settings) {}

    /**
     * Display the merchant ledger, ready-to-settle fulfillments, and payout history.
     */
    public function index(Request $request): View
    {
        $portal = $this->resolvePortal($request);
        $user = $request->user();
        $defaultRate = $this->settings->commissionRate();

        if ($portal === 'shop' && $user->isShopOwner()) {
            $shop = $user->shop;

            $readyOrders = $shop
                ? ShopOrder::with('order')
                    ->where('shop_id', $shop->id)
                    ->where('payout_status', ShopOrder::PAYOUT_READY)
                    ->latest()
                    ->get()
                : collect();

            $pendingOrders = $shop
                ? ShopOrder::with('order')
                    ->where('shop_id', $shop->id)
                    ->where('payout_status', ShopOrder::PAYOUT_UNPAID)
                    ->latest()
                    ->get()
                : collect();

            $payouts = $shop
                ? ShopPayout::with('shop')
                    ->where('shop_id', $shop->id)
                    ->latest('paid_at')
                    ->paginate(12)
                : ShopPayout::whereRaw('1 = 0')->paginate(12);

            $stats = [
                'ready_net' => round((float) $readyOrders->sum('net_payout_amount'), 2),
                'pending_net' => round((float) $pendingOrders->sum('net_payout_amount'), 2),
                'total_settled' => $shop ? round((float) ShopPayout::where('shop_id', $shop->id)->sum('net_amount'), 2) : 0.00,
                'effective_rate' => $shop ? $shop->effectiveCommissionRate($defaultRate) : $defaultRate,
            ];

            return view('payouts.index', compact(
                'portal',
                'shop',
                'readyOrders',
                'pendingOrders',
                'payouts',
                'stats',
                'defaultRate',
            ));
        }

        $shops = Shop::query()
            ->with('owner')
            ->withCount(['shopOrders as ready_orders_count' => fn ($q) => $q->where('payout_status', ShopOrder::PAYOUT_READY)])
            ->withSum(['shopOrders as ready_net_sum' => fn ($q) => $q->where('payout_status', ShopOrder::PAYOUT_READY)], 'net_payout_amount')
            ->withSum(['shopOrders as ready_fee_sum' => fn ($q) => $q->where('payout_status', ShopOrder::PAYOUT_READY)], 'platform_fee_amount')
            ->orderByDesc('ready_net_sum')
            ->orderBy('name')
            ->get();

        $payouts = ShopPayout::with(['shop', 'paidBy'])->latest('paid_at')->paginate(15);

        $stats = [
            'ready_net' => round((float) ShopOrder::where('payout_status', ShopOrder::PAYOUT_READY)->sum('net_payout_amount'), 2),
            'ready_fees' => round((float) ShopOrder::where('payout_status', ShopOrder::PAYOUT_READY)->sum('platform_fee_amount'), 2),
            'total_settled' => round((float) ShopPayout::sum('net_amount'), 2),
            'total_platform_fees' => round((float) ShopPayout::sum('platform_fee_amount'), 2),
        ];

        return view('payouts.index', compact('portal', 'shops', 'payouts', 'stats', 'defaultRate'));
    }

    /**
     * Settle all ready-for-payout fulfillments for a partner studio into a recorded ShopPayout batch.
     */
    public function settle(Request $request, Shop $shop): RedirectResponse
    {
        $this->authorize('access-admin');

        $validated = $request->validate([
            'payout_method' => ['required', Rule::in(array_keys(ShopPayout::METHODS))],
            'payout_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $payout = DB::transaction(function () use ($shop, $validated, $request): ?ShopPayout {
            $readySubOrders = ShopOrder::where('shop_id', $shop->id)
                ->where('payout_status', ShopOrder::PAYOUT_READY)
                ->whereNull('shop_payout_id')
                ->lockForUpdate()
                ->get();

            if ($readySubOrders->isEmpty()) {
                return null;
            }

            $gross = round((float) $readySubOrders->sum(fn (ShopOrder $so) => (float) $so->subtotal - (float) $so->discount_amount + (float) $so->shipping_cost), 2);
            $fees = round((float) $readySubOrders->sum('platform_fee_amount'), 2);
            $net = round((float) $readySubOrders->sum('net_payout_amount'), 2);

            $payout = ShopPayout::create([
                'reference_number' => ShopPayout::generateReferenceNumber(),
                'shop_id' => $shop->id,
                'gross_amount' => $gross,
                'platform_fee_amount' => $fees,
                'net_amount' => $net,
                'status' => ShopPayout::STATUS_PAID,
                'payout_method' => $validated['payout_method'],
                'payout_reference' => $validated['payout_reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'paid_by' => $request->user()->id,
                'paid_at' => now(),
            ]);

            ShopOrder::whereIn('id', $readySubOrders->pluck('id')->all())->update([
                'payout_status' => ShopOrder::PAYOUT_PAID,
                'shop_payout_id' => $payout->id,
            ]);

            return $payout;
        });

        if (! $payout) {
            return back()->with('error', "No settled-eligible orders ready for payout for '{$shop->name}'.");
        }

        $recipient = $shop->email ?: $shop->owner?->email;
        if (filled($recipient)) {
            try {
                Mail::to($recipient)->send(new ShopPayoutPaidMail($payout));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', "Settled payout {$payout->reference_number} (\${$payout->net_amount}) for '{$shop->name}'.");
    }

    /**
     * Update the platform-wide commission percentage (Admin Console only).
     */
    public function updateCommissionRate(Request $request): RedirectResponse
    {
        $this->authorize('access-admin');

        $validated = $request->validate([
            'platform_commission_rate' => ['required', 'numeric', 'min:0', 'max:50'],
        ]);

        $this->settings->update([
            'platform_commission_rate' => number_format((float) $validated['platform_commission_rate'], 2, '.', ''),
        ]);

        return back()->with('success', 'Default marketplace commission rate updated.');
    }

    private function resolvePortal(Request $request): string
    {
        if ($request->routeIs('admin.*')) {
            $this->authorize('access-admin');

            return 'admin';
        }

        $this->authorize('access-shop');

        return $request->user()->isAdmin() ? 'admin' : 'shop';
    }
}
