<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class HideReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('hide', $this->route('review'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:10', 'max:500']];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Say why. The shopper who wrote it sees your reason.',
            'reason.min' => 'Say a little more, at least 10 characters, so the shopper understands.',
            'reason.max' => 'Keep the reason to 500 characters or fewer.',
        ];
    }
}
