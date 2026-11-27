<?php

namespace App\Services;

use App\Models\MovieList;
use App\Models\User;
use App\Notifications\ListCollaborationInvited;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** Who may be invited as an editor, and adding/removing editors (S3-36). */
class ListCollaborationService
{
    public const MAX_EDITORS = 10;

    /** People the list's owner follows or is followed by; never the owner, never a blocked account. */
    public function eligibleMembersQuery(MovieList $list): Builder
    {
        $ownerId = $list->user_id;

        $ids = DB::table('user_follows')->select('following_id as id')
            ->where('follower_id', $ownerId)
            ->union(
                DB::table('user_follows')->select('follower_id as id')
                    ->where('following_id', $ownerId)
            );

        return User::query()
            ->whereIn('users.id', $ids)
            ->where('users.id', '<>', $ownerId)
            ->where('users.is_blocked', false);
    }

    /** Eligible people who are not already editors, for the "Share" picker (UI-1). */
    public function eligibleEditors(MovieList $list, string $search = ''): Collection
    {
        $editorIds = DB::table('movie_list_collaborators')->select('user_id')->where('movie_list_id', $list->id);

        return $this->eligibleMembersQuery($list)
            ->whereNotIn('users.id', $editorIds)
            ->when($search !== '', fn (Builder $query) => $query->where('users.name', 'like', '%'.$search.'%'))
            ->orderBy('users.name')->orderBy('users.id')
            ->limit(50)->get(['users.id', 'users.name', 'users.avatar_path']);
    }

    /** Adds the given users as editors and notifies each one newly added (FR-1, FR-6). */
    public function addCollaborators(MovieList $list, array $userIds): void
    {
        $newIds = array_values(array_diff($userIds, $list->collaborators()->pluck('users.id')->all()));

        if ($newIds === []) {
            return;
        }

        $list->collaborators()->syncWithoutDetaching($newIds);
        $list->forgetEditorChecks();

        foreach (User::whereIn('id', $newIds)->get() as $editor) {
            $editor->notify(new ListCollaborationInvited($list));
        }
    }

    public function removeCollaborator(MovieList $list, User $editor): void
    {
        $list->collaborators()->detach($editor->id);
        $list->forgetEditorChecks();
    }
}
