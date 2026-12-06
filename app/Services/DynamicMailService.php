<?php

namespace App\Services;

use App\Models\ContactMessageReply;
use App\Models\MailSetting;
use App\Models\User;
use Closure;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Mail\MailManager;
use InvalidArgumentException;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;

class DynamicMailService
{
    public function __construct(private readonly MailManager $mailManager) {}

    /** @return array<string, mixed> */
    public function configuration(MailSetting $setting): array
    {
        if ($setting->ssl && $setting->starttls) {
            throw new InvalidArgumentException('SSL e STARTTLS não podem ser habilitados simultaneamente.');
        }

        return [
            'transport' => 'smtp',
            'scheme' => $setting->ssl ? 'smtps' : 'smtp',
            'host' => $setting->host,
            'port' => $setting->port,
            'username' => $setting->authentication_enabled ? $setting->username : null,
            'password' => $setting->authentication_enabled ? $setting->password : null,
            'timeout' => 10,
            'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost',
        ];
    }

    public function mailer(MailSetting $setting): Mailer
    {
        config(['mail.mailers.dynamic_smtp' => $this->configuration($setting)]);
        $this->mailManager->purge('dynamic_smtp');

        $mailer = $this->mailManager->mailer('dynamic_smtp');
        $transport = $mailer->getSymfonyTransport();

        if ($transport instanceof EsmtpTransport) {
            $transport->setAutoTls($setting->starttls);
            $transport->setRequireTls($setting->starttls);
        }

        return $mailer;
    }

    public function testConnection(MailSetting $setting): void
    {
        $transport = $this->mailer($setting)->getSymfonyTransport();

        if (! $transport instanceof SmtpTransport) {
            throw new InvalidArgumentException('O transporte configurado não é SMTP.');
        }

        $transport->start();
        $transport->stop();
    }

    public function sendVerificationNotification(User $user): void
    {
        $setting = MailSetting::query()->first();

        if ($setting === null || ! $setting->enabled) {
            $user->notify(new VerifyEmail);

            return;
        }

        $this->using($setting, function () use ($user): void {
            $user->notify(new VerifyEmail);
        });
    }

    public function sendContactMessageReply(MailSetting $setting, ContactMessageReply $reply): void
    {
        if (! $setting->enabled) {
            throw new InvalidArgumentException('O envio de e-mails está desativado.');
        }

        $this->using($setting, function () use ($setting, $reply): void {
            $this->mailer($setting)->raw($reply->body, function ($message) use ($reply, $setting): void {
                $message
                    ->to($reply->recipient)
                    ->from($setting->from_address, $setting->from_name)
                    ->subject($reply->subject);
            });
        });
    }

    /**
     * Execute a mail operation with the database-backed SMTP configuration.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function using(MailSetting $setting, Closure $callback): mixed
    {
        $previousDefault = config('mail.default');
        $previousFrom = config('mail.from');

        config([
            'mail.from' => [
                'address' => $setting->from_address,
                'name' => $setting->from_name,
            ],
            'mail.default' => 'dynamic_smtp',
            'mail.mailers.dynamic_smtp' => $this->configuration($setting),
        ]);
        $this->mailManager->purge('dynamic_smtp');

        try {
            return $callback();
        } finally {
            $this->mailManager->purge('dynamic_smtp');
            config([
                'mail.default' => $previousDefault,
                'mail.from' => $previousFrom,
            ]);
        }
    }
}
