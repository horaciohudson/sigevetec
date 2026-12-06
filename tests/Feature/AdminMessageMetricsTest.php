<?php

use App\Enums\ContactMessageReplyStatus;
use App\Enums\ContactStatus;
use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    Carbon::setTestNow(Carbon::parse('2026-11-22 12:00:00'));
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function metricsAdmin(): User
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

function metricsMessage(Carbon $createdAt, ContactStatus $status = ContactStatus::Read): ContactMessage
{
    $message = ContactMessage::factory()->create(['status' => $status]);
    $message->forceFill([
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
    ])->save();

    return $message->fresh();
}

test('admin dashboard calculates filtered productivity indicators from valid records only', function (): void {
    $first = metricsMessage(Carbon::parse('2026-11-20 08:00:00'), ContactStatus::Replied);
    $second = metricsMessage(Carbon::parse('2026-11-21 08:00:00'), ContactStatus::Archived);
    $outsidePeriod = metricsMessage(Carbon::parse('2026-10-01 08:00:00'), ContactStatus::Replied);
    $admin = metricsAdmin();

    $first->replies()->createMany([
        [
            'user_id' => $admin->id,
            'recipient' => $first->email,
            'subject' => 'Resposta posterior',
            'body' => 'Depois',
            'status' => ContactMessageReplyStatus::Sent,
            'sent_at' => Carbon::parse('2026-11-20 10:00:00'),
        ],
        [
            'user_id' => $admin->id,
            'recipient' => $first->email,
            'subject' => 'Primeira resposta',
            'body' => 'Antes',
            'status' => ContactMessageReplyStatus::Sent,
            'sent_at' => Carbon::parse('2026-11-20 09:00:00'),
        ],
        [
            'user_id' => $admin->id,
            'recipient' => $first->email,
            'subject' => 'Resposta pendente',
            'body' => 'Pendente',
            'status' => ContactMessageReplyStatus::Pending,
            'sent_at' => null,
        ],
        [
            'user_id' => $admin->id,
            'recipient' => $first->email,
            'subject' => 'Resposta falha',
            'body' => 'Falha',
            'status' => ContactMessageReplyStatus::Failed,
            'sent_at' => null,
        ],
    ]);
    $second->replies()->create([
        'user_id' => $admin->id,
        'recipient' => $second->email,
        'subject' => 'Resposta válida',
        'body' => 'Enviada',
        'status' => ContactMessageReplyStatus::Sent,
        'sent_at' => Carbon::parse('2026-11-21 09:00:00'),
    ]);
    $outsidePeriod->replies()->create([
        'user_id' => $admin->id,
        'recipient' => $outsidePeriod->email,
        'subject' => 'Fora do período',
        'body' => 'Fora',
        'status' => ContactMessageReplyStatus::Sent,
        'sent_at' => Carbon::parse('2026-10-01 09:00:00'),
    ]);

    $firstArchive = $first->events()->create([
        'event_type' => 'message_archived',
        'description' => 'Mensagem arquivada.',
        'user_id' => $admin->id,
    ]);
    $firstArchive->forceFill([
        'created_at' => Carbon::parse('2026-11-20 12:00:00'),
        'updated_at' => Carbon::parse('2026-11-20 12:00:00'),
    ])->save();

    $statusChanged = $first->events()->create([
        'event_type' => 'status_changed',
        'description' => 'Status alterado.',
        'user_id' => $admin->id,
    ]);
    $statusChanged->forceFill([
        'created_at' => Carbon::parse('2026-11-20 13:00:00'),
        'updated_at' => Carbon::parse('2026-11-20 13:00:00'),
    ])->save();

    $secondArchive = $second->events()->create([
        'event_type' => 'message_archived',
        'description' => 'Mensagem arquivada.',
        'user_id' => $admin->id,
    ]);
    $secondArchive->forceFill([
        'created_at' => Carbon::parse('2026-11-21 12:00:00'),
        'updated_at' => Carbon::parse('2026-11-21 12:00:00'),
    ])->save();

    Project::factory()->create();
    Service::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard', ['period' => 30]))
        ->assertInertia(fn ($page) => $page
            ->component('admin/Dashboard')
            ->where('period', 30)
            ->where('stats.messages', 2)
            ->where('stats.replied', 1)
            ->where('stats.archived', 1)
            ->where('stats.sentReplies', 2)
            ->where('stats.failedReplies', 1)
            ->where('stats.projects', 1)
            ->where('stats.services', 1)
            ->where('productivity.firstResponseMinutes', 60)
            ->where('productivity.firstResponseSamples', 2)
            ->where('productivity.archiveMinutes', 240)
            ->where('productivity.archiveSamples', 2)
            ->where('volumeByDate', fn ($volume): bool => collect($volume)->pluck('count')->sum() === 2)
            ->where('statusBreakdown', function ($breakdown): bool {
                $counts = collect($breakdown)->keyBy('status');

                return $counts['replied']['count'] === 1
                    && $counts['archived']['count'] === 1
                    && $counts['new']['count'] === 0;
            }));
});

test('admin dashboard normalizes unsupported periods to the default period', function (): void {
    $admin = metricsAdmin();

    $this->actingAs($admin)
        ->get(route('admin.dashboard', ['period' => 999]))
        ->assertInertia(fn ($page) => $page->where('period', 30));
});

test('users without administrative access cannot receive message metrics', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole(Role::query()->where('slug', 'user')->firstOrFail());

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});
