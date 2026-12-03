<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One call to the AI provider: who, what, how long and how it went (S4-21 FR-8). */
class AiRequest extends Model
{
    public const STATUS_OK = 'ok';

    public const STATUS_INVALID_OUTPUT = 'invalid_output';

    public const STATUS_PROVIDER_ERROR = 'provider_error';

    public const STATUS_LIMITED = 'limited';

    /** Confirmed actions (final defense): logged here so the daily action limit can count them. */
    public const ACTION_TYPES = ['action_add_to_watchlist', 'action_rate_movie', 'action_create_movie_night'];

    protected $fillable = ['user_id', 'type', 'input_tokens', 'output_tokens', 'duration_ms', 'status'];

    protected function casts(): array
    {
        return [
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'duration_ms' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Calls made today (the limits reset at midnight, app time). */
    public function scopeToday(Builder $query): void
    {
        $query->where('created_at', '>=', now()->startOfDay());
    }
}
