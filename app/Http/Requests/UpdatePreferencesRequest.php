<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates saving favourite genres (S3-16). The route is already inside the auth group. */
class UpdatePreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'genres' => ['array', 'max:8'],
            'genres.*' => ['integer', Rule::in(array_keys(config('movies.genres')))],
        ];
    }
}
