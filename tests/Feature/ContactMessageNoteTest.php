<?php

use App\Enums\ContactStatus;
use App\Models\ContactMessage;
use App\Models\ContactMessageNote;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

function noteAdmin(): User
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

test('authorized users can create an internal note linked to the message and session user', function () {
    $message = ContactMessage::factory()->create(['status' => ContactStatus::InProgress]);
    $admin = noteAdmin();

    $this->actingAs($admin)
        ->post(route('admin.messages.notes.store', $message), [
            'body' => '  Confirmar dados com o cliente antes de responder.  ',
            'user_id' => User::factory()->create()->id,
            'contact_message_id' => ContactMessage::factory()->create()->id,
        ])
        ->assertRedirect(route('admin.messages.show', $message));

    $note = ContactMessageNote::query()->sole();

    expect($note->contact_message_id)->toBe($message->id)
        ->and($note->user_id)->toBe($admin->id)
        ->and($note->body)->toBe('Confirmar dados com o cliente antes de responder.')
        ->and($message->events()->where('event_type', 'internal_note_added')->count())->toBe(1);
});

test('notes reject empty and oversized content', function () {
    $message = ContactMessage::factory()->create();
    $admin = noteAdmin();

    $this->actingAs($admin)
        ->post(route('admin.messages.notes.store', $message), ['body' => '   '])
        ->assertSessionHasErrors('body');

    $this->actingAs($admin)
        ->post(route('admin.messages.notes.store', $message), ['body' => str_repeat('x', 5001)])
        ->assertSessionHasErrors('body');

    expect(ContactMessageNote::query()->count())->toBe(0);
});

test('note appears in the timeline and is exposed only to authorized administration', function () {
    $message = ContactMessage::factory()->create();
    $admin = noteAdmin();
    $message->notes()->create([
        'user_id' => $admin->id,
        'body' => '<script>alert(1)</script> Orientação interna.',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.messages.show', $message))
        ->assertInertia(fn ($page) => $page
            ->where('timeline', fn ($timeline): bool => collect($timeline)->contains(fn ($item): bool => $item['type'] === 'internal_note_added'
                && $item['body'] === '<script>alert(1)</script> Orientação interna.'))
            ->where('notes.0.body', '<script>alert(1)</script> Orientação interna.')
            ->where('notes.0.author', $admin->name));

    $this->actingAs($admin)
        ->get(route('home'))
        ->assertDontSee('Orientação interna');
});

test('users without authentication or message update permission cannot create notes', function () {
    $message = ContactMessage::factory()->create();

    $this->post(route('admin.messages.notes.store', $message), ['body' => 'Nota'])
        ->assertRedirect(route('login'));

    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole(Role::query()->where('slug', 'user')->firstOrFail());

    $this->actingAs($user)
        ->post(route('admin.messages.notes.store', $message), ['body' => 'Nota'])
        ->assertForbidden();

    expect(ContactMessageNote::query()->count())->toBe(0);
});
