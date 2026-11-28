<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    /**
     * Display platform accounts with role/status filters, role assignment, suspension, and guarded deletion controls.
     */
    public function index(Request $request): View
    {
        $this->authorize('access-admin');

        $search = trim((string) $request->input('search', ''));
        $roleFilter = (string) $request->input('role', '');
        $statusFilter = (string) $request->input('status', '');

        $users = User::query()
            ->when(in_array($roleFilter, User::ROLES, true), fn ($q) => $q->where('role', $roleFilter))
            ->when($statusFilter === 'suspended', fn ($q) => $q->where('is_active', false))
            ->when($statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->with('shop:id,user_id,name')
            ->withCount(['orders', 'reviews', 'merchantApplications', 'returnRequests'])
            ->orderByRaw("CASE role WHEN 'admin' THEN 0 WHEN 'shop_owner' THEN 1 ELSE 2 END")
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) as count')
            ->groupBy('role')
            ->pluck('count', 'role');

        $suspendedCount = User::where('is_active', false)->count();
        $auditActorIds = $this->auditActorIdsForPage($users->pluck('id')->all());

        return view('admin.users.index', compact(
            'users',
            'search',
            'roleFilter',
            'statusFilter',
            'roleCounts',
            'suspendedCount',
            'auditActorIds'
        ));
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

        if ($error = $this->guardProtectedAdmin($request, $user, 'role', $newRole)) {
            return $this->redirectToIndex($request, 'error', $error);
        }

        $user->update(['role' => $newRole]);

        return $this->redirectToIndex(
            $request,
            'success',
            "Updated {$user->name}'s role to {$user->roleLabel()}."
        );
    }

    /**
     * Suspend or reactivate a user account without destroying historical records.
     */
    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $this->authorize('access-admin');

        if ($error = $this->guardProtectedAdmin($request, $user, 'suspend')) {
            return $this->redirectToIndex($request, 'error', $error);
        }

        $activate = $user->isSuspended();

        $user->forceFill([
            'is_active' => $activate,
            'suspended_at' => $activate ? null : now(),
            'remember_token' => $activate ? $user->remember_token : Str::random(60),
        ])->save();

        if (! $activate) {
            $this->revokeDatabaseSessions($user->id);
        }

        $message = $activate
            ? "Reactivated {$user->name}'s account."
            : "Suspended {$user->name}'s account and revoked active sessions.";

        return $this->redirectToIndex($request, 'success', $message);
    }

    /**
     * Permanently delete an empty/spam user account only when no marketplace history exists.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('access-admin');

        if ($error = $this->guardProtectedAdmin($request, $user, 'delete')) {
            return $this->redirectToIndex($request, 'error', $error);
        }

        if ($blocker = $user->deletionBlockerReason()) {
            return $this->redirectToIndex($request, 'error', $blocker);
        }

        $email = $user->email;

        DB::transaction(function () use ($user): void {
            $this->revokeDatabaseSessions($user->id);
            $user->cartItems()->delete();
            $user->wishlists()->delete();
            $user->delete();
        });

        return $this->redirectToIndex($request, 'success', "Deleted empty user account ({$email}).");
    }

    /**
     * Prevent admins from locking themselves out or removing/suspending the last active admin.
     */
    private function guardProtectedAdmin(Request $request, User $user, string $action, ?string $newRole = null): ?string
    {
        if ($user->id === $request->user()->id) {
            if ($action === 'role' && $newRole === User::ROLE_ADMIN) {
                return null;
            }

            return match ($action) {
                'role' => 'You cannot remove your own Administrator role while signed in.',
                'suspend' => 'You cannot suspend your own Administrator account while signed in.',
                default => 'You cannot delete your own Administrator account while signed in.',
            };
        }

        $isAdminRisk = $user->isAdmin() && (
            ($action === 'role' && $newRole !== User::ROLE_ADMIN)
            || ($action === 'suspend' && ! $user->isSuspended())
            || $action === 'delete'
        );

        if ($isAdminRisk) {
            $hasOtherActiveAdmin = User::where('role', User::ROLE_ADMIN)
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->exists();

            if (! $hasOtherActiveAdmin) {
                return 'At least one active Administrator account must remain active.';
            }
        }

        return null;
    }

    /**
     * Collect user IDs referenced in admin/audit foreign keys so the list view avoids N+1 checks.
     *
     * @param  array<int, int|string>  $userIds
     * @return array<int, int>
     */
    private function auditActorIdsForPage(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $reviewerIds = DB::table('merchant_applications')->whereIn('reviewed_by', $userIds)->pluck('reviewed_by')->all();
        $resolverIds = DB::table('return_requests')->whereIn('resolved_by', $userIds)->pluck('resolved_by')->all();
        $payerIds = DB::table('shop_payouts')->whereIn('paid_by', $userIds)->pluck('paid_by')->all();

        return array_values(array_unique(array_map('intval', array_merge($reviewerIds, $resolverIds, $payerIds))));
    }

    private function revokeDatabaseSessions(int $userId): void
    {
        $sessionTable = config('session.table', 'sessions');

        if (Schema::hasTable($sessionTable)) {
            DB::table($sessionTable)->where('user_id', $userId)->delete();
        }
    }

    private function redirectToIndex(Request $request, string $flashType, string $message): RedirectResponse
    {
        $redirectQuery = array_filter([
            'search' => $request->input('search'),
            'role' => $request->input('filter_role'),
            'status' => $request->input('filter_status'),
        ], static fn ($value): bool => filled($value));

        return redirect()
            ->route('admin.users.index', $redirectQuery)
            ->with($flashType, $message);
    }
}
