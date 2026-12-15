<?php

namespace App\Http\Requests\Account;

use App\Models\Review;
use App\Rules\Turnstile;
use Illuminate\Foundation\Http\FormRequest;

class ReviewRequest extends FormRequest
{
    /** Who may rate is checked by ReviewPolicy in the controller. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['nullable', 'string', 'max:'.Review::BODY_MAX],
            'turnstile_token' => [new Turnstile($this->ip())],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => 'Choose from 1 to 5 stars.',
            'rating.integer' => 'Choose from 1 to 5 stars.',
            'rating.between' => 'Choose from 1 to 5 stars.',
            'body.max' => 'Keep it under '.number_format(Review::BODY_MAX).' characters. Shorten it a little and try again.',
        ];
    }
}
