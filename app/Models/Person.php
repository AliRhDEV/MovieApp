<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Person extends Model
{
    use HasFactory;

    protected $table = 'people';

    protected $fillable = ['tmdb_id', 'name', 'profile_path'];

    public function credits(): HasMany
    {
        return $this->hasMany(MovieCredit::class);
    }

    public function movies(): BelongsToMany
    {
        return $this->belongsToMany(Movie::class, 'movie_credits')
            ->withPivot(['id', 'credit_type', 'character_name', 'cast_order', 'tmdb_credit_id'])
            ->withTimestamps();
    }

    public function preferredByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_person_preferences');
    }
}
