<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovieListItem extends Model
{
    use HasFactory;

    protected $fillable = ['movie_id', 'added_by'];

    public function movieList(): BelongsTo
    {
        return $this->belongsTo(MovieList::class);
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }

    /** Who added this movie to the list (S3-36 FR-4); null once that account is gone (BR-3). */
    public function adder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}
