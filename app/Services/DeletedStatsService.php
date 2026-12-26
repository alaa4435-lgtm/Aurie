<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Setting;
use App\Models\StageProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the overview charts true to the past: before an account or a project is deleted, its sign-up and completed
 * stages are added to a small number per day (a settings row). Numbers only, nothing about the person.
 */
class DeletedStatsService
{
    public const KEY = 'stats.deleted';

    /**
     * The charts show 14 days; older days are dropped so the row stays small.
     */
    private const KEEP_DAYS = 366;

    /**
     * Call inside the transaction that deletes the account.
     */
    public function rememberUser(User $user): void
    {
        $this->add([
            'signups' => $user->isLearner() ? [$user->created_at->toDateString() => 1] : [],
            'stages' => $this->stagesPerDay(fn (Builder $project) => $project->where('user_id', $user->id)),
        ]);
    }

    /**
     * Call inside the transaction that deletes the project.
     */
    public function rememberProject(Project $project): void
    {
        $this->add(['stages' => $this->stagesPerDay(fn (Builder $query) => $query->whereKey($project->id))]);
    }

    /**
     * @param  'signups'|'stages'  $chart
     * @return array<string, int> Y-m-d => count
     */
    public function perDay(string $chart): array
    {
        return $this->decode(Setting::query()->find(self::KEY)?->value)[$chart] ?? [];
    }

    /**
     * @param  callable(Builder<Project>): mixed  $projects
     * @return array<string, int>
     */
    private function stagesPerDay(callable $projects): array
    {
        return StageProgress::query()
            ->countsAsPart()
            ->where('status', StageProgress::STATUS_COMPLETED)
            ->whereNotNull('completed_at')
            ->whereHas('project', $projects)
            ->selectRaw('DATE(completed_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();
    }

    /**
     * @param  array<string, array<string, int>>  $counts  chart => day => count
     */
    private function add(array $counts): void
    {
        if (array_filter($counts) === []) {
            return;
        }

        DB::transaction(function () use ($counts): void {
            Setting::query()->insertOrIgnore(['key' => self::KEY, 'value' => '{}', 'created_at' => now(), 'updated_at' => now()]);

            // Locked: two deletions at the same moment add up
            $row = Setting::query()->lockForUpdate()->findOrFail(self::KEY);
            $kept = $this->decode($row->value);
            $oldest = today()->subDays(self::KEEP_DAYS)->toDateString();

            foreach ($counts as $chart => $days) {
                foreach ($days as $day => $total) {
                    $kept[$chart][$day] = ($kept[$chart][$day] ?? 0) + $total;
                }

                $kept[$chart] = array_filter($kept[$chart] ?? [], fn (string $day): bool => $day >= $oldest, ARRAY_FILTER_USE_KEY);
            }

            $row->update(['value' => json_encode($kept)]);
        });
    }

    /**
     * @return array<string, array<string, int>>
     */
    private function decode(?string $value): array
    {
        return json_decode($value ?? '{}', true) ?: [];
    }
}
