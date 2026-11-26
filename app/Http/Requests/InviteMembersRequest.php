<?php

namespace App\Http\Requests;

use App\Services\MovieNightService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class InviteMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('invite', $this->route('night'));
    }

    public function rules(): array
    {
        return [
            'user_ids' => ['required', 'array', 'min:1', 'max:20'],
            'user_ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $ids = $this->input('user_ids');
            $eligibleCount = app(MovieNightService::class)->eligibleMembersQuery($this->user())
                ->whereIn('users.id', $ids)
                ->count();

            if ($eligibleCount !== count($ids)) {
                $validator->errors()->add('user_ids', __('You can only invite people you follow or who follow you.'));
            }
        });
    }
}
