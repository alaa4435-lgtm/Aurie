<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Models\StageProgress;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Services\ProjectProgressService;
use App\Support\GuideSolutions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Demo learners for trying the site by hand (local only). Only the two demo accounts are ever changed.
 */
class DemoLearner extends Command
{
    public const EMAIL = 'demo@aurie.test';

    public const SECOND_EMAIL = 'demo2@aurie.test';

    public const PASSWORD = 'AurieDemo2026!';

    /** @var array<string, string> template slug => project title */
    private const PROJECTS = ['portfolio' => 'Demo Portfolio', 'landing-page' => 'Demo Landing page'];

    protected $signature = 'demo:learner
        {--stage= : Stop before this stage, like portfolio:about (or portfolio:about-build); earlier ones are solved}
        {--fresh : Only add a new empty project to the demo account (keeps everything else)}
        {--template=portfolio : The template of the --fresh project (portfolio or landing-page)}';

    protected $description = 'Create or reset the demo learners: every stage solved with the guide code (local only)';

    public function handle(ProjectGeneratorService $generator, ProjectProgressService $progress): int
    {
        if (! app()->environment('local')) {
            $this->error('demo:learner only runs when APP_ENV=local.');

            return self::FAILURE;
        }

        if (Template::whereIn('slug', array_keys(self::PROJECTS))->count() !== count(self::PROJECTS)) {
            $this->error('The templates are missing: run php artisan db:seed first.');

            return self::FAILURE;
        }

        $stop = $this->stopAt();
        if ($stop === false) {
            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            $template = Template::where('slug', $this->option('template'))->first();
            if ($template === null) {
                $this->error('--template must be portfolio or landing-page.');

                return self::FAILURE;
            }
            $project = $generator->generate($this->account(self::EMAIL, 'Demo Learner', reset: false), $template, 'New '.self::PROJECTS[$template->slug]);
            $this->info("Added an empty project \"{$project->title}\" to ".self::EMAIL.'.');
            $this->printLogin();

            return self::SUCCESS;
        }

        DB::transaction(function () use ($generator, $progress, $stop) {
            $demo = $this->account(self::EMAIL, 'Demo Learner', reset: true);
            foreach (self::PROJECTS as $slug => $title) {
                $project = $generator->generate($demo, Template::where('slug', $slug)->firstOrFail(), $title);
                $this->solve($progress, $project, $stop !== null && $stop[0] === $slug ? $stop[1] : null);
            }

            // The second account: a portfolio finished up to the Hero (the About guide is next)
            $second = $this->account(self::SECOND_EMAIL, 'Demo Learner 2', reset: true);
            $this->solve($progress, $generator->generate($second, Template::where('slug', 'portfolio')->firstOrFail(), self::PROJECTS['portfolio']), 'about-guide');
        });

        foreach (User::whereIn('email', [self::EMAIL, self::SECOND_EMAIL])->with('projects')->get() as $user) {
            foreach ($user->projects as $project) {
                $done = $project->stageProgress()->where('status', StageProgress::STATUS_COMPLETED)->count();
                $this->line("{$user->email}  {$project->title}: {$done} of {$project->stageProgress()->count()} steps done");
            }
        }
        $this->printLogin();

        return self::SUCCESS;
    }

    /**
     * The demo account, made ready to log in (verified, active learner). With $reset its projects are removed.
     */
    private function account(string $email, string $name, bool $reset): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => $name,
            'password' => Hash::make(self::PASSWORD),
            'email_verified_at' => $user->email_verified_at ?? now(),
            'role' => 'learner',
            'status' => 'active',
        ])->save();

        if ($reset) {
            Project::where('user_id', $user->id)->get()->each->delete();
        }

        return $user;
    }

    /**
     * Finish the project's steps in roadmap order like a learner would (every challenge tried,
     * the guide's code saved and checked), stopping before the step with slug $stopSlug.
     */
    private function solve(ProjectProgressService $progress, Project $project, ?string $stopSlug): void
    {
        foreach ($progress->orderedSteps($project) as $step) {
            $step = $step->fresh(['stage.template']);

            if ($step->stage->slug === $stopSlug) {
                return;
            }

            foreach ($progress->missingTries($step) as $lesson) {
                $progress->recordTry($step, $lesson);
            }

            if ($step->stage->isBuild()) {
                $step->update($step->stage->template_id === null
                    ? GuideSolutions::stageZero()
                    : GuideSolutions::for($step->stage->template->slug, $step->stage->partSlug()));
            }

            $progress->completeStage($step->fresh());
        }
    }

    /**
     * --stage=portfolio:about → ['portfolio', 'about-guide']; null without the option, false when it is wrong.
     *
     * @return array{0: string, 1: string}|null|false
     */
    private function stopAt(): array|null|false
    {
        $value = $this->option('stage');
        if ($value === null) {
            return null;
        }

        [$template, $stage] = array_pad(explode(':', (string) $value, 2), 2, '');
        $parts = GuideSolutions::parts()[$template] ?? null;
        $part = preg_replace('/-(guide|build)$/', '', $stage);

        if ($parts === null || ! in_array($part, $parts, true)) {
            $this->error('--stage must look like portfolio:about or landing-page:cta-build. Parts: '.collect(GuideSolutions::parts())->map(fn (array $list, string $slug) => $slug.': '.implode(', ', $list))->implode(' | '));

            return false;
        }

        return [$template, $stage === $part ? "{$part}-guide" : $stage];
    }

    private function printLogin(): void
    {
        $this->newLine();
        $this->line('Log in as '.self::EMAIL.' (everything solved) or '.self::SECOND_EMAIL.' (portfolio done up to the Hero).');
        $this->line('Password: '.self::PASSWORD);
    }
}
