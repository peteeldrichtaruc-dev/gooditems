<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Where stores send what they owe. Each way is optional, but a way that's started must be complete. */
class SettlementDetailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-platform');
    }

    protected function prepareForValidation(): void
    {
        $gcash = preg_replace('/[\s\-().]/', '', (string) $this->input('gcash_number'));
        $gcash = preg_replace(['/^\+639/', '/^639(\d{9})$/', '/^9(\d{9})$/'], ['09', '09$1', '09$1'], $gcash);

        $this->merge([
            'gcash_number' => $gcash,
            'gcash_name' => trim((string) $this->input('gcash_name')),
            'bank_name' => trim((string) $this->input('bank_name')),
            'bank_account_name' => trim((string) $this->input('bank_account_name')),
            'bank_account_number' => preg_replace('/[\s\-]/', '', (string) $this->input('bank_account_number')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'gcash_number' => ['nullable', 'required_with:gcash_name', 'regex:/^09\d{9}$/'],
            'gcash_name' => ['nullable', 'required_with:gcash_number', 'string', 'max:100'],
            'bank_name' => ['nullable', 'required_with:bank_account_name,bank_account_number', 'string', 'max:60'],
            'bank_account_name' => ['nullable', 'required_with:bank_name,bank_account_number', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'required_with:bank_name,bank_account_name', 'regex:/^\d{8,16}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'gcash_number.required_with' => 'Enter the GCash number, or clear the name too.',
            'gcash_number.regex' => 'Enter a GCash number like 0917 123 4567.',
            'gcash_name.required_with' => 'Enter the name on the GCash account.',
            'bank_name.required_with' => 'Enter the bank, like BDO or BPI.',
            'bank_account_name.required_with' => 'Enter the name on the bank account.',
            'bank_account_number.required_with' => 'Enter the account number.',
            'bank_account_number.regex' => 'Enter the account number as digits only, 8 to 16 of them.',
        ];
    }

    /** @return array<string, string> */
    public function details(): array
    {
        return array_map(fn ($v) => (string) $v, $this->validated());
    }
}
