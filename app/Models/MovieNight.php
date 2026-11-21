<?php

namespace App\Models;

use App\Observers\MovieNightObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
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
