<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureIsAdmin;
use App\Http\Middleware\EnsureIsLearner;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
        ]);

        // Workspace code is stored exactly as typed: no trimming, and '' stays ''
        $isWorkspaceCode = fn (Request $request): bool => $request->is('stage-progress/*/code', 'stage-progress/*/verify');
        // The admin's starter code (stage editor) keeps its spaces too, the other fields of that form are trimmed
        $middleware->trimStrings(except: [$isWorkspaceCode, 'workspace.starter.*']);
        $middleware->convertEmptyStringsToNull(except: [$isWorkspaceCode]);

        $middleware->alias([
            'admin' => EnsureIsAdmin::class,
            'learner' => EnsureIsLearner::class,
            'active' => EnsureAccountActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
