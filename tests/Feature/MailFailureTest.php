<?php

use App\Models\ContactMessage;
use App\Models\User;
use App\Support\MailFailure;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/**
 * A mail-server failure (like SMTP 535 "Username and Password not accepted") never shows a 500 page:
 * the real reason goes to the log without secrets, the learner sees a calm message and keeps the form values.
 */
beforeEach(function () {
    config([
        'mail.mailers.smtp.username' => 'aurie@example.com',
        'mail.mailers.smtp.password' => 'super-secret-pass',
        'services.resend.key' => 're_secret_key',
        'mail.mailers.failing' => ['transport' => 'failing'],
        'mail.default' => 'failing',
    ]);

    // Every send fails like Gmail's SMTP with a wrong app password (and echoes the secrets, worst case)
    Mail::extend('failing', fn () => new class extends AbstractTransport
    {
        protected function doSend(SentMessage $message): void
        {
            throw new TransportException('Failed to authenticate on SMTP server with username "aurie@example.com": Expected response code "235" but got code "535", with message "535-5.7.8 Username and Password not accepted" (super-secret-pass, re_secret_key, '.base64_encode("\0aurie@example.com\0super-secret-pass").')', 535);
        }

        public function __toString(): string
        {
            return 'failing://';
        }
    });

    Log::spy();
});

/**
 * Checks that one "Mail could not be sent" error was logged for this flow, with the real reason and no secret.
 */
function expectMailFailureLogged(string $flow): void
{
    Log::shouldHaveReceived('error')->withArgs(function (string $message, array $context) use ($flow) {
        $logged = json_encode($context);

        return $message === 'Mail could not be sent'
            && $context['flow'] === $flow
            && str_contains($context['error'], '535-5.7.8 Username and Password not accepted')
            && ! str_contains($logged, 'super-secret-pass')
            && ! str_contains($logged, 're_secret_key')
            && ! str_contains($logged, base64_encode("\0aurie@example.com\0super-secret-pass"))
            && str_contains($context['error'], '[hidden]');
    })->atLeast()->once();
}

it('shows a calm message on forgot password when the email cannot be sent, and keeps the email', function () {
    $sara = User::factory()->create(['email' => 'sara@example.com']);

    $this->from('/forgot-password')->post('/forgot-password', ['email' => 'sara@example.com'])
        ->assertRedirect('/forgot-password')
        ->assertSessionHasErrors(['email' => __('messages.mail_failed')])
        ->assertSessionHasInput('email', 'sara@example.com');

    $this->followingRedirects()->from('/forgot-password')->post('/forgot-password', ['email' => 'sara@example.com'])->assertOk()
        ->assertSee(__('messages.mail_failed'))
        ->assertSee('value="sara@example.com"', false)->assertSee('name="email"', false);
    // The retry really tried again (not "wait before retrying"): logged twice
    Log::shouldHaveReceived('error')->twice();
    expectMailFailureLogged('forgot password');
});

it('keeps the forgot password answers for unknown emails unchanged (no mail is sent for them)', function () {
    $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nobody@example.com'])
        ->assertSessionHasErrors(['email' => __('passwords.user')]);

    Log::shouldNotHaveReceived('error');
});

it('shows a calm message when the verification email cannot be resent', function () {
    $sara = User::factory()->unverified()->create();

    $this->actingAs($sara)->from(route('verification.notice'))->post(route('verification.send'))
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('mail_error', __('messages.mail_failed'))
        ->assertSessionMissing('status');

    $this->actingAs($sara)->get(route('verification.notice'))->assertOk()
        ->assertSee('data-mail-error', false)
        ->assertSee(__('messages.mail_failed'))
        ->assertDontSee(__('auth.verification_link_sent'));
    expectMailFailureLogged('verify email');
});

it('still creates the account on register when the welcome email cannot be sent', function () {
    $this->post('/register', [
        'name' => 'Sara', 'email' => 'sara@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'terms' => '1',
    ])->assertRedirect(route('verification.notice'))
        ->assertSessionHas('mail_error', __('messages.mail_failed'));

    $this->assertAuthenticated();
    expect(User::where('email', 'sara@example.com')->exists())->toBeTrue();
    expectMailFailureLogged('verify email');
});

it('saves contact messages without sending mail, so a broken mail server does not affect it', function () {
    $this->post(route('contact.store'), [
        'first_name' => 'Sara', 'last_name' => 'H', 'email' => 'sara@example.com', 'message' => 'Hello, a question about stages.',
    ])->assertRedirect(route('contact'))->assertSessionHas('status', 'contact-message-sent');

    expect(ContactMessage::count())->toBe(1);
    Log::shouldNotHaveReceived('error');
});

it('lets other errors through: only mail transport failures are caught', function () {
    expect(fn () => app(MailFailure::class)->attempt(fn () => throw new RuntimeException('bug'), 'test'))
        ->toThrow(RuntimeException::class);
    expect(app(MailFailure::class)->attempt(fn () => null, 'test'))->toBeTrue()
        ->and(app(MailFailure::class)->hasFailed())->toBeFalse();
});

it('has the calm message in English and Arabic, without please, successfully or !', function () {
    $en = __('messages.mail_failed', [], 'en');
    $ar = __('messages.mail_failed', [], 'ar');

    expect($en)->toBe('We could not send the email right now. Try again in a few minutes.')
        ->and($ar)->not->toBe($en)->not->toBe('messages.mail_failed')
        ->and(strtolower($en))->not->toContain('please')->not->toContain('successfully')->not->toContain('!');
});
