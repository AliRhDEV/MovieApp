<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

/** GET /api/v1/me: the member the token belongs to (S4-06 FR-3). */
class MeController extends Controller
{
    public function __invoke(Request $request): UserResource
    {
        return (new UserResource($request->user()))->additional([
            'meta' => ['tokenAbilities' => $request->user()->currentAccessToken()?->abilities ?? []],
        ]);
    }
}
