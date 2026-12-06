<?php

use App\Enums\ContactStatus;
use App\Enums\ProjectCategory;
use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function userWithRole(string $role, bool $verified = true, bool $twoFactor = true): User
{
    $user = User::factory()->create([
        'email_verified_at' => $verified ? now() : null,
        'two_factor_secret' => $twoFactor ? encrypt('secret') : null,
        'two_factor_recovery_codes' => $twoFactor ? encrypt(json_encode(['recovery-code'])) : null,
        'two_factor_confirmed_at' => $twoFactor ? now() : null,
    ]);

    $user->assignRole(Role::query()->where('slug', $role)->firstOrFail());

    return $user->fresh();
}

function projectPayload(): array
{
    return [
        'title' => 'Projeto de autorização',
        'slug' => '',
        'client' => 'Cliente Teste',
        'category' => ProjectCategory::Web->value,
        'summary' => 'Resumo do projeto de autorização.',
        'description' => 'Descrição do projeto de autorização para os testes.',
        'stack' => ['Laravel', 'Vue'],
        'year' => 2026,
        'url' => null,
        'is_featured' => false,
    ];
}

function servicePayload(): array
{
    return [
        'title' => 'Serviço de autorização',
        'slug' => '',
        'tagline' => 'Serviço seguro para o sistema.',
        'description' => 'Descrição do serviço de autorização para os testes.',
        'icon' => 'shield',
        'features' => ['Controle de acesso'],
        'starting_price' => null,
        'is_featured' => false,
        'sort_order' => 0,
    ];
}

function adminDashboardUrl(): string
{
    return route('admin.dashboard');
}

test('guests are redirected to login before accessing administration', function () {
    $this->get(adminDashboardUrl())->assertRedirect(route('login'));
});

test('unverified users cannot access administration', function () {
    $user = userWithRole('admin', verified: false);

    $this->actingAs($user)
        ->get(adminDashboardUrl())
        ->assertRedirect(route('verification.notice'));
});

test('administrators must configure two-factor authentication', function () {
    $user = userWithRole('admin', twoFactor: false);

    $this->actingAs($user)
        ->get(route('admin.users.index'))
        ->assertRedirect(route('security.edit'));

    expect(session('admin.intended_url'))->toBe(route('admin.users.index'));
});

test('security setup returns administrators to the originally requested admin route', function () {
    $admin = userWithRole('admin', twoFactor: true);

    $this->actingAs($admin)
        ->withSession([
            'admin.intended_url' => route('admin.users.index'),
            'auth.password_confirmed_at' => time(),
        ])
        ->get(route('security.edit'))
        ->assertRedirect(route('admin.users.index'));

    expect(session('admin.intended_url'))->toBeNull();
});

test('users with configured two-factor authentication can access administration', function () {
    $user = userWithRole('user');

    $this->actingAs($user)
        ->get(adminDashboardUrl())
        ->assertForbidden();

    $admin = userWithRole('admin');

    $this->actingAs($admin)
        ->get(adminDashboardUrl())
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/Dashboard'));

    $editor = userWithRole('editor', twoFactor: false);

    $this->actingAs($editor)
        ->get(adminDashboardUrl())
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/Dashboard'));
});

test('roles have exactly the approved permission counts and entry permissions', function () {
    $roles = Role::query()->with('permissions')->get()->keyBy('slug');

    expect($roles['admin']->permissions)->toHaveCount(33)
        ->and($roles['editor']->permissions)->toHaveCount(23)
        ->and($roles['user']->permissions)->toHaveCount(1)
        ->and($roles['admin']->permissions->pluck('slug'))->toContain('admin.access', 'content.access')
        ->and($roles['editor']->permissions->pluck('slug'))->toContain('content.access', 'institutional_content.view')
        ->not->toContain('admin.access')
        ->and($roles['user']->permissions->pluck('slug'))->toContain('dashboard.view')
        ->not->toContain('content.access', 'portfolio.view');
});

test('the common dashboard uses the non-admin controller and remains available to verified users', function () {
    $user = userWithRole('user');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Dashboard'));
});

test('policy permissions match the approved role matrix', function (string $role, string $ability, string $model, bool $allowed) {
    $user = userWithRole($role);

    expect($user->can($ability, $model))->toBe($allowed);
})->with([
    ['user', 'viewAny', Project::class, false],
    ['editor', 'viewAny', Project::class, true],
    ['admin', 'viewAny', Project::class, true],
    ['user', 'create', Project::class, false],
    ['editor', 'create', Project::class, true],
    ['admin', 'create', Project::class, true],
    ['user', 'create', Service::class, false],
    ['editor', 'create', Service::class, true],
    ['admin', 'create', Service::class, true],
    ['user', 'viewAny', ContactMessage::class, false],
    ['editor', 'viewAny', ContactMessage::class, true],
    ['admin', 'viewAny', ContactMessage::class, true],
]);

test('users cannot create projects through direct HTTP requests', function () {
    $user = userWithRole('user');

    $this->actingAs($user)
        ->post(route('admin.projects.store'), projectPayload())
        ->assertForbidden();

    expect(Project::query()->where('title', 'Projeto de autorização')->exists())->toBeFalse();
});

test('editors can create and update projects but cannot access user management permissions', function () {
    $user = userWithRole('editor');

    $this->actingAs($user)
        ->post(route('admin.projects.store'), projectPayload())
        ->assertRedirect(route('admin.projects.index'));

    $project = Project::query()->where('title', 'Projeto de autorização')->firstOrFail();

    $this->actingAs($user)
        ->put(route('admin.projects.update', $project), [...projectPayload(), 'title' => 'Projeto atualizado'])
        ->assertRedirect(route('admin.projects.index'));

    expect($project->fresh()->title)->toBe('Projeto atualizado')
        ->and($user->hasPermission('users.update'))->toBeFalse();
});

test('editors can read and delete projects and services', function () {
    $user = userWithRole('editor');
    $project = Project::factory()->create();
    $service = Service::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.projects.index'))
        ->assertOk();

    $this->actingAs($user)
        ->delete(route('admin.projects.destroy', $project->slug))
        ->assertRedirect(route('admin.projects.index'));

    $this->actingAs($user)
        ->get(route('admin.services.index'))
        ->assertOk();

    $this->actingAs($user)
        ->delete(route('admin.services.destroy', $service->slug))
        ->assertRedirect(route('admin.services.index'));

    expect(Project::query()->whereKey($project)->exists())->toBeFalse()
        ->and(Service::query()->whereKey($service)->exists())->toBeFalse();
});

test('administrators can create update and delete projects through direct HTTP requests', function () {
    $user = userWithRole('admin');

    $this->actingAs($user)
        ->post(route('admin.projects.store'), projectPayload())
        ->assertRedirect(route('admin.projects.index'));

    $project = Project::query()->where('title', 'Projeto de autorização')->firstOrFail();

    $this->actingAs($user)
        ->put(route('admin.projects.update', $project->slug), [...projectPayload(), 'title' => 'Projeto atualizado'])
        ->assertRedirect(route('admin.projects.index'));

    $project = $project->fresh();

    $this->actingAs($user)
        ->delete(route('admin.projects.destroy', $project->slug))
        ->assertRedirect(route('admin.projects.index'));

    expect(Project::query()->whereKey($project)->exists())->toBeFalse();
});

test('administrators can create update and delete services through direct HTTP requests', function () {
    $user = userWithRole('admin');

    $this->actingAs($user)
        ->post(route('admin.services.store'), servicePayload())
        ->assertRedirect(route('admin.services.index'));

    $service = Service::query()->where('title', 'Serviço de autorização')->firstOrFail();

    $this->actingAs($user)
        ->put(route('admin.services.update', $service->slug), [...servicePayload(), 'title' => 'Serviço atualizado'])
        ->assertRedirect(route('admin.services.index'));

    $service = $service->fresh();

    $this->actingAs($user)
        ->delete(route('admin.services.destroy', $service->slug))
        ->assertRedirect(route('admin.services.index'));

    expect(Service::query()->whereKey($service)->exists())->toBeFalse();
});

test('editors can update messages but users cannot read or delete them', function () {
    $message = ContactMessage::factory()->create(['status' => ContactStatus::New]);
    $user = userWithRole('user');

    $this->actingAs($user)
        ->get(route('admin.messages.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('admin.messages.destroy', $message))
        ->assertForbidden();

    $editor = userWithRole('editor');

    $this->actingAs($editor)
        ->patch(route('admin.messages.update', $message), ['status' => ContactStatus::Read->value])
        ->assertRedirect(route('admin.messages.show', $message));

    expect($message->fresh()->status)->toBe(ContactStatus::Read);

    $message = $message->fresh();

    $this->actingAs($editor)
        ->delete(route('admin.messages.destroy', $message))
        ->assertRedirect(route('admin.messages.index'));

    expect(ContactMessage::query()->whereKey($message)->exists())->toBeFalse();
});

test('administrators can read update and delete messages through direct HTTP requests', function () {
    $message = ContactMessage::factory()->create(['status' => ContactStatus::New]);
    $admin = userWithRole('admin');

    $this->actingAs($admin)
        ->get(route('admin.messages.index'))
        ->assertOk();

    $this->actingAs($admin)
        ->patch(route('admin.messages.update', $message), ['status' => ContactStatus::Read->value])
        ->assertRedirect(route('admin.messages.show', $message));

    $this->actingAs($admin)
        ->delete(route('admin.messages.destroy', $message))
        ->assertRedirect(route('admin.messages.index'));

    expect(ContactMessage::query()->whereKey($message)->exists())->toBeFalse();
});

test('administrators can search messages by subject and update the in-progress status', function () {
    $message = ContactMessage::factory()->create([
        'subject' => 'Implantação do novo portal',
        'status' => ContactStatus::New,
    ]);
    ContactMessage::factory()->create(['subject' => 'Outro assunto']);
    $admin = userWithRole('admin');

    $this->actingAs($admin)
        ->get(route('admin.messages.index', ['search' => 'novo portal']))
        ->assertInertia(fn ($page) => $page
            ->component('admin/Messages/Index')
            ->where('messages.data', fn ($data) => count($data) === 1
                && $data[0]['subject'] === 'Implantação do novo portal'));

    $this->actingAs($admin)
        ->patch(route('admin.messages.update', $message), [
            'status' => ContactStatus::InProgress->value,
        ])
        ->assertRedirect(route('admin.messages.show', $message));

    expect($message->fresh()->status)->toBe(ContactStatus::InProgress)
        ->and($message->fresh()->status->isOpen())->toBeTrue();
});

test('the admin dashboard counts in-progress messages as open and exposes the status breakdown', function () {
    ContactMessage::factory()->create(['status' => ContactStatus::New]);
    ContactMessage::factory()->create(['status' => ContactStatus::InProgress]);
    ContactMessage::factory()->create(['status' => ContactStatus::Archived]);
    $admin = userWithRole('admin');

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertInertia(fn ($page) => $page
            ->component('admin/Dashboard')
            ->where('stats.messages', 3)
            ->where('stats.open', 2)
            ->where('statusBreakdown', function ($breakdown): bool {
                $counts = collect($breakdown)->keyBy('status');

                return $counts['in_progress']['label'] === 'Em atendimento'
                    && $counts['in_progress']['count'] === 1;
            }));
});

test('public registration assigns only the user role', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Registered User',
        'email' => 'registered@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'admin',
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->where('email', 'registered@example.com')->firstOrFail();

    expect($user->hasRole('user'))->toBeTrue()
        ->and($user->hasRole('admin'))->toBeFalse()
        ->and(Hash::check('password', $user->password))->toBeTrue();
});
