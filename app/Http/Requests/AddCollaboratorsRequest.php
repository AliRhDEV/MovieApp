<?php

namespace App\Http\Requests;

use App\Models\MovieList;
use App\Services\ListCollaborationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class AddCollaboratorsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage', $this->route('list'));
    }

    public function rules(): array
    {
        return [
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var MovieList $list */
            $list = $this->route('list');
            $ids = $this->input('user_ids');

            $eligibleCount = app(ListCollaborationService::class)
                ->eligibleMembersQuery($list)
                ->whereIn('users.id', $ids)
                ->count();

            if ($eligibleCount !== count($ids)) {
                $validator->errors()->add('user_ids', __('You can only add people you follow or who follow you.'));

                return;
            }

            $alreadyEditors = $list->collaborators()->whereIn('user_id', $ids)->count();
            $newCount = count($ids) - $alreadyEditors;

            if ($list->collaborators()->count() + $newCount > ListCollaborationService::MAX_EDITORS) {
                $validator->errors()->add('user_ids', __('A list can have at most :max editors.', ['max' => ListCollaborationService::MAX_EDITORS]));
            }
        });
    }
}
