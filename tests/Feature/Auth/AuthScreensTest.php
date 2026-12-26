<?php

use App\Models\User;
use Illuminate\Foundation\Vite;

/**
 * The form side of an auth page (everything inside <main>).
 */
function authMain(string $html): string
{
    $start = strpos($html, '<main');

    return substr($html, $start, strpos($html, '</main>') - $start);
}

/**
 * Every auth screen: [title key, how to open it].
 *
 * @return array<string, array{0: string, 1: Closure}>
 */
function authScreens(): array
{
    return [
        'login' => ['auth.login', fn () => test()->get(route('login'))],
        'register' => ['auth.register', fn () => test()->get(route('register'))],
        'forgot password' => ['auth.forgot_password', fn () => test()->get(route('password.request'))],
        'reset password' => ['auth.reset_password', fn () => test()->get(route('password.reset', 'token'))],
        'verify email' => ['auth.verify_email', fn () => test()->actingAs(User::factory()->unverified()->create())->get(route('verification.notice'))],
        'confirm password' => ['auth.password_confirm', fn () => test()->actingAs(User::factory()->create())->get(route('password.confirm'))],
    ];
}

beforeEach(function () {
    $this->withoutVite();
});

// ───────────────────────── Every screen ─────────────────────────

it('gives each screen its own tab title, the vite build only and the arabic font', function (string $screen) {
    [$titleKey, $open] = authScreens()[$screen];
    $this->withVite(); // the font stylesheet is a Vite file

    $open()->assertOk()
        ->assertSee('<title>'.e(__($titleKey)).' · Aurie</title>', false)
        ->assertDontSee('cdn.tailwindcss.com', false)
        ->assertSee('<link rel="stylesheet" href="'.app(Vite::class)->asset('resources/fonts/app.css').'"', false)
        ->assertSee('data-mobile-brand', false);

    expect(file_get_contents(resource_path('fonts/app.css')))->toContain("font-family: 'Tajawal'");
})->with(array_keys(authScreens()));

it('uses the brand palette only on the form side (no tailwind grays)', function (string $screen) {
    $main = authMain(authScreens()[$screen][1]()->getContent());

    expect($main)->not->toMatch('/\b(?:text|bg|border|ring|placeholder)-(?:gray|slate)-\d/')
        ->and($main)->not->toContain('text-right');
})->with(array_keys(authScreens()));

it('has every auth key in both languages', function () {
    foreach (['show_password', 'hide_password', 'password_hint', 'terms_required', 'verification_link_sent', 'wrong_email', 'back_to_login', 'cancel', 'example_email', 'logout', 'remember_me'] as $key) {
        expect(trans("auth.{$key}", [], 'en'))->not->toBe("auth.{$key}")
            ->and(trans("auth.{$key}", [], 'ar'))->not->toBe("auth.{$key}");
    }
});

it('shows translated example emails and the dark language switcher on the mobile band in arabic', function () {
    $html = $this->withSession(['locale' => 'ar'])->get(route('password.request'))->getContent();

    expect($html)->toContain('placeholder="'.__('auth.example_email', [], 'ar').'"')
        ->not->toContain('you@example.com')
        ->toContain('font-bold text-[#F6DBC0]');
});

// ───────────────────────── Fields ─────────────────────────

it('ties field errors to their fields for screen readers', function () {
    $this->from(route('register'))->post(route('register'), ['email' => 'not-an-email']);

    $main = authMain($this->get(route('register'))->getContent());

    expect($main)->toMatch('/aria-invalid="true"\s+aria-describedby="email-error"/')
        ->toContain('id="email-error"')
        ->toContain('aria-describedby="password-hint password-error"')
        ->toContain('id="terms-error"')
        ->toContain(__('auth.terms_required'))
        ->toContain('text-[#B91C1C]');
});

it('gives every password field a show / hide button', function () {
    $html = $this->get(route('register'))->getContent();

    expect(substr_count($html, 'data-password-toggle'))->toBe(2)
        ->and($html)->toContain('data-hide-label="'.e(__('auth.hide_password')).'"')
        ->toContain(__('auth.show_password'))
        // Edge's own eye is hidden: one eye per field
        ->toContain('.auth-input::-ms-reveal { display: none; }')
        ->toContain('<script src="'.asset('js/site-ui.js').'" defer></script>')
        ->not->toContain('x-data')->not->toContain('x-bind');
});

it('tells the learner the password rule before they submit', function () {
    $this->get(route('register'))->assertSee('id="password-hint"', false)->assertSee(__('auth.password_hint'));
    $this->get(route('password.reset', 'token'))->assertSee(__('auth.password_hint'));
});

it('shows the lock icon on the confirm password field', function () {
    $main = authMain(authScreens()['confirm password'][1]()->getContent());

    expect($main)->toContain('<rect x="3" y="11" width="18" height="11" rx="2"/>');
});

// ───────────────────────── Login ─────────────────────────

it('has remember me, and remembers the learner when it is ticked', function () {
    $this->get(route('login'))->assertSee('name="remember"', false)->assertSee(__('auth.remember_me'));

    $user = User::factory()->create();
    $response = $this->post(route('login'), ['email' => $user->email, 'password' => 'password', 'remember' => '1']);

    $response->assertCookie(Auth::guard()->getRecallerName());
    expect($user->fresh()->remember_token)->not->toBeEmpty();
});

it('keeps a remembered learner signed in after the session ends', function () {
    $user = User::factory()->create();
    $recaller = Auth::guard()->getRecallerName();

    $cookie = $this->post(route('login'), ['email' => $user->email, 'password' => 'password', 'remember' => '1'])
        ->getCookie($recaller)->getValue();

    // The session is gone (browser closed / session expired); only the remember cookie is left
    $this->flushSession();
    Auth::forgetGuards();
    $this->assertGuest();

    $this->withCookie($recaller, $cookie)->get(route('profile.edit'))->assertOk();
    $this->assertAuthenticatedAs($user);
});

it('does not remember a learner who leaves remember me unticked', function () {
    $user = User::factory()->create();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertCookieMissing(Auth::guard()->getRecallerName());

    $this->flushSession();
    Auth::forgetGuards();

    $this->get(route('profile.edit'))->assertRedirect(route('login'));
});

it('forgets the remembered login after logging out', function () {
    $user = User::factory()->create();
    $recaller = Auth::guard()->getRecallerName();

    $cookie = $this->post(route('login'), ['email' => $user->email, 'password' => 'password', 'remember' => '1'])
        ->getCookie($recaller)->getValue();

    // The browser sends the remember cookie with the logout request; logout expires it
    $this->withCookie($recaller, $cookie)->post(route('logout'))->assertCookieExpired($recaller);

    // The old cookie no longer works: logout rotated the token
    $this->flushSession();
    Auth::forgetGuards();
    $this->withCookie($recaller, $cookie)->get(route('profile.edit'))->assertRedirect(route('login'));
});

it('puts forgot password under the password field, above remember me, at the end side', function () {
    $main = authMain($this->get(route('login'))->getContent());

    $positions = array_map(fn (string $needle) => strpos($main, $needle), [
        'id="password"', 'data-forgot-link', 'name="remember"', 'type="submit"',
    ]);

    expect($positions)->not->toContain(false)
        ->and($positions)->toBe(collect($positions)->sort()->values()->all())
        ->and($main)->toContain('<div class="mt-1 text-end">');

    // Remember me sits in the password block, right after the link: no form gap between them
    $between = substr($main, strpos($main, 'data-forgot-link'), strpos($main, 'data-remember') - strpos($main, 'data-forgot-link'));
    expect($between)->not->toContain('<div>')
        ->and($main)->toContain('min-h-[36px]');
});

it('puts forgot password under the field on confirm password too', function () {
    $main = authMain(authScreens()['confirm password'][1]()->getContent());

    expect(strpos($main, 'id="password"'))->toBeLessThan(strpos($main, 'data-forgot-link'));
});

it('uses one google button style with a visible keyboard focus on login and register', function () {
    foreach (['login', 'register'] as $route) {
        $html = $this->get(route($route))->getContent();

        expect($html)->toContain('data-google-button')
            ->toContain('focus-visible:outline-[#935073]')
            ->not->toContain('focus:outline-none transition');
    }
});

// ───────────────────────── Register ─────────────────────────

it('refuses to register without accepting the terms', function () {
    $this->post(route('register'), [
        'name' => 'No Terms',
        'email' => 'noterms@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors(['terms' => __('auth.terms_required')]);

    $this->assertGuest();
    expect(User::where('email', 'noterms@example.com')->exists())->toBeFalse();
});

// ───────────────────────── Ways back ─────────────────────────

it('links back to log in from reset password and cancels confirm password to the dashboard', function () {
    $this->get(route('password.reset', 'token'))
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee(__('auth.back_to_login'));

    $user = User::factory()->create();
    $this->actingAs($user)->get(route('password.confirm'))
        ->assertSee('href="'.$user->dashboardUrl().'"', false)
        ->assertSee(__('auth.cancel'))
        ->assertSee('href="'.route('password.request').'"', false);
});

// ───────────────────────── Verify email ─────────────────────────

it('shows a sentence, not the raw status code, after resending the verification email', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->withSession(['status' => 'verification-link-sent'])
        ->get(route('verification.notice'))
        ->assertSee(__('auth.verification_link_sent'))
        ->assertDontSee('verification-link-sent');
});

it('lets a learner with the wrong email log out from the verify screen', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route('verification.notice'))
        ->assertSee('data-verify-logout', false)
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee(__('auth.wrong_email'));
});
