<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VoidSettlementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('void', $this->route('settlement'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['reason' => trim((string) $this->input('reason'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:10', 'max:500']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.required' => 'Say why this settlement doesn’t count. The seller reads it.',
            'reason.min' => 'Say a little more, so the seller understands.',
            'reason.max' => 'Keep the reason to 500 characters.',
        ];
    }
}
