<?php

namespace App\Providers;

use App\Mail\AccountEmail;
use App\Models\ContactMessage;
use App\Models\Setting;
use App\Models\Stage;
use App\Services\Ai\AiProvider;
use App\Services\Ai\FakeAiProvider;
use App\Services\Ai\GeminiProvider;
use App\Support\MailFailure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The AI mentor's model (config ai.provider); only Gemini for now.
        // AI_FAKE=true swaps in a fixed answer (benchmarks, load tests): no request leaves the server.
        $this->app->bind(AiProvider::class, fn () => config('ai.fake') ? new FakeAiProvider : $this->app->make(GeminiProvider::class));

        // Mail failures are remembered per request (see MailFailure::hasFailed)
        $this->app->scoped(MailFailure::class);

        // Settings already read in this request (App\Models\Setting::valueOf)
        $this->app->scoped(Setting::class.'.read', fn () => new \ArrayObject);

        // Stage titles already read in this request (App\Models\Stage::localizedTitles)
        $this->app->scoped(Stage::class.'.titles', fn () => new \ArrayObject);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Verify-email and reset-password emails in Aurie's look and the user's language
        AccountEmail::register();

        // The admin side nav shows how many contact messages are still unread
        View::composer('layouts.admin', function (\Illuminate\View\View $view): void {
            $view->with('unreadMessages', ContactMessage::query()->whereNull('read_at')->count());
        });

        // Picture uploads per learner per minute
        RateLimiter::for('pictures', fn (Request $request): Limit => Limit::perMinute((int) config('pictures.uploads_per_minute'))
            ->by((string) ($request->user()?->id ?? $request->ip()))
            ->response(fn () => response()->json(['message' => __('pictures.errors.throttled')], 429)));
    }
}
