<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Sends mail without letting a mail-server failure (wrong SMTP login, server down, ...) become a 500 page.
 *
 * attempt() runs the sending code; on a transport failure it logs the real reason (with every mail password
 * and API key removed) and returns false, so the page can show a calm "could not send" message.
 * Bound as a scoped service, so hasFailed() is per request.
 */
class MailFailure
{
    private bool $failed = false;

    /**
     * @param  callable(): mixed  $send
     * @param  array<string, mixed>  $context  Extra log details (never secrets)
     */
    public function attempt(callable $send, string $flow, array $context = []): bool
    {
        try {
            $send();

            return true;
        } catch (TransportExceptionInterface $exception) {
            $this->failed = true;
            $mailer = (string) config('mail.default');

            Log::error('Mail could not be sent', [
                'flow' => $flow,
                'mailer' => $mailer,
                'host' => config("mail.mailers.$mailer.host"),
                'port' => config("mail.mailers.$mailer.port"),
                'error' => $this->withoutSecrets($exception->getMessage()),
                'exception' => $exception::class,
                ...$context,
            ]);

            return false;
        }
    }

    /**
     * Whether any mail failed to send during this request.
     */
    public function hasFailed(): bool
    {
        return $this->failed;
    }

    /**
     * Removes mail passwords and mail API keys (and their base64 forms, as SMTP AUTH sends them) from a message.
     */
    public function withoutSecrets(string $message): string
    {
        $secrets = collect([
            config('mail.mailers.smtp.password'),
            config('services.postmark.key'),
            config('services.postmark.token'),
            config('services.resend.key'),
            config('services.ses.secret'),
            config('services.mailgun.secret'),
        ])->filter(fn ($secret) => is_string($secret) && $secret !== '');

        foreach ($secrets as $secret) {
            $message = str_replace([$secret, base64_encode($secret)], '[hidden]', $message);
        }

        // AUTH PLAIN carries "\0username\0password" in base64
        $username = (string) config('mail.mailers.smtp.username');
        foreach ($secrets as $secret) {
            $message = str_replace(base64_encode("\0$username\0$secret"), '[hidden]', $message);
        }

        return $message;
    }
}
