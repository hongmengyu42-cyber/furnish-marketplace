<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MerchantApplication;
use App\Models\Shop;
use App\Models\User;
use App\Services\OrderNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MerchantApplicationController extends Controller
{
    public function __construct(private OrderNotificationService $notifications) {}

    /**
     * List merchant partner applications filterable by review status.
     */
    public function index(Request $request): View
    {
        $this->authorize('access-admin');

        $status = (string) $request->query('status', 'pending');

        $applications = MerchantApplication::query()
            ->with(['user', 'reviewer'])
            ->when(
                in_array($status, MerchantApplication::STATUSES, true),
                fn ($q) => $q->where('status', $status)
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all' => MerchantApplication::count(),
            'pending' => MerchantApplication::where('status', MerchantApplication::STATUS_PENDING)->count(),
            'approved' => MerchantApplication::where('status', MerchantApplication::STATUS_APPROVED)->count(),
            'rejected' => MerchantApplication::where('status', MerchantApplication::STATUS_REJECTED)->count(),
        ];

        return view('admin.applications.index', compact('applications', 'status', 'counts'));
    }

    /**
     * Approve a partner application: promote applicant to Shop Owner, provision verified Shop, and email applicant.
     */
    public function approve(Request $request, MerchantApplication $application): RedirectResponse
    {
        $this->authorize('access-admin');

        $validated = $request->validate([
            'reviewer_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $alreadyApproved = false;

        DB::transaction(function () use ($application, $validated, $request, &$alreadyApproved): void {
            $locked = MerchantApplication::with('user')
                ->where('id', $application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === MerchantApplication::STATUS_APPROVED) {
                $alreadyApproved = true;

                return;
            }

            $applicant = $locked->user;
            if ($applicant && $applicant->role === User::ROLE_CUSTOMER) {
                $applicant->update(['role' => User::ROLE_SHOP_OWNER]);
            }

            if ($applicant) {
                $existingShop = Shop::where('user_id', $applicant->id)->first();
                $baseSlug = Str::slug($locked->shop_name) ?: 'shop-'.$applicant->id;
                $slug = $existingShop?->slug;

                if (! $slug) {
                    $slug = $baseSlug;
                    $suffix = 1;
                    while (Shop::where('slug', $slug)->exists()) {
                        $slug = "{$baseSlug}-{$suffix}";
                        $suffix++;
                    }
                }

                Shop::updateOrCreate(
                    ['user_id' => $applicant->id],
                    [
                        'name' => $locked->shop_name,
                        'slug' => $slug,
                        'description' => $locked->pitch,
                        'email' => $applicant->email,
                        'phone' => $locked->phone,
                        'address_line' => $locked->address_line,
                        'city' => $locked->city,
                        'state' => $locked->state,
                        'postal_code' => $locked->postal_code,
                        'country' => $locked->country,
                        'pickup_enabled' => $locked->pickup_enabled,
                        'opening_hours' => $locked->opening_hours,
                        'delivery_zones' => $locked->delivery_zones,
                        'is_verified' => true,
                        'is_active' => true,
                    ]
                );
            }

            $locked->update([
                'status' => MerchantApplication::STATUS_APPROVED,
                'reviewed_by' => $request->user()->id,
                'reviewer_notes' => $validated['reviewer_notes'] ?? $locked->reviewer_notes,
                'reviewed_at' => now(),
            ]);
        });

        if ($alreadyApproved) {
            return back()->with('error', 'This application was already approved.');
        }

        $this->notifications->sendMerchantApplicationUpdate($application->fresh('user'));

        return back()->with('success', "Approved '{$application->shop_name}'. Applicant promoted to Shop Owner with a verified showroom.");
    }

    /**
     * Reject a partner application with clear reviewer feedback and email notification.
     */
    public function reject(Request $request, MerchantApplication $application): RedirectResponse
    {
        $this->authorize('access-admin');

        $validated = $request->validate([
            'reviewer_notes' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($application, $validated, $request): void {
            $locked = MerchantApplication::where('id', $application->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status' => MerchantApplication::STATUS_REJECTED,
                'reviewed_by' => $request->user()->id,
                'reviewer_notes' => $validated['reviewer_notes'],
                'reviewed_at' => now(),
            ]);
        });

        $this->notifications->sendMerchantApplicationUpdate($application->fresh('user'));

        return back()->with('success', "Application for '{$application->shop_name}' rejected with feedback sent to the applicant.");
    }
}
