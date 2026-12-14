<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UnpublishProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('unpublish', $this->route('product'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:20', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Tell the seller why, so they can fix it and publish again.',
            'reason.min' => 'Say a little more, at least 20 characters, so the seller knows what to change.',
            'reason.max' => 'Keep the reason to 1,000 characters or fewer.',
        ];
    }
}
