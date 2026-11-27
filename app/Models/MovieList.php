<?php

namespace App\Models;

use App\Observers\MovieListObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy([MovieListObserver::class])]
class MovieList extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'is_public'];

    /** @var array<int, bool> hasEditor() answers, by user id */
    private array $editorChecks = [];

    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }

    /**
     * Only public lists: MovieList::public()->get().
     * Used by the "Public lists" page so private lists can never be listed.
     */
    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(MovieListItem::class);
    }

    public function movies(): BelongsToMany
    {
        return $this->belongsToMany(Movie::class, 'movie_list_items')->withPivot('added_by')->withTimestamps();
    }

    /** Editors this owner has shared the list with (S3-36). Never includes the owner (BR-1). */
    public function collaborators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'movie_list_collaborators')->withTimestamps();
    }

    /** Owner or editor: both may add/remove movies (S3-36 FR-3). */
    public function isEditableBy(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->id === $this->user_id || $this->hasEditor($user);
    }

    /**
     * Is this user one of the list's editors? The list page checks it for every movie row,
     * so the answer is kept on this object and the database is asked once per user.
     */
    public function hasEditor(User $user): bool
    {
        return $this->editorChecks[$user->id] ??= $this->collaborators()->whereKey($user->id)->exists();
    }

    /** Call after editors are added or removed, so the next check reads the database again. */
    public function forgetEditorChecks(): void
    {
        $this->editorChecks = [];
    }
}
