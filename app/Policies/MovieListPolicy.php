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
    /** Anyone signed in can see a public list; a private list only by its owner. */
    public function view(?User $user, MovieList $list): bool
    {
        return $list->is_public || $this->owns($user, $list);
    }

    /** Only the owner can change the list. */
    public function update(User $user, MovieList $list): bool
    {
        return $this->owns($user, $list);
    }

    /** Only the owner can delete the list. */
    public function delete(User $user, MovieList $list): bool
    {
        return $this->owns($user, $list);
    }

    private function owns(?User $user, MovieList $list): bool
    {
        return $user !== null && $user->id === $list->user_id;
    }
}
