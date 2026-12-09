<?php

namespace App\Models;

use App\Enums\ContactMessageReplyStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $contact_message_id
 * @property int|null $user_id
 * @property string $recipient
 * @property string $subject
 * @property string $body
 * @property ContactMessageReplyStatus $status
 * @property Carbon|null $sent_at
 * @property string|null $error_message
 */
#[Fillable([
    'contact_message_id',
    'user_id',
    'recipient',
    'subject',
    'body',
    'status',
    'sent_at',
    'error_message',
])]
class ContactMessageReply extends Model
{
    protected function casts(): array
    {
        return [
            'status' => ContactMessageReplyStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ContactMessage, $this>
     */
    public function contactMessage(): BelongsTo
    {
        return $this->belongsTo(ContactMessage::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
