<?php

namespace App\Models;

use App\Observers\DiscussionMessageObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy([DiscussionMessageObserver::class])]
class DiscussionMessage extends Model
{
    use HasFactory;

    protected $fillable = ['discussion_room_id', 'body', 'is_hidden', 'hidden_by', 'hidden_at'];

    protected function casts(): array
    {
        return ['is_hidden' => 'boolean', 'hidden_at' => 'datetime'];
    }

    public function discussionRoom(): BelongsTo
    {
        return $this->belongsTo(DiscussionRoom::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by');
    }
}
