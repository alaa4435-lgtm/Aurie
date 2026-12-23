<?php

namespace App\Providers;

use App\Mail\AccountEmail;
use App\Models\ContactMessage;
use App\Services\Ai\AiProvider;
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
        // The AI mentor's model (config ai.provider); only Gemini for now
        $this->app->bind(AiProvider::class, GeminiProvider::class);

        // Mail failures are remembered per request (see MailFailure::hasFailed)
        $this->app->scoped(MailFailure::class);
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
