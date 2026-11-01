<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserConnectionsController extends Controller
{
    public function followers(Request $request, User $user): View
    {
        return $this->show($request, $user, 'followers');
    }

    public function following(Request $request, User $user): View
    {
        return $this->show($request, $user, 'following');
    }

    private function show(Request $request, User $user, string $kind): View
    {
        abort_if(
            ! $user->is_profile_public
                && ! $request->user()->is($user)
                && ! $request->user()->isAdmin(),
            403
        );

        $profileUser = $user;
        $users = $user->{$kind}()
            ->where('users.is_blocked', false)
            ->orderBy('users.name')
            ->orderBy('users.id')
            ->paginate(20);

        return view('users.connections', compact('profileUser', 'users', 'kind'));
    }
}
