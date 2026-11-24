<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ProposeCandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('propose', $this->route('night'));
    }

    public function rules(): array
    {
        return ['tmdb_id' => ['required', 'integer', 'min:1']];
    }
}
