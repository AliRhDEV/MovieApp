<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddCollaboratorsRequest;
use App\Models\MovieList;
use App\Models\User;
use App\Services\ListCollaborationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Sharing a list with editors (S3-36). */
class ListCollaboratorController extends Controller
{
    public function __construct(private ListCollaborationService $collaboration) {}

    public function store(AddCollaboratorsRequest $request, MovieList $list): RedirectResponse
    {
        $this->collaboration->addCollaborators($list, $request->validated('user_ids'));

        return redirect()->route('lists.show', $list)->with('status', __('Editors updated.'));
    }

    public function destroy(MovieList $list, User $user): RedirectResponse
    {
        Gate::authorize('manage', $list);

        $this->collaboration->removeCollaborator($list, $user);

        return redirect()->route('lists.show', $list)
            ->with('status', __(':name is no longer an editor.', ['name' => $user->name]));
    }

    public function leave(Request $request, MovieList $list): RedirectResponse
    {
        Gate::authorize('leave', $list);

        $this->collaboration->removeCollaborator($list, $request->user());

        return redirect()->route('lists.index')
            ->with('status', __('You left ":title".', ['title' => $list->title]));
    }
}
