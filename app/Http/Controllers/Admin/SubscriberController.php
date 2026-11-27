<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('access-admin');

        $status = (string) $request->query('status', 'active');
        $search = trim((string) $request->query('search', ''));

        $subscribers = NewsletterSubscriber::query()
            ->when($status === 'active', fn ($q) => $q->whereNull('unsubscribed_at'))
            ->when($status === 'unsubscribed', fn ($q) => $q->whereNotNull('unsubscribed_at'))
            ->when($search !== '', fn ($q) => $q->where('email', 'like', "%{$search}%"))
            ->latest('subscribed_at')
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'active' => NewsletterSubscriber::whereNull('unsubscribed_at')->count(),
            'unsubscribed' => NewsletterSubscriber::whereNotNull('unsubscribed_at')->count(),
            'all' => NewsletterSubscriber::count(),
        ];

        return view('admin.subscribers.index', compact('subscribers', 'status', 'search', 'counts'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorize('access-admin');

        $status = (string) $request->query('status', 'active');
        $rows = NewsletterSubscriber::query()
            ->when($status === 'active', fn ($q) => $q->whereNull('unsubscribed_at'))
            ->when($status === 'unsubscribed', fn ($q) => $q->whereNotNull('unsubscribed_at'))
            ->orderBy('email')
            ->get();

        $filename = 'furnish-subscribers-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Email', 'Status', 'Subscribed At', 'Unsubscribed At']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $this->escapeCsvCell($row->email),
                    $row->isActive() ? 'Active' : 'Unsubscribed',
                    $row->subscribed_at?->toIso8601String() ?? '',
                    $row->unsubscribed_at?->toIso8601String() ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function destroy(NewsletterSubscriber $subscriber): RedirectResponse
    {
        $this->authorize('access-admin');

        $subscriber->delete();

        return back()->with('success', 'Subscriber record removed.');
    }

    private function escapeCsvCell(string $value): string
    {
        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
