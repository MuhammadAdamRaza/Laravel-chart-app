<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'is_group',
        'is_broadcast',
        'created_by',
        'disappearing_after_seconds',
        'invite_token',
    ];

    protected function casts(): array
    {
        return [
            'is_group' => 'boolean',
            'is_broadcast' => 'boolean',
        ];
    }

    /**
     * Users participating in this conversation.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['last_read_at', 'is_pinned', 'is_muted', 'is_archived'])
            ->withTimestamps();
    }

    /**
     * Pinned messages in this conversation.
     */
    public function pinnedMessages(): HasMany
    {
        return $this->hasMany(Message::class)->where('is_pinned', true)->latest('id');
    }

    /**
     * All messages in this conversation ordered oldest-first.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)
            ->where('is_published', true)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderBy('id');
    }

    public function polls(): HasMany
    {
        return $this->hasMany(Poll::class)->latest('id');
    }

    /**
     * Most recent message for sidebar preview.
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /**
     * Human-readable conversation title from a given participant's perspective.
     */
    public function displayNameFor(User $viewer): string
    {
        if ($this->is_group && $this->name) {
            return $this->name;
        }

        $other = $this->users->firstWhere('id', '!=', $viewer->id);

        return $other?->name ?? $this->name ?? 'Direct Chat';
    }

    /**
     * Count unread messages from other participants for the given viewer.
     */
    public function unreadCountFor(User $viewer): int
    {
        $lastReadAt = $this->pivot?->last_read_at;

        return $this->messages()
            ->where('user_id', '!=', $viewer->id)
            ->when($lastReadAt, fn ($q) => $q->where('created_at', '>', $lastReadAt))
            ->count();
    }
}
