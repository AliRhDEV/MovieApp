<?php

namespace App\Services\Ai\Tools;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/** The website's own validation rules and policies, for the member the action belongs to. */
trait ChecksLikeTheWebsite
{
    /** Runs the rules of a FormRequest; the first error becomes a friendly refusal. */
    private function check(array $data, array $rules, array $messages = []): array
    {
        $validator = Validator::make($data, $rules, $messages);

        if ($validator->fails()) {
            throw new ToolRejectedException((string) $validator->errors()->first());
        }

        return $validator->validated();
    }

    /** Runs a policy ability (ReviewPolicy, MovieNightPolicy) as this member. */
    private function allow(User $user, string $ability, mixed $model): void
    {
        $response = Gate::forUser($user)->inspect($ability, $model);

        if ($response->denied()) {
            throw new ToolRejectedException($response->message() ?: __('You are not allowed to do this.'));
        }
    }
}
