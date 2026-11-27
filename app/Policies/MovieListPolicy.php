<?php

namespace App\Policies;

use App\Models\MovieList;
use App\Models\User;

/**
 * Who can do what with a movie list.
 * Laravel finds this policy automatically because it is named after the MovieList model.
 */
class MovieListPolicy
{
    /** Anyone signed in can see a public list; a private list only by its owner or an editor (S3-36 BR-2). */
    public function view(?User $user, MovieList $list): bool
    {
        return $list->is_public || $list->isEditableBy($user);
    }

    /** Owner or editor can add/remove movies (S3-36 FR-3). */
    public function update(User $user, MovieList $list): bool
    {
        return $list->isEditableBy($user);
    }

    /** Rename, change visibility, delete, or manage editors: owner only (S3-36 FR-3). */
    public function manage(User $user, MovieList $list): bool
    {
        return $this->owns($user, $list);
    }

    /** Only the owner can delete the list. */
    public function delete(User $user, MovieList $list): bool
    {
        return $this->owns($user, $list);
    }

    /** An editor may remove themselves (S3-36 FR-2). */
    public function leave(User $user, MovieList $list): bool
    {
        return $list->collaborators()->whereKey($user->id)->exists();
    }

    private function owns(?User $user, MovieList $list): bool
    {
        return $user !== null && $user->id === $list->user_id;
    }
}
