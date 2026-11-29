<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ListResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** GET /api/v1/me/lists: the lists the member owns, newest first (S4-06 FR-3). */
class ListController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        return ListResource::collection(
            $request->user()->movieLists()->withCount('movies')->latest()->latest('id')->paginate(15)
        );
    }
}
