<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A comment under a review, or a reply to one (S4-01). Replies are one level deep (BR-1). */
class ReviewComment extends Model
{
    // review_id, user_id and the moderation columns are set by ReviewCommentService, never from a form.
    protected $fillable = ['body', 'parent_id'];

    protected function casts(): array
    {
        return [
            'edited_at' => 'datetime',
            'hidden_at' => 'datetime',
            'is_hidden' => 'boolean',
        ];
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function isReply(): bool
    {
        return $this->parent_id !== null;
    }

    /** The author's name: from the join in ReviewCommentService, or from the user relation. */
    public function authorName(): string
    {
        return (string) ($this->attributes['author_name'] ?? $this->user?->name);
    }
}
