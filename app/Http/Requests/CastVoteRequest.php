<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CastVoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('vote', $this->route('night'));
    }

    public function rules(): array
    {
        return [
            'candidate_id' => ['required', 'integer', Rule::exists('movie_night_candidates', 'id')
                ->where('movie_night_id', $this->route('night')->id)],
        ];
    }
}
