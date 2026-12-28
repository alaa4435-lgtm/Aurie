<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminGuideController;
use App\Http\Controllers\Admin\ContactMessageController as AdminContactMessageController;
use App\Http\Controllers\Admin\ContentManagementController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\UserPictureController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\Dev\EmailPreviewController;
use App\Http\Controllers\Learner\AiMentorController;
use App\Http\Controllers\Learner\CertificateController;
use App\Http\Controllers\Learner\CertificatePinController;
use App\Http\Controllers\Learner\DashboardController;
use App\Http\Controllers\Learner\PictureController;
use App\Http\Controllers\Learner\ProjectCompleteController;
use App\Http\Controllers\Learner\ProjectController;
use App\Http\Controllers\Learner\ProjectSiteController;
use App\Http\Controllers\Learner\PublishProjectController;
use App\Http\Controllers\Learner\StageGuideController;
use App\Http\Controllers\Learner\StageProgressController;
use App\Http\Controllers\Learner\WorkspaceController;
use App\Http\Controllers\PictureFileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePageController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\WelcomeController;
use App\Http\Middleware\SendAdminsToTheirGuide;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('welcome');

Route::get('/language/{locale}', function (string $locale) {
    if (! in_array($locale, ['en', 'ar'], true)) {
        abort(400);
    }

    session()->put('locale', $locale);

    // Signed-in users get their emails in the language they chose last
    request()->user()?->forceFill(['locale' => $locale])->save();

    return redirect()->back();
})->name('language.switch');

// Local-only email previews (never registered in production; the controller also refuses outside local)
if (! app()->isProduction()) {
    Route::get('/dev/emails/{kind}/{locale}', EmailPreviewController::class)
        ->where(['kind' => 'verify|reset', 'locale' => 'en|ar'])
        ->name('dev.emails');
}

Route::middleware(['auth', 'verified', 'active'])->group(function () {

    // Role router: Breeze redirects here after login and registration
    Route::get('/dashboard', function () {
        return auth()->user()->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('learner.dashboard');
    })->name('dashboard');

    Route::middleware('learner')->group(function () {
        Route::get('/learner/dashboard', [DashboardController::class, 'index'])
            ->name('learner.dashboard');
    });

    // Admin area (Phase 8): every route here is admin only. Something missing is a 404 for an administrator;
    // anyone else gets the same 403 as for something that exists.
    Route::middleware('admin')->prefix('admin')->name('admin.')->missing(function (Request $request, ModelNotFoundException $exception) {
        abort_unless((bool) $request->user()?->isAdmin(), 403);

        throw $exception;
    })->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::get('/guide', [AdminGuideController::class, 'show'])->name('guide');
        Route::get('/guide/pictures/{picture}', [AdminGuideController::class, 'picture'])->where('picture', '[a-z-]+')->name('guide.picture');

        Route::controller(UserManagementController::class)->prefix('users')->name('users.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{user}', 'show')->name('show');
            Route::patch('/{user}/suspend', 'suspend')->name('suspend');
            Route::patch('/{user}/reactivate', 'reactivate')->name('reactivate');
            Route::delete('/{user}', 'destroy')->name('destroy');
            Route::post('/{user}/pictures', [UserPictureController::class, 'store'])->middleware('throttle:30,1')->name('pictures.store');
            Route::delete('/{user}/pictures/{picture}', [UserPictureController::class, 'destroy'])->name('pictures.destroy');
        });

        Route::get('/activity', ActivityLogController::class)->name('activity.index');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::put('/settings/pictures', [SettingsController::class, 'updatePictures'])->name('settings.pictures');

        Route::controller(ContentManagementController::class)->prefix('content')->name('content.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/stages/{stage}', 'edit')->name('edit');
            Route::get('/stages/{stage}/preview', 'preview')->name('preview');
            Route::put('/stages/{stage}/guide', 'updateGuide')->name('guide.update');
            Route::put('/stages/{stage}/check', 'checkGuide')->name('guide.check');
            Route::post('/stages/{stage}/resources', 'storeResource')->name('resources.store');
            Route::put('/stages/{stage}/resources/{resource}', 'updateResource')->scopeBindings()->name('resources.update');
            Route::delete('/stages/{stage}/resources/{resource}', 'destroyResource')->scopeBindings()->name('resources.destroy');
        });

        Route::controller(AdminContactMessageController::class)->prefix('messages')->name('messages.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{message}', 'show')->name('show');
            Route::patch('/{message}/read', 'markRead')->name('read');
            Route::delete('/{message}', 'destroy')->name('destroy');
        });
    });
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::patch('/profile/visibility', [ProfilePageController::class, 'updateVisibility'])->name('profile.visibility');
});

// Learner profiles: public, or only for their owner while private (ProfilePageController)
Route::get('/u/{username}', [ProfilePageController::class, 'show'])->where('username', '[a-z0-9_]{3,30}')->name('profile.show');

// Published websites: learner code, always sent with a sandbox header (SiteController)
Route::get('/site/{slug}', SiteController::class)->name('site.show');

// Learner pictures: public by a random key (published sites and the sandboxed preview have no cookies)
Route::get('/pictures/file/{path}', PictureFileController::class)
    ->where('path', '[A-Za-z0-9]{40}\.(jpg|png|webp)')
    ->name('pictures.file');

Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::view('/contact', 'legal.contact')->name('contact');
// Learners and visitors only: admins have /admin/guide
Route::view('/guide', 'legal.guide')->middleware(SendAdminsToTheirGuide::class)->name('guide');
// The help sheet behind the "?" icon, fetched by public/js/help-sheet.js when it is first opened
Route::view('/help-sheet', 'legal.help-sheet')->middleware(SendAdminsToTheirGuide::class)->name('help-sheet');
Route::post('/contact', [ContactMessageController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');

require __DIR__.'/auth.php';

Route::middleware(['auth', 'verified', 'active', 'learner'])->group(function () {

    // Projects (Phase 3)
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::patch('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    Route::get('/projects/{project}/complete', ProjectCompleteController::class)->name('projects.complete');
    Route::get('/projects/{project}/site', ProjectSiteController::class)->name('projects.site');
    Route::post('/projects/{project}/publish', [PublishProjectController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('projects.publish');
    Route::delete('/projects/{project}/publish', [PublishProjectController::class, 'destroy'])->name('projects.unpublish');

    // Stage-completion certificates: the printable page, owner only
    Route::get('/certificates/{certificate}', [CertificateController::class, 'show'])->name('certificates.show');
    Route::patch('/certificates/{certificate}/pin', CertificatePinController::class)->name('certificates.pin');

    // "My pictures" in the workspace
    Route::get('/pictures', [PictureController::class, 'index'])->name('pictures.index');
    Route::post('/pictures', [PictureController::class, 'store'])->middleware('throttle:pictures')->name('pictures.store');
    Route::delete('/pictures/{picture}', [PictureController::class, 'destroy'])->name('pictures.destroy');

    // Stage steps (Phase 4): guide page; completing a step unlocks the next one
    Route::get('/projects/{project}/stages/{stage}/guide', [StageGuideController::class, 'show'])
        ->name('stage-guide.show');
    Route::post('/stage-progress/{stageProgress}/complete', [StageProgressController::class, 'complete'])
        ->name('stage-progress.complete');
    Route::post('/stage-progress/{stageProgress}/tries', [StageProgressController::class, 'recordTry'])
        ->middleware('throttle:60,1')
        ->name('stage-progress.tries');

    // Build steps (Phase 5): the workspace; code is checked on the server only
    Route::get('/projects/{project}/stages/{stage}/workspace', [WorkspaceController::class, 'show'])
        ->name('workspace.show');
    Route::put('/stage-progress/{stageProgress}/code', [StageProgressController::class, 'saveCode'])
        ->middleware('throttle:60,1')
        ->name('stage-progress.save');
    Route::post('/stage-progress/{stageProgress}/verify', [StageProgressController::class, 'verify'])
        ->middleware('throttle:120,1')
        ->name('stage-progress.verify');

    // AI mentor (Phase 6): the server asks the model; limits are counted in AiAssistantService
    Route::controller(AiMentorController::class)->prefix('/stage-progress/{stageProgress}/ai')->name('ai.')->group(function () {
        Route::post('/explain', 'explain')->name('explain');
        Route::post('/hint', 'hint')->name('hint');
        Route::post('/check', 'check')->name('check');
    });
});
