<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarSyncEvent extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'movie_id', 'movie_night_id', 'provider', 'external_event_id', 'starts_at', 'sequence'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'sequence' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }

    public function movieNight(): BelongsTo
    {
        return $this->belongsTo(MovieNight::class);
    }
}
