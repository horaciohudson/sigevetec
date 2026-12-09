<?php

namespace App\Models;

use App\Enums\ContactStatus;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $name
 * @property string $subject
 * @property string $email
 * @property string|null $phone
 * @property string|null $company
 * @property string|null $service_interest
 * @property string|null $budget
 * @property string $message
 * @property ContactStatus $status
 * @property Carbon|null $replied_at
 */
#[Fillable(['user_id', 'name', 'subject', 'email', 'phone', 'company', 'service_interest', 'budget', 'message', 'status', 'replied_at'])]
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ContactStatus::class,
            'replied_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<ContactMessageEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(ContactMessageEvent::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ContactMessageReply, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(ContactMessageReply::class);
    }

    /**
     * @return HasMany<ContactMessageNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(ContactMessageNote::class);
    }

    /**
     * Limit the query to messages that still need a reply.
     *
     * @param  Builder<ContactMessage>  $query
     * @return Builder<ContactMessage>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [
            ContactStatus::New->value,
            ContactStatus::Read->value,
            ContactStatus::InProgress->value,
        ]);
    }
}
