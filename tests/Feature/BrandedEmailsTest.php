<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Email;

/**
 * Aurie's account emails: Violet Dusk look, the site's wordmark, the user's language, RTL in Arabic.
 */

/**
 * Sends the email for real through the array mailer and returns [subject, html].
 *
 * @return array{0: string, 1: string}
 */
function sentEmail(): array
{
    $messages = app('mailer')->getSymfonyTransport()->messages();
    expect($messages)->toHaveCount(1);
    /** @var Email $email */
    $email = $messages[0]->getOriginalMessage();

    return [$email->getSubject(), $email->getHtmlBody()];
}

/**
 * The href of the email's single button.
 */
function buttonUrl(string $html): string
{
    preg_match('/<a href="([^"]+)" class="button button-primary"/', $html, $match);
    expect($match)->not->toBeEmpty();

    return html_entity_decode($match[1]);
}

it('sends the verify email in English with the Aurie look, one button that verifies the account', function () {
    $sara = User::factory()->unverified()->create(['name' => 'Sara', 'locale' => 'en']);

    $sara->sendEmailVerificationNotification();
    [$subject, $html] = sentEmail();

    expect($subject)->toBe('Confirm your email for Aurie')
        ->and($html)->toContain('lang="en" dir="ltr"')
        ->toContain('Hi Sara,')
        ->toContain(__('emails.verify.intro'))
        ->toContain('This link works for 60 minutes.')
        ->toContain(__('emails.verify.ignore'))
        ->toContain('The Aurie team')
        ->toContain('background-color: #502D55')
        ->toContain('background-color: #F8F4E9')
        ->toContain('border-radius: 16px')
        ->toContain('© '.date('Y').' Aurie')
        ->toContain('href="'.url('/').'"')
        ->not->toContain('Laravel')
        ->and(substr_count($html, 'class="button button-primary"'))->toBe(1);

    // The button is a real signed link that verifies the account
    $this->actingAs($sara)->get(buttonUrl($html));
    expect($sara->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('puts the site wordmark at the top of the card from a web address, never as an attachment', function () {
    User::factory()->unverified()->create(['locale' => 'en'])->sendEmailVerificationNotification();
    $email = app('mailer')->getSymfonyTransport()->messages()[0]->getOriginalMessage();
    $html = $email->getHtmlBody();

    expect($email->getAttachments())->toBeEmpty()
        ->and($html)->toContain('<img src="'.asset('images/email-logo.png').'"')
        ->toContain('alt="Aurie"')->toContain('width="140"')
        ->not->toContain('cid:')->not->toContain('favicon')
        ->and(strpos($html, 'data-email-logo'))->toBeGreaterThan(strpos($html, 'class="inner-body"'))
        ->and(strpos($html, 'data-email-logo'))->toBeLessThan(strpos($html, 'Hi '))
        ->and(Str::betweenFirst($html, '<td class="header"', '</td>'))->not->toContain('<img')
        ->and($email->getTextBody())->not->toContain('<img')->not->toContain('email-logo');

    // A public address (MAIL_LOGO_URL) wins, for while the site only runs on this computer
    config(['mail.logo_url' => 'https://raw.githubusercontent.com/example/aurie/main/public/images/email-logo.png']);
    User::factory()->unverified()->create(['locale' => 'en'])->sendEmailVerificationNotification();
    expect(app('mailer')->getSymfonyTransport()->messages()[1]->getOriginalMessage()->getHtmlBody())
        ->toContain('<img src="https://raw.githubusercontent.com/example/aurie/main/public/images/email-logo.png"');

    // A 2x PNG (280 px wide) with an alpha channel (transparent background)
    $png = file_get_contents(public_path('images/email-logo.png'));
    expect(substr($png, 1, 3))->toBe('PNG')
        ->and(unpack('N', substr($png, 16, 4))[1])->toBe(280)
        ->and(ord($png[25]))->toBe(6);
});

it('sends the emails in the user\'s language, right to left in Arabic', function (string $kind) {
    $sara = User::factory()->unverified()->create(['name' => 'سارة', 'locale' => 'ar']);
    app()->setLocale('en');

    $kind === 'verify' ? $sara->sendEmailVerificationNotification() : Password::sendResetLink(['email' => $sara->email]);
    [$subject, $html] = sentEmail();

    app()->setLocale('ar');
    expect($subject)->toBe(__("emails.$kind.subject"))
        ->and($html)->toContain('lang="ar" dir="rtl"')
        ->toContain('<body dir="rtl"')
        ->toContain('text-align: right')
        ->toContain('Tahoma')
        ->toContain(e(__('emails.greeting', ['name' => 'سارة'])))
        ->toContain(e(__("emails.$kind.button")))
        ->not->toContain('text-align: left');
})->with(['verify', 'reset']);

it('sends the reset email with the expiry, the ignore line and a button to the reset form', function () {
    $sara = User::factory()->create(['name' => 'Sara', 'locale' => 'en']);

    Password::sendResetLink(['email' => $sara->email]);
    [$subject, $html] = sentEmail();

    expect($subject)->toBe('Reset your Aurie password')
        ->and($html)->toContain('Hi Sara,')->toContain('Choose a new password')
        ->toContain('This link works for 60 minutes.')
        ->toContain(__('emails.reset.ignore'));

    $url = buttonUrl($html);
    expect($url)->toStartWith(url('/reset-password/'))->toContain('email='.urlencode($sara->email));
    $this->get($url)->assertOk();
});

it('falls back to the app language when the user has no saved language', function () {
    $user = User::factory()->unverified()->create(['locale' => null]);

    expect($user->preferredLocale())->toBeNull();
    $user->sendEmailVerificationNotification();
    [$subject, $html] = sentEmail();

    expect($subject)->toBe('Confirm your email for Aurie')->and($html)->toContain('dir="ltr"');
    expect(User::factory()->make(['locale' => 'fr'])->preferredLocale())->toBeNull();
});

it('uses Laravel\'s notifications, so the auth flow is unchanged', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create(['locale' => 'ar']);

    $user->sendEmailVerificationNotification();
    Password::sendResetLink(['email' => $user->email]);

    Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user) {
        return $notification->toMail($user)->subject === __('emails.verify.subject');
    });
    Notification::assertSentTo($user, ResetPassword::class);
});

it('saves the language on register and on every language switch', function () {
    $this->withSession(['locale' => 'ar'])->post('/register', [
        'name' => 'Sara', 'email' => 'sara@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'terms' => '1',
    ]);
    $sara = User::where('email', 'sara@example.com')->firstOrFail();
    expect($sara->locale)->toBe('ar');

    $this->actingAs($sara)->from('/profile')->get(route('language.switch', 'en'))->assertRedirect('/profile');
    expect($sara->fresh()->locale)->toBe('en');

    // Guests can still switch; nothing is saved for them
    auth()->logout();
    $this->get(route('language.switch', 'ar'))->assertRedirect();
    expect($sara->fresh()->locale)->toBe('en');
});

it('has the email texts in English and Arabic', function () {
    $en = require lang_path('en/emails.php');
    $ar = require lang_path('ar/emails.php');

    expect(array_keys(Arr::dot($ar)))->toBe(array_keys(Arr::dot($en)));
    foreach (Arr::dot($en) as $key => $text) {
        expect($text)->not->toContain('!')->not->toContain('please')->not->toContain('successfully');
    }
});

it('previews each email in the browser only when APP_ENV is local', function (string $kind, string $locale) {
    $this->get("/dev/emails/$kind/$locale")->assertNotFound();

    app()->detectEnvironment(fn () => 'local');
    $response = $this->get("/dev/emails/$kind/$locale")->assertOk();

    app()->setLocale($locale);
    $response->assertSee('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', false)
        ->assertSee(__("emails.$kind.button"))
        ->assertSee('src="'.asset('images/email-logo.png').'"', false);
    expect(app('mailer')->getSymfonyTransport()->messages())->toHaveCount(0);

    app()->detectEnvironment(fn () => 'production');
    $this->get("/dev/emails/$kind/$locale")->assertNotFound();
})->with(['verify', 'reset'])->with(['en', 'ar']);

it('sends a plain-text version with Aurie and the site link, in the user\'s language', function () {
    User::factory()->unverified()->create(['name' => 'Sara', 'locale' => 'en'])->sendEmailVerificationNotification();
    $text = app('mailer')->getSymfonyTransport()->messages()[0]->getOriginalMessage()->getTextBody();

    expect($text)->toContain('Hi Sara,')->toContain('Confirm email')->toContain('© '.date('Y').' Aurie · '.url('/'))
        ->not->toContain('Laravel')->not->toContain('All rights reserved');
});
