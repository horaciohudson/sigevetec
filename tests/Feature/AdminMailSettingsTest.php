<?php

use App\Models\MailSetting;
use App\Models\Role;
use App\Models\User;
use App\Services\DynamicMailService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

function mailAdmin(): User
{
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'two_factor_secret' => encrypt('secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code'])),
        'two_factor_confirmed_at' => now(),
    ]);

    $user->assignRole(Role::query()->where('slug', 'admin')->firstOrFail());

    return $user->fresh();
}

test('mail settings are protected by the dedicated permission', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole(Role::query()->where('slug', 'user')->firstOrFail());

    $this->actingAs($user)
        ->get(route('admin.mail.edit'))
        ->assertForbidden();
});

test('the mail permission is shared with inertia only for authorized users', function (): void {
    $admin = mailAdmin();
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole(Role::query()->where('slug', 'user')->firstOrFail());

    $this->actingAs($admin)
        ->get(route('profile.edit'))
        ->assertInertia(fn ($page) => $page->where('canManageMail', true));

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertInertia(fn ($page) => $page->where('canManageMail', false));
});

test('administrators can access the mail settings page directly', function (): void {
    $this->actingAs(mailAdmin())
        ->get(route('admin.mail.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/Mail/Index'));
});

test('administrators can save mail settings without exposing the password', function (): void {
    $this->actingAs(mailAdmin())
        ->put(route('admin.mail.update'), [
            'host' => 'smtp.example.test',
            'port' => 587,
            'username' => 'mailer@example.test',
            'password' => 'secret-password',
            'from_address' => 'mailer@example.test',
            'from_name' => 'SIGEVETEC',
            'enabled' => true,
            'authentication_enabled' => true,
            'starttls' => true,
            'ssl' => false,
        ])
        ->assertRedirect(route('admin.mail.edit'));

    $setting = MailSetting::query()->firstOrFail();

    expect($setting->password)->toBe('secret-password')
        ->and($setting->getRawOriginal('password'))->not->toBe('secret-password');

    $this->actingAs(mailAdmin())
        ->get(route('admin.mail.edit'))
        ->assertInertia(fn ($page) => $page
            ->component('admin/Mail/Index')
            ->where('setting.has_password', true)
            ->missing('setting.password'));
});

test('ssl and starttls cannot be enabled together', function (): void {
    $this->actingAs(mailAdmin())
        ->put(route('admin.mail.update'), [
            'host' => 'smtp.example.test',
            'port' => 465,
            'from_address' => 'mailer@example.test',
            'from_name' => 'SIGEVETEC',
            'starttls' => true,
            'ssl' => true,
        ])
        ->assertSessionHasErrors('ssl');
});

test('connection test does not send a message', function (): void {
    $this->actingAs(mailAdmin());

    MailSetting::query()->create([
        'host' => '127.0.0.1',
        'port' => 1,
        'from_address' => 'mailer@example.test',
        'from_name' => 'SIGEVETEC',
        'starttls' => false,
        'ssl' => false,
    ]);

    $this->post(route('admin.mail.test-connection'))
        ->assertSessionHasErrors(['host', 'port', 'from_address', 'from_name']);
});

test('connection test reports SMTP failures without sending a message', function (): void {
    $this->actingAs(mailAdmin());

    MailSetting::query()->create([
        'host' => '127.0.0.1',
        'port' => 1,
        'from_address' => 'mailer@example.test',
        'from_name' => 'SIGEVETEC',
        'starttls' => false,
        'ssl' => false,
    ]);

    $this->post(route('admin.mail.test-connection'), [
        'host' => '127.0.0.1',
        'port' => 1,
        'from_address' => 'mailer@example.test',
        'from_name' => 'SIGEVETEC',
        'enabled' => true,
        'authentication_enabled' => false,
        'starttls' => false,
        'ssl' => false,
    ])
        ->assertRedirect(route('admin.mail.edit'))
        ->assertSessionHasErrors('connection');
});

test('connection test accepts the current unsaved form values', function (): void {
    $admin = mailAdmin();

    $this->mock(DynamicMailService::class, function ($mock): void {
        $mock->shouldReceive('testConnection')
            ->once()
            ->withArgs(function (MailSetting $setting): bool {
                return $setting->host === 'smtp.example.test'
                    && $setting->port === 587
                    && $setting->from_address === 'mailer@example.test';
            });
    });

    $this->actingAs($admin)
        ->post(route('admin.mail.test-connection'), [
            'host' => 'smtp.example.test',
            'port' => 587,
            'username' => 'mailer@example.test',
            'password' => 'temporary-password',
            'from_address' => 'mailer@example.test',
            'from_name' => 'SIGEVETEC',
            'enabled' => true,
            'authentication_enabled' => true,
            'starttls' => true,
            'ssl' => false,
        ])
        ->assertRedirect(route('admin.mail.edit'))
        ->assertSessionHas('status', 'Conexão SMTP estabelecida com sucesso.');
});

test('connection result is shared with inertia after the test redirect', function (): void {
    $admin = mailAdmin();

    $this->mock(DynamicMailService::class, function ($mock): void {
        $mock->shouldReceive('testConnection')->once();
    });

    $this->actingAs($admin)
        ->post(route('admin.mail.test-connection'), [
            'host' => 'smtp.example.test',
            'port' => 587,
            'from_address' => 'mailer@example.test',
            'from_name' => 'SIGEVETEC',
            'enabled' => true,
            'authentication_enabled' => false,
            'starttls' => true,
            'ssl' => false,
        ])
        ->assertRedirect(route('admin.mail.edit'));

    $this->actingAs($admin)
        ->get(route('admin.mail.edit'))
        ->assertInertia(fn ($page) => $page
            ->where('flash.status', 'Conexão SMTP estabelecida com sucesso.'));
});

test('successful test email result is shared separately from connection status', function (): void {
    $admin = mailAdmin();
    $setting = MailSetting::query()->create([
        'host' => 'smtp.example.test',
        'port' => 587,
        'from_address' => 'mailer@example.test',
        'from_name' => 'SIGEVETEC',
        'starttls' => true,
        'ssl' => false,
    ]);

    $this->mock(DynamicMailService::class, function ($mock): void {
        $mock->shouldReceive('mailer')->once()->andReturn(Mail::mailer('array'));
    });

    $this->actingAs($admin)
        ->post(route('admin.mail.send-test'), ['recipient' => 'dest@example.test'])
        ->assertRedirect(route('admin.mail.edit'))
        ->assertSessionHas('mail_test.type', 'success')
        ->assertSessionHas('mail_test.message', 'E-mail de teste enviado com sucesso.');

    expect($setting->exists)->toBeTrue();
});
