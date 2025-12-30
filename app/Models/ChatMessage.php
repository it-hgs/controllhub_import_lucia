<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatMessage extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'chat_group_id',
        'user_id',
        'reply_to_id',
        'message',
        'type',
        'file_path',
        'file_name',
        'file_size',
        'is_forwarded',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    /**
     * Get the group this message belongs to.
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(ChatGroup::class, 'chat_group_id');
    }

    /**
     * Get the user who sent this message.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the message this is replying to.
     */
    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'reply_to_id');
    }

    /**
     * Get replies to this message.
     */
    public function replies(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'reply_to_id');
    }

    /**
     * Get the read receipts for this message.
     */
    public function reads(): HasMany
    {
        return $this->hasMany(MessageRead::class, 'chat_message_id');
    }

    /**
     * Mark this message as read by a user.
     */
    public function markAsReadBy(User $user): void
    {
        if (!$this->isReadBy($user) && $this->user_id !== $user->id) {
            $this->reads()->create([
                'user_id' => $user->id,
                'read_at' => now(),
            ]);
        }
    }

    /**
     * Check if this message has been read by a user.
     */
    public function isReadBy(User $user): bool
    {
        return $this->reads()->where('user_id', $user->id)->exists();
    }

    /**
     * Get the file URL if this is a file message.
     */
    public function getFileUrlAttribute(): ?string
    {
        if ($this->file_path) {
            return asset('storage/' . $this->file_path);
        }
        return null;
    }

    /**
     * Check if this is an image message.
     */
    public function isImage(): bool
    {
        return $this->type === 'image';
    }

    /**
     * Check if this is a PDF message.
     */
    public function isPdf(): bool
    {
        return $this->type === 'pdf';
    }
}
