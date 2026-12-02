<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'conversation_id',
        'user_id',
        'reply_to_id',
        'forwarded_from_id',
        'body',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'attachment_size',
        'is_pinned',
        'edited_at',
        'delivered_at',
        'scheduled_at',
        'is_published',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'edited_at' => 'datetime',
            'delivered_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_pinned' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /**
     * Parent conversation.
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Author of the message.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Optional parent message this message replies to.
     */
    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'reply_to_id');
    }

    public function forwardedFrom(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'forwarded_from_id');
    }

    public function starredBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'starred_messages')->withTimestamps();
    }

    /**
     * Emoji reactions on this message.
     */
    public function reactions(): HasMany
    {
        return $this->hasMany(MessageReaction::class);
    }

    public function isImageAttachment(): bool
    {
        return $this->attachment_mime !== null && str_starts_with($this->attachment_mime, 'image/');
    }

    public function isAudioAttachment(): bool
    {
        return $this->attachment_mime !== null && str_starts_with($this->attachment_mime, 'audio/');
    }

    public function isVideoAttachment(): bool
    {
        return $this->attachment_mime !== null && str_starts_with($this->attachment_mime, 'video/');
    }

    public function attachmentUrl(): ?string
    {
        return $this->attachment_path ? Storage::disk('public')->url($this->attachment_path) : null;
    }
}
