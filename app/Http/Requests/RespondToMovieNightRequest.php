<?php

namespace App\Http\Requests;

use App\Support\ParticipantResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RespondToMovieNightRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('respond', $this->route('night'));
    }

    public function rules(): array
    {
        return [
            'response' => ['required', Rule::in([
                ParticipantResponse::ACCEPTED,
                ParticipantResponse::MAYBE,
                ParticipantResponse::DECLINED,
            ])],
        ];
    }
}
