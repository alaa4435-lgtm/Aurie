<?php

namespace App\Http\Controllers\Admin;

use App\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterUsersRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function __construct(private ActivityLogService $activity) {}

    public function index(FilterUsersRequest $request): View
    {
        $filters = $request->validated();

        $users = User::query()
            ->withCount('projects')
            ->when($filters['q'] ?? null, fn ($query, string $search) => $query->whereAny(['name', 'email'], 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'filters'));
    }

    public function show(User $user): View
    {
        $user->load(['projects' => fn ($query) => $query->with(['template', 'deployment'])->latest()]);

        $lastLogin = $user->activityLogs()->where('action', ActivityAction::UserLogin->value)->latest()->value('created_at');
        $activity = ActivityLog::query()->involving($user)->with('user:id,name')->latest()->latest('id')->limit(8)->get();

        return view('admin.users.show', compact('user', 'lastLogin', 'activity'));
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('suspend', $user);

        $user->forceFill(['status' => 'suspended'])->save();
        $this->activity->log(ActivityAction::UserSuspended, $request->user(), $user->email);

        return back()->with('status', __('admin.users.suspended', ['name' => $user->name]));
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('reactivate', $user);

        $user->forceFill(['status' => 'active'])->save();
        $this->activity->log(ActivityAction::UserReactivated, $request->user(), $user->email);

        return back()->with('status', __('admin.users.reactivated', ['name' => $user->name]));
    }

    /**
     * Deletes the account; its projects and websites go with it (cascade), its log rows and messages stay without a user.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->delete();
        $this->activity->log(ActivityAction::UserDeleted, $request->user(), $user->email);

        return redirect()
            ->route('admin.users.index')
            ->with('status', __('admin.users.deleted', ['name' => $user->name]));
    }
}
