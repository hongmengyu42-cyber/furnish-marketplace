<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('access-admin');

        $search = trim((string) $request->input('search', ''));

        $customers = User::query()
            ->where('role', User::ROLE_CUSTOMER)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->withCount('orders')
            ->withSum([
                'orders as lifetime_spend' => fn ($q) => $q->where('status', '!=', Order::STATUS_CANCELLED),
            ], 'total')
            ->withMax('orders', 'created_at')
            ->orderByDesc('lifetime_spend')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.customers.index', compact('customers', 'search'));
    }
}
