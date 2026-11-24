<?php

namespace App\Http\Controllers;

use App\Services\FollowSuggestionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** «People to follow» page (S3-24): the member's top 10 suggestions. */
class FollowSuggestionController extends Controller
{
    public function __invoke(Request $request, FollowSuggestionService $suggestions): View
    {
        return view('users.suggestions', [
            'suggestions' => $suggestions->top($request->user()),
        ]);
    }
}
