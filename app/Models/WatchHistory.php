<?php

namespace App\Models;

use App\Observers\WatchHistoryObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy([WatchHistoryObserver::class])]
class WatchHistory extends Model
{
    use HasFactory;

    protected $table = 'watch_history';

    // Create entries through $user->watchHistory() so user_id comes from that user.
    protected $fillable = ['movie_id', 'watched_at'];

    protected function casts(): array
    {
        return ['watched_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }
}
