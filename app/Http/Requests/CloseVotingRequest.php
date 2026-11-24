<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CloseVotingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manageVoting', $this->route('night'));
    }

    public function rules(): array
    {
        return [
            'winner_candidate_id' => ['nullable', 'integer',
                Rule::exists('movie_night_candidates', 'id')
                    ->where('movie_night_id', $this->route('night')->id)],
        ];
    }
}
