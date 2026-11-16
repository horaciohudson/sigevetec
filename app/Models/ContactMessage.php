<?php

namespace App\Models;

use App\Enums\ContactStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $company
 * @property string|null $service_interest
 * @property string|null $budget
 * @property string $message
 * @property ContactStatus $status
 * @property \Illuminate\Support\Carbon|null $replied_at
 */
#[Fillable(['name', 'email', 'phone', 'company', 'service_interest', 'budget', 'message', 'status', 'replied_at'])]
class ContactMessage extends Model
{
    /** @use HasFactory<\Database\Factories\ContactMessageFactory> */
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
     * Limit the query to messages that still need a reply.
     *
     * @param  Builder<ContactMessage>  $query
     * @return Builder<ContactMessage>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [ContactStatus::New->value, ContactStatus::Read->value]);
    }

    /**
     * Mark a new message as read.
     */
    public function markAsRead(): void
    {
        if ($this->status === ContactStatus::New) {
            $this->update(['status' => ContactStatus::Read]);
        }
    }
}
