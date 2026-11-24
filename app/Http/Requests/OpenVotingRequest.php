<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class OpenVotingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manageVoting', $this->route('night'));
    }

    public function rules(): array
    {
        return [
            'voting_closes_at' => ['nullable', 'date', 'after:now',
                'before:'.$this->route('night')->starts_at->toDateTimeString()],
        ];
    }
}
