<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Models\StageProgress;
use App\Models\Template;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Services\Ai\FakeAiProvider;
use App\Services\ProjectGeneratorService;
use App\Services\ProjectProgressService;
use App\Services\SiteAssembler;
use App\Support\AiSettings;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * Server response time of the main pages (Phase 9). Runs inside the app (no web server, no network), in one
 * database transaction that is rolled back, so the development database is left as it was.
 * The AI mentor answers from FakeAiProvider and mail goes to the array mailer: nothing leaves the machine.
 */
class Benchmark extends Command
{
    protected $signature = 'aurie:benchmark {--runs=7 : Timed runs per page (after one warm-up run)}
        {--sql : List the queries a page runs more than once (N+1 hunting)}';

    protected $description = 'Measure the server response time of the main pages, the preview and the AI mentor (fake AI, no email)';

    /** Targets in milliseconds (Phase 9). */
    private const PAGE_TARGET_MS = 2000;

    private const PREVIEW_TARGET_MS = 1000;

    private const MENTOR_TARGET_MS = 5000;

    /** Queries run since the last reset (one listener for the whole command). */
    private int $queries = 0;

    /** @var list<string> the SQL of the last run */
    private array $sql = [];

    public function handle(Kernel $kernel): int
    {
        if (! app()->environment('local')) {
            $this->error('aurie:benchmark only runs when APP_ENV=local.');

            return self::FAILURE;
        }

        // Nothing may leave the machine: fake AI, array mailer, and any real HTTP request throws
        config(['ai.fake' => true, 'ai.fake_delay_ms' => 0, 'mail.default' => 'array']);
        config(['ai.api_key' => config('ai.api_key') ?: 'benchmark-fake-key']);
        Http::preventStrayRequests();

        if (! app(AiProvider::class) instanceof FakeAiProvider) {
            $this->error('The fake AI mentor is not in use: stopping, so no real AI request is sent.');

            return self::FAILURE;
        }

        // POST/PUT requests come from this command, not from a form
        app()->instance(PreventRequestForgery::class, new class
        {
            public function handle(Request $request, \Closure $next): mixed
            {
                return $next($request);
            }
        });

        DB::listen(function ($query) {
            $this->queries++;
            $this->sql[] = $query->sql;
        });

        $runs = max(1, (int) $this->option('runs'));
        $rows = [];

        DB::beginTransaction();

        try {
            [$learner, $admin, $project, $guide, $build] = $this->fixtures();
            AiSettings::update(true, null);

            $code = ['html' => $build->html_code ?? '<h1>Hi</h1>', 'css' => $build->css_code ?? '', 'js' => $build->js_code ?? ''];

            $pages = [
                'Welcome' => [null, 'GET', '/', []],
                'Log in' => [null, 'GET', '/login', []],
                'Learner dashboard' => [$learner, 'GET', route('learner.dashboard', absolute: false), []],
                'Projects list' => [$learner, 'GET', route('projects.index', absolute: false), []],
                'Profile page' => [$learner, 'GET', route('profile.show', $learner->username, false), []],
                'Guide page' => [$learner, 'GET', route('stage-guide.show', [$project, $guide->stage], false), []],
                'Workspace' => [$learner, 'GET', route('workspace.show', [$project, $build->stage], false), []],
                'Save code' => [$learner, 'PUT', route('stage-progress.save', $build, false), $code],
                'Admin overview' => [$admin, 'GET', route('admin.dashboard', absolute: false), []],
            ];

            foreach ($pages as $name => [$user, $method, $uri, $data]) {
                $rows[] = [$name, ...$this->time($runs, fn () => $this->request($kernel, $user, $method, $uri, $data)), self::PAGE_TARGET_MS];
            }

            $assembler = app(SiteAssembler::class);
            // The live preview is built in the browser (preview.js); the server builds the whole site for
            // "View full screen" and publishing
            $rows[] = ['Whole site build (server)', ...$this->time($runs, function () use ($assembler, $project) {
                $assembler->withLogoFont($assembler->site($project));

                return 200;
            }), self::PREVIEW_TARGET_MS];

            $rows[] = ['AI mentor hint (fake AI)', ...$this->time($runs, function () use ($kernel, $learner, $build, $code) {
                RateLimiter::clear('ai-mentor:'.$learner->id);

                return $this->request($kernel, $learner, 'POST', route('ai.hint', $build, false), $code);
            }), self::MENTOR_TARGET_MS];
        } finally {
            DB::rollBack();
        }

        $this->table(
            ['What', 'Median (ms)', 'Slowest (ms)', 'Queries', 'HTTP', 'Target (ms)', 'OK'],
            array_map(fn (array $row) => [...$row, $row[1] < $row[5] && $row[4] < 400 ? 'yes' : 'NO'], $rows),
        );
        $this->line(sprintf('%d timed runs each after one warm-up. PHP %s, %s. Real AI requests sent: 0. Emails sent: 0.', $runs, PHP_VERSION, config('database.default')));

        return collect($rows)->every(fn (array $row) => $row[1] < $row[5] && $row[4] < 400) ? self::SUCCESS : self::FAILURE;
    }

    /**
     * One warm-up call (views compile), then the timed runs.
     *
     * @param  callable(): int  $call  returns the HTTP status
     * @return array{0: int, 1: int, 2: int, 3: int} median ms, slowest ms, queries of one run, status
     */
    private function time(int $runs, callable $call): array
    {
        $call();
        $times = [];
        $queries = 0;
        $status = 0;

        foreach (range(1, $runs) as $run) {
            $this->queries = 0;
            $this->sql = [];
            $start = hrtime(true);
            $status = $call();
            $times[] = (hrtime(true) - $start) / 1e6;
            $queries = $this->queries;
        }

        sort($times);

        if ($this->option('sql')) {
            foreach (array_filter(array_count_values($this->sql), fn (int $count) => $count > 1) as $sql => $count) {
                $this->line("  {$count}x ".Str::limit($sql, 160));
            }
        }

        return [(int) round($times[intdiv(count($times), 2)]), (int) round(end($times)), $queries, $status];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function request(Kernel $kernel, ?User $user, string $method, string $uri, array $data): int
    {
        Auth::guard('web')->forgetUser();
        if ($user !== null) {
            Auth::guard('web')->setUser($user);
        }

        $request = Request::create($uri, $method, $data, server: ['HTTP_ACCEPT' => $method === 'GET' ? 'text/html' : 'application/json']);

        try {
            $response = $kernel->handle($request);
        } catch (Throwable $exception) {
            $this->warn($uri.': '.$exception->getMessage());

            return 500;
        }

        if ($response->getStatusCode() >= 400) {
            $this->warn($method.' '.$uri.' answered '.$response->getStatusCode());
        }

        return $response->getStatusCode();
    }

    /**
     * A learner with a portfolio project whose Stage 0 guide is done (so its workspace is open), and an admin.
     * Created inside the rolled-back transaction.
     *
     * @return array{0: User, 1: User, 2: Project, 3: StageProgress, 4: StageProgress}
     */
    private function fixtures(): array
    {
        $make = fn (string $role): User => User::query()->forceCreate([
            'name' => 'Benchmark '.$role,
            'email' => 'benchmark-'.$role.'-'.Str::lower(Str::random(8)).'@loadtest.aurie.test',
            'password' => Hash::make(Str::random(32)),
            'role' => $role,
            'status' => 'active',
            'email_verified_at' => now(),
            'profile_public' => true,
        ]);

        $learner = $make('learner');
        $admin = $make('admin');

        $project = app(ProjectGeneratorService::class)->generate($learner, Template::query()->where('slug', 'portfolio')->firstOrFail(), 'Benchmark site');
        $steps = $project->stageProgress()->with('stage')->get();
        $guide = $steps->first(fn (StageProgress $step) => $step->stage->slug === 'intro-web-dev-guide');

        $progress = app(ProjectProgressService::class);
        foreach ($progress->requiredTries($guide->fresh()) as $lesson) {
            $progress->recordTry($guide->fresh(), $lesson);
        }
        $progress->completeStage($guide->fresh());

        $build = $project->stageProgress()->with('stage')->get()->first(fn (StageProgress $step) => $step->stage->slug === 'intro-web-dev-build');

        return [$learner, $admin, $project, $guide->fresh('stage'), $build];
    }
}
