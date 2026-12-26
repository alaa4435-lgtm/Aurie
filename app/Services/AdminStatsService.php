<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AiMessage;
use App\Models\Deployment;
use App\Models\LearnerPicture;
use App\Models\Project;
use App\Models\StageProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The numbers on the admin overview (Phase 8).
 */
class AdminStatsService
{
    public function __construct(private DeletedStatsService $deleted) {}

    /**
     * Days without any activity before a learner counts as inactive.
     */
    public const INACTIVE_DAYS = 7;

    /**
     * @return array{learners: int, active: int, suspended: int, projects: int, completed_projects: int, stages_completed: int, deployments: int}
     */
    public function totals(): array
    {
        $learnersByStatus = User::query()
            ->where('role', 'learner')
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $projectsByStatus = Project::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'learners' => (int) $learnersByStatus->sum(),
            'active' => (int) ($learnersByStatus['active'] ?? 0),
            'suspended' => (int) ($learnersByStatus['suspended'] ?? 0),
            'projects' => (int) $projectsByStatus->sum(),
            'completed_projects' => (int) ($projectsByStatus['completed'] ?? 0),
            // Counted in parts (guide + build), like the learner's own progress
            'stages_completed' => StageProgress::query()->countsAsPart()->where('status', StageProgress::STATUS_COMPLETED)->count(),
            'deployments' => Deployment::query()->whereNotNull('published_at')->count(),
            // Learner pictures ("My pictures"): how many, and the space they take
            'pictures' => LearnerPicture::query()->count(),
            'picture_bytes' => (int) LearnerPicture::query()->sum('size'),
        ];
    }

    /**
     * Stages completed in the last $days days that still exist, like the total beside it on the card.
     */
    public function recentStages(int $days): int
    {
        return StageProgress::query()->countsAsPart()->where('status', StageProgress::STATUS_COMPLETED)
            ->where('completed_at', '>=', today()->subDays($days - 1))->count();
    }

    /**
     * Learners to look after: active accounts with nothing in the activity log for INACTIVE_DAYS days or more.
     * An account younger than that is not counted yet. The same "last active" as on the Users page.
     */
    public function inactiveLearners(): int
    {
        $since = now()->subDays(self::INACTIVE_DAYS);

        return User::query()
            ->where('role', 'learner')
            ->where('status', 'active')
            ->where('created_at', '<=', $since)
            ->whereNotIn('id', ActivityLog::query()->select('user_id')->whereNotNull('user_id')->where('created_at', '>', $since))
            ->count();
    }

    /**
     * Questions sent to the AI mentor since midnight (answered or not), and how many learners sent them.
     *
     * @return array{requests: int, learners: int}
     */
    public function aiRequestsToday(): array
    {
        $today = AiMessage::query()->where('created_at', '>=', today())
            ->selectRaw('COUNT(*) as requests, COUNT(DISTINCT user_id) as learners')->toBase()->first();

        return ['requests' => (int) $today->requests, 'learners' => (int) $today->learners];
    }

    /**
     * New learner accounts per day, accounts deleted since then included.
     *
     * @return list<array{date: Carbon, total: int}>
     */
    public function signupsPerDay(int $days): array
    {
        return $this->perDay(User::query()->where('role', 'learner'), 'created_at', $days, $this->deleted->perDay('signups'));
    }

    /**
     * Completed stages (parts) per day, those of accounts and projects deleted since then included.
     *
     * @return list<array{date: Carbon, total: int}>
     */
    public function completedStagesPerDay(int $days): array
    {
        return $this->perDay(
            StageProgress::query()->countsAsPart()->where('status', StageProgress::STATUS_COMPLETED),
            'completed_at',
            $days,
            $this->deleted->perDay('stages'),
        );
    }

    /**
     * One entry per day for the last $days days (today included); days without rows count 0.
     *
     * @param  Builder<Model>  $query
     * @param  array<string, int>  $deleted  Y-m-d => rows deleted since then
     * @return list<array{date: Carbon, total: int}>
     */
    private function perDay(Builder $query, string $column, int $days, array $deleted): array
    {
        $from = today()->subDays($days - 1);

        $counts = $query
            ->where($column, '>=', $from)
            ->selectRaw("DATE({$column}) as day, COUNT(*) as total")
            ->groupBy('day')
            ->pluck('total', 'day');

        return collect(range(0, $days - 1))
            ->map(function (int $offset) use ($from, $counts, $deleted): array {
                $date = $from->copy()->addDays($offset);

                return ['date' => $date, 'total' => (int) ($counts[$date->toDateString()] ?? 0) + ($deleted[$date->toDateString()] ?? 0)];
            })
            ->all();
    }
}
