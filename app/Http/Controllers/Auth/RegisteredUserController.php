<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\MailFailure;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => __('auth.terms_required'),
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'locale' => app()->getLocale(),
            'password' => $request->password,
        ]);

        event(new Registered($user));

        Auth::login($user);

        // The account is made even when the welcome email cannot be sent; the verify page says so
        if (app(MailFailure::class)->hasFailed()) {
            return redirect()->route('verification.notice')->with('mail_error', __('messages.mail_failed'));
        }

        return redirect(route('dashboard', absolute: false));
    }
}
