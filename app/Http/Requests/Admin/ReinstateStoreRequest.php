<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReinstateStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('reinstate', $this->route('store'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['note' => ['nullable', 'string', 'max:1000']];
    }

    public function messages(): array
    {
        return ['note.max' => 'Keep the note to 1,000 characters or fewer.'];
    }
}
