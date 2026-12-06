<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;

beforeEach(function (): void {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('new users receive the native verification notification', function (): void {
    Notification::fake();

    $this->post(route('register.store'), [
        'name' => 'Verification User',
        'email' => 'verification@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->where('email', 'verification@example.com')->firstOrFail();

    Notification::assertSentTo($user, VerifyEmail::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});
