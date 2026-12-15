<?php

namespace App\Http\Requests\Vendor;

use App\Models\PayoutAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A bank account (bank, name, number) or a GCash number for payouts. */
class PayoutAccountRequest extends FormRequest
{
    public const BANKS = ['BDO', 'BPI', 'Metrobank', 'Landbank', 'PNB', 'Security Bank', 'UnionBank', 'RCBC', 'China Bank', 'EastWest', 'Maya Bank', 'GoTyme'];

    public function authorize(): bool
    {
        return true; // routes use can:access-vendor; it's the user's own store
    }

    protected function prepareForValidation(): void
    {
        $number = preg_replace('/[\s\-().]/', '', (string) $this->input('account_number'));
        if ($this->input('type') === PayoutAccount::GCASH) {
            $number = preg_replace(['/^\+639/', '/^639(\d{9})$/', '/^9(\d{9})$/'], ['09', '09$1', '09$1'], $number);
        }

        $this->merge([
            'account_number' => $number,
            'account_name' => trim((string) $this->input('account_name')),
            'bank_name' => trim((string) $this->input('bank_name')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $gcash = $this->input('type') === PayoutAccount::GCASH;

        return [
            'type' => ['required', Rule::in([PayoutAccount::BANK, PayoutAccount::GCASH])],
            'bank_name' => [Rule::requiredIf(! $gcash), 'nullable', 'string', 'max:60'],
            'account_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', $gcash ? 'regex:/^09\d{9}$/' : 'regex:/^\d{8,16}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'type.*' => 'Choose a bank account or GCash.',
            'bank_name.required' => 'Enter your bank, like BDO or BPI.',
            'account_name.required' => 'Enter the name on the account, exactly as the bank or GCash has it.',
            'account_number.required' => $this->input('type') === PayoutAccount::GCASH
                ? 'Enter your GCash number.'
                : 'Enter your account number.',
            'account_number.regex' => $this->input('type') === PayoutAccount::GCASH
                ? 'Enter a GCash number like 0917 123 4567.'
                : 'Enter the account number as digits only, 8 to 16 of them.',
        ];
    }

    /** @return array<string, string|null> */
    public function account(): array
    {
        $data = $this->validated();

        return [
            'type' => $data['type'],
            'bank_name' => $data['type'] === PayoutAccount::BANK ? $data['bank_name'] : null,
            'account_name' => $data['account_name'],
            'account_number' => $data['account_number'],
        ];
    }
}
