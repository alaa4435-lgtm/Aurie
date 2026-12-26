<?php

namespace App\Http\Controllers\Admin;

use App\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterUsersRequest;
use App\Models\ActivityLog;
use App\Models\StageProgress;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\DeletedStatsService;
use App\Services\PictureService;
use App\Support\PictureSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function __construct(private ActivityLogService $activity, private DeletedStatsService $deletedStats) {}

    public function index(FilterUsersRequest $request): View
    {
        $filters = $request->validated();
        $sort = $filters['sort'] ?? 'joined';
        $direction = $filters['dir'] ?? ($sort === 'name' ? 'asc' : 'desc');

        $users = User::query()
            ->withCount([
                // Counted in parts (guide + build), like the learner's own progress
                'stageProgress as stages_total' => fn ($query) => $query->countsAsPart(),
                'stageProgress as stages_completed' => fn ($query) => $query->countsAsPart()
                    ->where('stage_progress.status', StageProgress::STATUS_COMPLETED),
            ])
            ->withMax('activityLogs as last_active_at', 'created_at')
            ->withCasts(['last_active_at' => 'datetime'])
            ->when($filters['q'] ?? null, fn ($query, string $search) => $query->whereAny(['name', 'email'], 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->tap(fn ($query) => $this->sort($query, $sort, $direction))
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'filters', 'sort', 'direction'));
    }

    /**
     * Users without a value (no projects, never active) come last in both directions.
     *
     * @param  Builder<User>  $query
     */
    private function sort(Builder $query, string $sort, string $direction): void
    {
        match ($sort) {
            'name' => $query->orderBy('name', $direction),
            'progress' => $query
                ->orderByRaw("CASE WHEN role = 'admin' OR stages_total = 0 THEN 1 ELSE 0 END")
                ->orderByRaw('stages_completed / NULLIF(stages_total, 0) '.($direction === 'asc' ? 'asc' : 'desc')),
            'active' => $query->orderByRaw('last_active_at IS NULL')->orderBy('last_active_at', $direction),
            default => $query->orderBy('created_at', $direction),
        };

        $query->orderBy('id', $direction);
    }

    public function show(User $user): View
    {
        $user->load(['projects' => fn ($query) => $query->with(['template', 'deployment'])->withCount([
            'stageProgress as stages_total' => fn ($steps) => $steps->countsAsPart(),
            'stageProgress as stages_completed' => fn ($steps) => $steps->countsAsPart()->where('status', StageProgress::STATUS_COMPLETED),
        ])->latest()]);

        $lastLogin = $user->activityLogs()->where('action', ActivityAction::UserLogin->value)->latest()->value('created_at');
        $activity = ActivityLog::query()->involving($user)->with('user:id,name')->latest()->latest('id')->limit(8)->get();

        $pictures = $user->pictures()->latest('id')->get();
        $pictureLimit = PictureSettings::maxCount();
        $pictureSize = app(PictureService::class)->megabytes((int) $pictures->sum('size'));

        return view('admin.users.show', compact('user', 'lastLogin', 'activity', 'pictures', 'pictureLimit', 'pictureSize'));
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('suspend', $user);

        $user->forceFill(['status' => 'suspended'])->save();
        $this->activity->log(ActivityAction::UserSuspended, $request->user(), $user->email, subject: $user);

        return back()->with('status', __('admin.users.suspended', ['name' => $user->name]));
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('reactivate', $user);

        $user->forceFill(['status' => 'active'])->save();
        $this->activity->log(ActivityAction::UserReactivated, $request->user(), $user->email, subject: $user);

        return back()->with('status', __('admin.users.reactivated', ['name' => $user->name]));
    }

    /**
     * Deletes the account; its projects and websites go with it (cascade), its log rows and messages stay without a user.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        // The admin types the account's email; capitals and spaces around it do not matter
        if (mb_strtolower(trim((string) $request->input('confirm_email'))) !== mb_strtolower($user->email)) {
            return back()->withErrors(['confirm_email' => __('admin.users.delete_mismatch')], 'deleteUser');
        }

        DB::transaction(function () use ($request, $user): void {
            $this->deletedStats->rememberUser($user);

            // Logged first, while the account still exists; deleting it then clears subject_user_id (nullOnDelete)
            // and the email in the description keeps the row readable
            $this->activity->log(ActivityAction::UserDeleted, $request->user(), $user->email, subject: $user);
            $user->delete();
        });

        Storage::disk('public')->delete(array_filter([$user->avatar, $user->cover]));

        return redirect()
            ->route('admin.users.index')
            ->with('status', __('admin.users.deleted', ['name' => $user->name]));
    }
}
