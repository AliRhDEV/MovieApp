<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MovieNightParticipant extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'response', 'responded_at', 'invited_by'];

    protected function casts(): array
    {
        return ['responded_at' => 'datetime'];
    }

    public function movieNight(): BelongsTo
    {
        return $this->belongsTo(MovieNight::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function vote(): HasOne
    {
        return $this->hasOne(MovieNightVote::class);
    }
}
