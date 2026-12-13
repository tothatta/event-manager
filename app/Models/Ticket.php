<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 *
 */
#[Fillable(['user_id', 'assigned_id', 'status'])]
class Ticket extends Model
{
    /**
     * @var list<string>
     */
    protected $appends = [
        'last_message_preview',
        'unread_messages_count',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assigned(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_id');
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * @return HasOne<Message, $this>
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }
    /**
     * @return Attribute<string|null, never>
     */
    protected function lastMessagePreview(): Attribute
    {
        return Attribute::get(function (): ?string {
            $message = $this->relationLoaded('latestMessage')
                ? $this->latestMessage
                : $this->latestMessage()->first();

            if (! $message) {
                return null;
            }

            return Str::limit($message->body, 30, '...');
        });
    }

    /**
     * @return Attribute<int, never>
     */
    protected function unreadMessagesCount(): Attribute
    {
        return Attribute::get(function (mixed $value): int {
            if ($value !== null) {
                return (int) $value;
            }

            return $this->messages()->where('read', false)
                ->where('sender_id', '!=', $this->user->id)->count();
        });
    }
}
