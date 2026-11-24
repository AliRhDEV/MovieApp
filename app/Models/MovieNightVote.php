<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovieNightVote extends Model
{
    use HasFactory;

    protected $fillable = ['movie_night_participant_id', 'movie_night_candidate_id'];

    public function participant(): BelongsTo
    {
        return $this->belongsTo(MovieNightParticipant::class, 'movie_night_participant_id');
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(MovieNightCandidate::class, 'movie_night_candidate_id');
    }
}
