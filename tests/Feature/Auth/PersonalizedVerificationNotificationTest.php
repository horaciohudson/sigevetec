<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\Features;

beforeEach(function (): void {
    $this->skipUnlessFortifyHas(Features::emailVerification());
});

test('verification notification uses the Portuguese personalized message and native signed URL', function (): void {
    Notification::fake();
    $user = User::factory()->unverified()->create([
        'name' => 'Usuário SIGEVETEC',
        'email' => 'personalized@example.com',
    ]);

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertRedirect(route('home'));

    Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user): bool {
        $message = $notification->toMail($user);

        expect($message)
            ->toBeInstanceOf(MailMessage::class)
            ->and($message->subject)->toBe('Confirme seu endereço de e-mail — SIGEVETEC')
            ->and($message->view)->toBe([
                'html' => 'emails.verify-email',
                'text' => 'emails.verify-email-text',
            ]);

        $html = (string) $message->render();

        expect($html)
            ->toContain('SIGEVETEC')
            ->toContain('Confirmar e-mail')
            ->toContain('Usuário SIGEVETEC');

        preg_match('/href="([^"]+)"/', $html, $matches);
        $verificationUrl = html_entity_decode($matches[1] ?? '');

        expect($verificationUrl)->not->toBe('')
            ->and(parse_url($verificationUrl, PHP_URL_QUERY))->not->toBeNull()
            ->and(parse_url($verificationUrl, PHP_URL_PATH))->toBe(parse_url(
                route('verification.verify', [
                    'id' => $user->id,
                    'hash' => sha1($user->email),
                ], absolute: false),
                PHP_URL_PATH,
            ))
            ->and(URL::hasValidSignature(request()->create($verificationUrl), absolute: true))->toBeTrue();

        return true;
    });

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('resending verification uses the same personalized notification', function (): void {
    Notification::fake();
    $user = User::factory()->unverified()->create(['name' => 'Reenvio SIGEVETEC']);

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertRedirect(route('home'));

    Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user): bool {
        $message = $notification->toMail($user);

        expect($message->subject)->toBe('Confirme seu endereço de e-mail — SIGEVETEC')
            ->and((string) $message->render())->toContain('Reenvio SIGEVETEC');

        return true;
    });
});
