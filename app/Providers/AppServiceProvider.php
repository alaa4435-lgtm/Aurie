<?php

namespace App\Providers;

use App\Models\ContactMessage;
use App\Services\Ai\AiProvider;
use App\Services\Ai\GeminiProvider;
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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The admin side nav shows how many contact messages are still unread
        View::composer('layouts.admin', function (\Illuminate\View\View $view): void {
            $view->with('unreadMessages', ContactMessage::query()->whereNull('read_at')->count());
        });
    }
}
