<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    /**
     * Display platform accounts with role filters and role-assignment controls.
     */
    public function index(Request $request): View
    {
        $this->authorize('access-admin');

        $search = trim((string) $request->input('search', ''));
        $roleFilter = (string) $request->input('role', '');

        $users = User::query()
            ->when(in_array($roleFilter, User::ROLES, true), fn ($q) => $q->where('role', $roleFilter))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->withCount('orders')
            ->orderByRaw("CASE role WHEN 'admin' THEN 0 WHEN 'shop_owner' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) as count')
            ->groupBy('role')
            ->pluck('count', 'role');

        return view('admin.users.index', compact('users', 'search', 'roleFilter', 'roleCounts'));
    }

    /**
     * Update a user's assigned portal role cleanly with safety checks.
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $this->authorize('access-admin');

        $validated = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
        ]);

        $newRole = $validated['role'];

        if ($user->id === $request->user()->id && $newRole !== User::ROLE_ADMIN) {
            return back()->with('error', 'You cannot remove your own Administrator role while signed in.');
        }

        if ($user->isAdmin() && $newRole !== User::ROLE_ADMIN) {
            $remainingAdmins = User::where('role', User::ROLE_ADMIN)
                ->where('id', '!=', $user->id)
                ->count();

            if ($remainingAdmins === 0) {
                return back()->with('error', 'At least one Administrator account must remain active.');
            }
        }

        $user->update(['role' => $newRole]);

        $redirectQuery = array_filter([
            'search' => $request->input('search'),
            'role' => $request->input('filter_role'),
        ], static fn ($value): bool => filled($value));

        return redirect()
            ->route('admin.users.index', $redirectQuery)
            ->with('success', "Updated {$user->name}'s role to {$user->roleLabel()}.");
    }
}
