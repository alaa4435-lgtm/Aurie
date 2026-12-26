<?php

namespace App\Http\Controllers;

use App\ActivityAction;
use App\Models\Deployment;
use App\Models\StageProgress;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\ProfileStatsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The learner profile, /u/{username}: header, stats, rings and the Overview / Certificates / Projects / Sites tabs.
 * Private profiles and suspended accounts are a 404 for everyone but the owner.
 */
class ProfilePageController extends Controller
{
    public const TABS = ['overview', 'certificates', 'projects', 'sites'];

    public function __construct(private ProfileStatsService $stats, private ActivityLogService $activity) {}

    public function show(Request $request, string $username): View
    {
        $user = User::query()->where('username', $username)->firstOrFail();

        abort_unless($user->profileIsVisibleTo($request->user()), 404);

        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'overview';
        $activeDays = $this->stats->activeDays($user);

        $certificates = in_array($tab, ['overview', 'certificates'], true)
            ? $user->certificates()
                ->with(['stage.template', 'project'])
                ->when($tab === 'overview', fn ($query) => $query->where('pinned', true)->orderBy('pinned_at'))
                ->when($tab === 'certificates', fn ($query) => $query->latest('issued_at')->latest('id'))
                ->get()
            : collect();

        $heatmap = $tab === 'overview' ? $this->stats->heatmap($activeDays) : null;

        return view('profile.show', [
            'user' => $user,
            'isOwner' => $request->user()?->is($user) ?? false,
            'tab' => $tab,
            'stats' => $this->stats->stats($user, $activeDays),
            'rings' => $this->stats->rings($user),
            'heatmap' => $heatmap,
            'dayLabels' => $heatmap === null ? [] : $this->stats->dayLabels($heatmap, app()->getLocale()),
            'certificates' => $certificates,
            'pinnedCount' => $tab === 'certificates' ? $certificates->where('pinned', true)->count() : null,
            'projects' => $tab === 'projects'
                ? $user->projects()
                    ->with(['template:id,slug', 'deployment:id,project_id,slug,published_at'])
                    ->withCount([
                        'stageProgress as parts_total' => fn ($query) => $query->countsAsPart(),
                        'stageProgress as parts_done' => fn ($query) => $query->countsAsPart()->where('status', StageProgress::STATUS_COMPLETED),
                    ])
                    ->latest()
                    ->get()
                : collect(),
            'sites' => in_array($tab, ['overview', 'sites'], true)
                ? Deployment::query()
                    ->whereNotNull('published_at')
                    ->whereHas('project', fn ($project) => $project->where('user_id', $user->id))
                    ->with('project:id,title,template_id', 'project.template:id,slug')
                    ->latest('published_at')
                    ->get(['id', 'project_id', 'slug', 'published_at'])
                : collect(),
        ]);
    }

    /**
     * Make the profile public or private (the "..." menu).
     */
    public function updateVisibility(Request $request): RedirectResponse
    {
        $validated = $request->validate(['public' => ['required', 'boolean']]);
        $user = $request->user();
        $public = (bool) $validated['public'];

        if ($user->profile_public !== $public) {
            $user->forceFill(['profile_public' => $public])->save();
            $this->activity->log(ActivityAction::ProfileUpdated, $user, $public ? 'profile public' : 'profile private');
        }

        return redirect()->to($user->profileUrl())
            ->with('profile-status', __($public ? 'profile.page.now_public' : 'profile.page.now_private'));
    }
}
