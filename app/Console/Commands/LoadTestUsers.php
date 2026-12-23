<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\StageProgress;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Services\ProjectProgressService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Learners for the load test (tests/load): verified, active, with a portfolio project whose Stage 0 workspace
 * is open. Only accounts at the @loadtest.aurie.test domain are ever created or deleted. Local only.
 */
class LoadTestUsers extends Command
{
    public const DOMAIN = 'loadtest.aurie.test';

    protected $signature = 'aurie:load-users
        {--count=100 : How many learners}
        {--file=tests/load/users.json : Where the runner finds the accounts (gitignored)}
        {--delete : Delete every @loadtest.aurie.test account (and its projects) instead}';

    protected $description = 'Create (or delete) the load-test learners at @loadtest.aurie.test (local only)';

    public function handle(ProjectGeneratorService $generator, ProjectProgressService $progress): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('aurie:load-users only runs when APP_ENV=local.');

            return self::FAILURE;
        }

        $loadUsers = User::query()->where('email', 'like', '%@'.self::DOMAIN);

        if ($this->option('delete')) {
            $ids = (clone $loadUsers)->pluck('id');

            // Activity rows keep a deleted user as null (nullOnDelete): remove them so the admin log has no orphans
            [$activity, $sessions, $count] = DB::transaction(fn () => [
                ActivityLog::query()->whereIn('user_id', $ids)->orWhereIn('subject_user_id', $ids)->delete(),
                DB::table('sessions')->whereIn('user_id', $ids)->delete(),
                $loadUsers->get()->each->delete()->count(),
            ]);
            @unlink(base_path($this->option('file')));
            $this->info("Deleted {$count} load-test learners with their projects, {$activity} activity rows and {$sessions} sessions.");

            return self::SUCCESS;
        }

        if ($loadUsers->exists()) {
            $this->error('Load-test learners already exist. Run aurie:load-users --delete first.');

            return self::FAILURE;
        }

        $password = Str::password(20, symbols: false);
        $hash = Hash::make($password);
        $template = Template::query()->where('slug', 'portfolio')->firstOrFail();
        $accounts = [];

        $this->withProgressBar(range(1, max(1, (int) $this->option('count'))), function (int $n) use ($generator, $progress, $template, $hash, &$accounts) {
            DB::transaction(function () use ($n, $generator, $progress, $template, $hash, &$accounts) {
                $user = User::query()->forceCreate([
                    'name' => sprintf('Load learner %03d', $n),
                    'email' => sprintf('load-%03d@%s', $n, self::DOMAIN),
                    'password' => $hash,
                    'role' => 'learner',
                    'status' => 'active',
                    'email_verified_at' => now(),
                    'locale' => 'en',
                ]);

                $project = $generator->generate($user, $template, 'Load test site');
                $steps = $project->stageProgress()->with('stage')->get();
                $guide = $steps->first(fn (StageProgress $step) => $step->stage->slug === 'intro-web-dev-guide');
                $build = $steps->first(fn (StageProgress $step) => $step->stage->slug === 'intro-web-dev-build');

                foreach ($progress->requiredTries($guide->fresh()) as $lesson) {
                    $progress->recordTry($guide->fresh(), $lesson);
                }
                $progress->completeStage($guide->fresh());

                $accounts[] = [
                    'email' => $user->email,
                    'dashboard' => route('learner.dashboard', absolute: false),
                    'guide' => route('stage-guide.show', [$project, $guide->stage], false),
                    'workspace' => route('workspace.show', [$project, $build->stage], false),
                    'save' => route('stage-progress.save', $build, false),
                ];
            });
        });

        $file = base_path($this->option('file'));
        @mkdir(dirname($file), 0777, true);
        file_put_contents($file, json_encode(['password' => $password, 'users' => $accounts], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->newLine();
        $this->info(count($accounts).' load-test learners created. Accounts: '.$this->option('file').' (gitignored).');

        return self::SUCCESS;
    }
}
