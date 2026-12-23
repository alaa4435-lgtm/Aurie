<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use App\Mail\AccountEmail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;

/**
 * Local-only preview of Aurie's account emails in the browser, without sending them:
 * /dev/emails/{verify|reset}/{en|ar}. A 404 anywhere but APP_ENV=local.
 */
class EmailPreviewController extends Controller
{
    public function __invoke(Request $request, string $kind, string $locale): Response
    {
        abort_unless(App::isLocal(), 404);
        abort_unless(in_array($kind, AccountEmail::KINDS, true) && in_array($locale, config('app.supported_locales', ['en', 'ar']), true), 404);

        App::setLocale($locale);

        // A sample person: the signed-in user if there is one, otherwise a made-up learner (never saved)
        $user = $request->user() ?? User::factory()->make(['id' => 1, 'name' => $locale === 'ar' ? 'سارة' : 'Sara', 'email' => 'sara@example.com']);

        $message = $kind === 'verify'
            ? AccountEmail::verify($user, URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->getKey(), 'hash' => sha1($user->email)]))
            : AccountEmail::reset($user, 'preview-token');

        return response($message->render());
    }
}
