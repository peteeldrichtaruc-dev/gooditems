<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SuspendStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('suspend', $this->route('store'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:20', 'max:1000']];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Tell the seller why. They read it in an email.',
            'reason.min' => 'Say a little more, at least 20 characters, so the seller knows what happened.',
            'reason.max' => 'Keep the reason to 1,000 characters or fewer.',
        ];
    }
}
