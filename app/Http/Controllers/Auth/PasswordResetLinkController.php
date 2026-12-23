<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\MailFailure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // A mail-server failure is logged and shown as a calm message, never a 500 page
        $status = null;
        $sent = app(MailFailure::class)->attempt(
            function () use ($request, &$status): void {
                $status = Password::sendResetLink($request->only('email'));
            },
            'forgot password',
        );

        if (! $sent) {
            // The link never arrived: drop its token so the next try sends a new one instead of "wait"
            if ($user = Password::getUser($request->only('email'))) {
                Password::deleteToken($user);
            }

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __('messages.mail_failed')]);
        }

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
