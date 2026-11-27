<?php

namespace App\Http\Controllers;

use App\Models\MerchantApplication;
use App\Services\OrderNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MerchantApplicationController extends Controller
{
    public function __construct(private OrderNotificationService $notifications) {}

    /**
     * Show the Sell on Furnish onboarding page and application form/status.
     */
    public function create(Request $request): View
    {
        $user = $request->user();
        $applications = $user
            ? $user->merchantApplications()->latest()->get()
            : collect();

        $hasPending = $applications->contains('status', MerchantApplication::STATUS_PENDING);

        return view('merchant.apply', compact('applications', 'hasPending'));
    }

    /**
     * Submit a new merchant partner showroom application for Admin review.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->canManageShop()) {
            return redirect()
                ->route('sell.index')
                ->with('error', 'Your account already has studio access in Shop Studio.');
        }

        if ($user->merchantApplications()->where('status', MerchantApplication::STATUS_PENDING)->exists()) {
            return redirect()
                ->route('sell.index')
                ->with('error', 'You already have an application pending review.');
        }

        $validated = $request->validate([
            'shop_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'address_line' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:30'],
            'country' => ['required', 'string', 'max:100'],
            'opening_hours' => ['nullable', 'string', 'max:160'],
            'delivery_zones' => ['nullable', 'string', 'max:255'],
            'pitch' => ['required', 'string', 'min:20', 'max:2000'],
        ]);

        $application = MerchantApplication::create([
            ...$validated,
            'user_id' => $user->id,
            'pickup_enabled' => $request->boolean('pickup_enabled'),
            'status' => MerchantApplication::STATUS_PENDING,
        ]);

        $this->notifications->sendMerchantApplicationUpdate($application);

        return redirect()
            ->route('sell.index')
            ->with('success', 'Your partner showroom application has been submitted for Admin review.');
    }
}
