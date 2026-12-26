<?php

namespace App\Services;

use App\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Certificate;
use App\Models\Deployment;
use App\Models\Project;
use App\Models\StageProgress;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The numbers on a learner's profile: stats row, template rings, day streak and the learning-activity heatmap.
 * A fixed number of queries per profile, whatever the learner has done.
 */
class ProfileStatsService
{
    /**
     * What counts as a day of learning: finishing a guide or a stage, starting a project, publishing a website.
     * Signing in and editing the profile do not count.
     *
     * @var list<ActivityAction>
     */
    public const LEARNING_ACTIONS = [ActivityAction::GuideCompleted, ActivityAction::StageCompleted, ActivityAction::ProjectCreated, ActivityAction::ProjectPublished];

    /**
     * @return array{stages: int, certificates: int, sites: int, streak: int}
     */
    public function stats(User $user, ?Collection $activeDays = null): array
    {
        return [
            'stages' => StageProgress::query()
                ->countsAsPart()
                ->where('status', StageProgress::STATUS_COMPLETED)
                ->whereHas('project', fn ($project) => $project->where('user_id', $user->id))
                ->count(),
            'certificates' => Certificate::query()->where('user_id', $user->id)->count(),
            'sites' => Deployment::query()->whereNotNull('published_at')->whereHas('project', fn ($project) => $project->where('user_id', $user->id))->count(),
            'streak' => $this->streak($activeDays ?? $this->activeDays($user)),
        ];
    }

    /**
     * Learning actions per day (Y-m-d => count), in the app's time zone.
     *
     * @return Collection<string, int>
     */
    public function activeDays(User $user): Collection
    {
        return ActivityLog::query()
            ->where('user_id', $user->id)
            ->whereIn('action', array_map(fn (ActivityAction $action) => $action->value, self::LEARNING_ACTIONS))
            ->pluck('created_at')
            ->countBy(fn (Carbon $at): string => $at->copy()->setTimezone(config('app.timezone'))->toDateString());
    }

    /**
     * Days in a row with learning, ending today, or yesterday when nothing happened yet today.
     *
     * @param  Collection<string, int>  $activeDays
     */
    public function streak(Collection $activeDays): int
    {
        $day = today();

        if (! $activeDays->has($day->toDateString())) {
            $day = $day->subDay();
        }

        $streak = 0;

        while ($activeDays->has($day->toDateString())) {
            $streak++;
            $day = $day->subDay();
        }

        return $streak;
    }

    /**
     * The year's heatmap: weeks (columns, Sunday first) of 7 days; null outside the year.
     * level 0–4 = the colour shade (0 none, 1 one action, 2 two or three, 3 four or five, 4 six or more).
     *
     * @param  Collection<string, int>  $activeDays
     * @return array{year: int, active_days: int, weeks: list<list<array{date: string, count: int, level: int, future: bool}|null>>, months: array<int, int>}
     */
    public function heatmap(Collection $activeDays, ?int $year = null): array
    {
        $year ??= (int) today()->year;
        $first = Carbon::create($year, 1, 1)->startOfDay();
        $last = $first->copy()->endOfYear()->startOfDay();
        $day = $first->copy()->startOfWeek(Carbon::SUNDAY);
        $weeks = [];
        $months = [];

        while ($day->lte($last)) {
            $week = [];

            for ($i = 0; $i < 7; $i++, $day = $day->copy()->addDay()) {
                if ($day->year !== $year) {
                    $week[] = null;

                    continue;
                }

                if ($day->day === 1) {
                    $months[count($weeks)] = $day->month;
                }

                $count = (int) $activeDays->get($day->toDateString(), 0);
                $week[] = ['date' => $day->toDateString(), 'count' => $count, 'level' => $this->level($count), 'future' => $day->isFuture()];
            }

            $weeks[] = $week;
        }

        return [
            'year' => $year,
            'active_days' => $activeDays->filter(fn (int $count, string $date): bool => str_starts_with($date, $year.'-'))->count(),
            'weeks' => $weeks,
            'months' => $months,
        ];
    }

    /**
     * The tooltip of every day of the heatmap (Y-m-d => text). A month's name and a count's sentence are translated
     * once each, not once per day; the text is the one trans_choice() gives for that day.
     *
     * @param  array{weeks: list<list<array{date: string, count: int, level: int, future: bool}|null>>}  $heatmap
     * @return array<string, string>
     */
    public function dayLabels(array $heatmap, string $locale): array
    {
        $labels = $months = $sentences = [];

        foreach (array_filter(array_merge(...$heatmap['weeks'])) as $day) {
            ['date' => $date, 'count' => $count] = $day;

            // "1 March 2026" without its day number: the month as this language writes it inside a full date
            $months[substr($date, 0, 7)] ??= substr(Carbon::parse(substr($date, 0, 7).'-01')->locale($locale)->translatedFormat('j F Y'), 1);
            $sentences[$count] ??= trans_choice('profile.page.day_tooltip', $count, ['count' => $count, 'date' => '{date}']);

            $labels[$date] = str_replace('{date}', (int) substr($date, 8).$months[substr($date, 0, 7)], $sentences[$count]);
        }

        return $labels;
    }

    /**
     * One ring per template the learner started: the best project's share of finished parts.
     *
     * @return list<array{slug: string, percent: int, done: int, total: int}>
     */
    public function rings(User $user): array
    {
        return Project::query()
            ->where('user_id', $user->id)
            ->with('template:id,slug')
            ->withCount([
                'stageProgress as parts_total' => fn ($query) => $query->countsAsPart(),
                'stageProgress as parts_done' => fn ($query) => $query->countsAsPart()->where('status', StageProgress::STATUS_COMPLETED),
            ])
            ->get()
            ->groupBy(fn (Project $project): string => $project->template->slug)
            ->map(function (Collection $projects, string $slug): array {
                $best = $projects->sortByDesc(fn (Project $project): float => $project->parts_total ? $project->parts_done / $project->parts_total : 0)->first();

                return [
                    'slug' => $slug,
                    'done' => (int) $best->parts_done,
                    'total' => (int) $best->parts_total,
                    'percent' => $best->parts_total ? (int) round($best->parts_done / $best->parts_total * 100) : 0,
                ];
            })
            ->sortBy(fn (array $ring): int => $ring['slug'] === 'portfolio' ? 0 : 1)
            ->values()
            ->all();
    }

    private function level(int $count): int
    {
        return match (true) {
            $count === 0 => 0,
            $count === 1 => 1,
            $count <= 3 => 2,
            $count <= 5 => 3,
            default => 4,
        };
    }
}
