<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiscussionRoom extends Model
{
    use HasFactory;

    protected $fillable = ['movie_id', 'name', 'is_public', 'last_message_at'];

    /** @var array<int, bool> hasMember() answers, by user id */
    private array $memberChecks = [];

    protected function casts(): array
    {
        return ['is_public' => 'boolean', 'closed_at' => 'datetime', 'last_message_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(DiscussionMessage::class);
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'discussion_room_members')->withTimestamps();
    }

    /**
     * Is this user a member of the room? The room page asks several times (view, post, leave),
     * so the answer is kept on this object and the database is asked once per user.
     */
    public function hasMember(User $user): bool
    {
        return $this->memberChecks[$user->id] ??= $this->members()->whereKey($user->id)->exists();
    }

    /** Call after members are added or removed, so the next check reads the database again. */
    public function forgetMemberChecks(): void
    {
        $this->memberChecks = [];
    }
}
