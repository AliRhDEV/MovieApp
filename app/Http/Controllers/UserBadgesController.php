<?php

namespace App\Http\Controllers;

use App\Models\Badge;
use App\Models\User;
use App\Services\BadgeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserBadgesController extends Controller
{
    public function show(Request $request, User $user, BadgeService $badges): View
    {
        $isOwner = $request->user()->is($user);
        $canSeeEverything = $isOwner || $request->user()->isAdmin();
        abort_unless(
            $canSeeEverything || ($user->is_profile_public && $user->show_activity),
            403
        );

        $earned = $user->badges()->get()->keyBy('key');
        $catalogue = Badge::query()->orderBy('id')->get();
        $progress = [];
        if ($isOwner) {
            foreach ($catalogue as $badge) {
                $progress[$badge->key] = $badges->progress($user, $badge->key);
            }
        }

        return view('users.badges', [
            'profileUser' => $user,
            'catalogue' => $catalogue,
            'earned' => $earned,
            'progress' => $progress,
            'isOwner' => $isOwner,
        ]);
    }
}
