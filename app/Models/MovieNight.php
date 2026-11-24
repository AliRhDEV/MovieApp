<?php

namespace App\Models;

use App\Observers\MovieNightObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use App\Support\MovieNightStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy([MovieNightObserver::class])]
class MovieNight extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'starts_at', 'location', 'meeting_url', 'selected_movie_id', 'status', 'cancelled_at', 'voting_closes_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'cancelled_at' => 'datetime', 'voting_closes_at' => 'datetime'];
    }

    /** Not cancelled and not started yet (S3-02). */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>', now())
            ->where('status', '<>', MovieNightStatus::CANCELLED);
    }

    /** Already started or cancelled (S3-02 "Past" tab). */
    public function scopePast(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query->where('starts_at', '<=', now())
            ->orWhere('status', MovieNightStatus::CANCELLED));
    }

    /** Nights a member may see: the ones they host or take part in. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(fn (Builder $query) => $query->where('host_user_id', $user->id)
            ->orWhereHas('participants', fn (Builder $participants) => $participants->where('user_id', $user->id)));
    }

    public function isCancelled(): bool
    {
        return $this->status === MovieNightStatus::CANCELLED;
    }

    public function hasStarted(): bool
    {
        return $this->starts_at->isPast();
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_user_id');
    }

    public function selectedMovie(): BelongsTo
    {
        return $this->belongsTo(Movie::class, 'selected_movie_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(MovieNightParticipant::class);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(MovieNightCandidate::class);
    }

    public function calendarSyncEvents(): HasMany
    {
        return $this->hasMany(CalendarSyncEvent::class);
    }
}
