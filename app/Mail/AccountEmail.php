<?php

namespace App\Mail;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Aurie's account emails: "confirm your email" and "reset your password".
 *
 * Laravel's VerifyEmail and ResetPassword notifications call these (see AppServiceProvider::boot), so the
 * rest of the auth flow stays as it is. The user's language comes from User::preferredLocale().
 */
class AccountEmail
{
    public const KINDS = ['verify', 'reset'];

    /**
     * Hooks both notifications to Aurie's email.
     */
    public static function register(): void
    {
        VerifyEmail::toMailUsing(fn (object $notifiable, string $url): MailMessage => self::verify($notifiable, $url));
        ResetPassword::toMailUsing(fn (object $notifiable, string $token): MailMessage => self::reset($notifiable, $token));
    }

    /**
     * "Confirm your email" with the signed link from VerifyEmail.
     */
    public static function verify(object $notifiable, string $url): MailMessage
    {
        return self::message('verify', $notifiable, $url, (int) config('auth.verification.expire', 60));
    }

    /**
     * "Reset your password" with the link to the reset form.
     */
    public static function reset(object $notifiable, string $token): MailMessage
    {
        $url = url(route('password.reset', [
            'token' => $token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $broker = config('auth.defaults.passwords', 'users');

        return self::message('reset', $notifiable, $url, (int) config("auth.passwords.$broker.expire", 60));
    }

    /**
     * The shared layout: greeting, one line, one button, expiry and "ignore it if you did not ask".
     */
    private static function message(string $kind, object $notifiable, string $url, int $minutes): MailMessage
    {
        return (new MailMessage)
            ->subject(__("emails.$kind.subject"))
            ->markdown('emails.account-link', [
                'kind' => $kind,
                'name' => $notifiable->name ?? '',
                'url' => $url,
                'minutes' => $minutes,
            ]);
    }
}
