<?php

namespace App\Console\Commands;

use App\Models\AiMessage;
use App\Models\Certificate;
use App\Models\Project;
use App\Models\StageProgress;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Services\ProjectSolver;
use App\Support\AddedTodos;
use App\Support\SiteLanguage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * The clean demo state behind the User Guide screenshots (tools/guide-screenshots/shoot.py). It only ever works in its own
 * throwaway database, never in the site's: the learner here is a copy of the demo account named "Sara Ahmed".
 */
class PrepareGuideScreenshots extends Command
{
    /** One database per language, so both can be prepared at the same time. */
    public const DATABASES = ['aurie_guide_screenshots_en', 'aurie_guide_screenshots_ar'];

    public const NAME = 'Sara Ahmed';

    /** Signed up, email not confirmed yet: the "Verify Email" page. */
    public const NEW_EMAIL = 'sara@example.com';

    protected $signature = 'guide:screenshots-demo
        {locale=en : The language of the project names (en or ar)}
        {--drop : Delete the screenshot database instead}';

    protected $description = 'Prepare the demo learner for the guide screenshots, in their own database (local only)';

    public function handle(ProjectGeneratorService $generator, ProjectSolver $solver): int
    {
        $database = DB::connection()->getDatabaseName();

        if (! app()->environment('local', 'testing') || ! in_array($database, self::DATABASES, true)) {
            $this->error('This command only runs locally, in the database '.implode(' or ', self::DATABASES).'. Use tools/guide-screenshots/shoot.py.');

            return self::FAILURE;
        }

        if ($this->option('drop')) {
            Schema::dropDatabaseIfExists($database);

            return self::SUCCESS;
        }

        // Made up by the script for one run and handed over in the environment: never printed or stored in a file
        $password = (string) getenv('GUIDE_SCREENSHOTS_PASSWORD');
        if ($password === '') {
            $this->error('GUIDE_SCREENSHOTS_PASSWORD is empty.');

            return self::FAILURE;
        }

        $arabic = $this->argument('locale') === SiteLanguage::ARABIC;

        $urls = DB::transaction(function () use ($generator, $solver, $password, $arabic): array {
            User::whereIn('email', [DemoLearner::EMAIL, self::NEW_EMAIL])->get()->each->delete();
            $this->account(self::NEW_EMAIL, 'sara_new', $password, verified: false);
            $sara = $this->account(DemoLearner::EMAIL, 'sara_ahmed', $password, verified: true);

            $portfolio = Template::where('slug', 'portfolio')->firstOrFail();
            $landing = Template::where('slug', 'landing-page')->firstOrFail();

            // Every stage done, not published yet
            $finished = $generator->generate($sara, $landing, $arabic ? 'صفحة بلوم' : 'Bloom');
            $solver->solve($finished);

            // An Arabic website at its first workspace
            $arabicSite = $generator->generate($sara, $portfolio, $arabic ? 'موقعي بالعربية' : 'My Arabic website', SiteLanguage::ARABIC);
            $solver->solve($arabicSite, 'intro-web-dev-build');
            $arabicStep = $this->step($arabicSite, 'intro-web-dev-build');
            $arabicStep->update(['html_code' => "<!DOCTYPE html>\n<html lang=\"ar\" dir=\"rtl\">\n<head>\n  <title>موقعي</title>\n</head>\n<body>\n  <h1>مرحبًا، أنا سارة</h1>\n  <p>أصمّم مواقع بسيطة.</p>\n</body>\n</html>"]);

            // One press on "Complete" away from the end of a stage
            $almost = $generator->generate($sara, $portfolio, $arabic ? 'معرض الصور' : 'Photo portfolio');
            $solver->solve($almost, 'about-build');
            $almostStep = $this->step($almost, 'about-build');
            $almostStep->update(AddedTodos::solution($almostStep->stage->buildSpec));

            // In the middle of the Hero: index.html passes, style.css still misses the button's hover
            $current = $generator->generate($sara, $portfolio, $arabic ? 'موقع سارة' : 'Sara\'s portfolio');
            $solver->solve($current, 'hero-build');
            $currentStep = $this->step($current, 'hero-build');
            $currentStep->update([
                'html_code' => "<section class=\"hero\">\n  <h1>Hi, I am Sara</h1>\n  <p>I design simple websites.</p>\n  <a class=\"btn\" href=\"#projects\">See my work</a>\n</section>",
                'css_code' => ".hero {\n  text-align: center;\n  padding: 60px 20px;\n  background-color: lavender;\n}\n.hero h1 { font-size: 48px; }\n.hero p { font-size: 20px; }\n.btn {\n  display: inline-block;\n  background: purple;\n  color: white;\n  padding: 12px 28px;\n  border-radius: 8px;\n  text-decoration: none;\n}",
            ]);

            // The robot's "Last answer": written here, the model is never asked
            AiMessage::create([
                'user_id' => $sara->id,
                'project_id' => $current->id,
                'stage_id' => $currentStep->stage_id,
                'mode' => AiMessage::MODE_EXPLAIN,
                'request_summary' => 'explain style.css: 1 line',
                'response' => $arabic
                    ? 'يجعل `text-align: center` النص في وسط القسم. ويجعل `font-size` العنوان أكبر من باقي النص.'
                    : '`text-align: center` puts the text in the middle of the section. `font-size` makes the title bigger than the rest.',
                'status' => AiMessage::STATUS_OK,
                'latency_ms' => 900,
            ]);

            Certificate::where('user_id', $sara->id)->orderBy('id')->take(2)->get()
                ->each(fn (Certificate $certificate) => $certificate->forceFill(['pinned' => true, 'pinned_at' => now()])->save());

            return [
                'finished' => $finished->id,
                'almost' => $almost->id,
                'almostStage' => $almostStep->stage_id,
                'current' => $current->id,
                'currentStage' => $currentStep->stage_id,
                'currentGuide' => $this->step($current, 'hero-guide')->stage_id,
                'arabic' => $arabicSite->id,
                'arabicStage' => $arabicStep->stage_id,
                'certificate' => Certificate::where('user_id', $sara->id)->orderBy('id')->firstOrFail()->getRouteKey(),
            ];
        });

        $this->line((string) json_encode($urls));

        return self::SUCCESS;
    }

    private function account(string $email, string $username, string $password, bool $verified): User
    {
        $user = new User;
        $user->forceFill([
            'name' => self::NAME,
            'username' => $username,
            'email' => $email,
            'password' => Hash::make($password),
            'email_verified_at' => $verified ? now() : null,
            'role' => 'learner',
            'status' => 'active',
        ])->save();

        return $user;
    }

    private function step(Project $project, string $slug): StageProgress
    {
        return $project->stageProgress()->whereHas('stage', fn ($query) => $query->where('slug', $slug))->firstOrFail();
    }
}
