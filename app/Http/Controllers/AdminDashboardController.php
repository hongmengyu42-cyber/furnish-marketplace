<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Services\StoreMetricsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(private StoreMetricsService $metrics) {}

    /**
     * Display the platform administration overview.
     */
    public function index(): View
    {
        $this->authorize('access-admin');

        return view('admin.dashboard', array_merge(
            $this->metrics->commerceOverview(),
            $this->metrics->platformOverview(),
        ));
    }

    /**
     * Mark a contact inquiry as read.
     */
    public function markMessageRead(ContactMessage $contactMessage): RedirectResponse
    {
        $this->authorize('access-admin');

        $contactMessage->update(['is_read' => true]);

        return redirect()->route('admin.dashboard')->with('success', 'Message marked as read.');
    }
}
