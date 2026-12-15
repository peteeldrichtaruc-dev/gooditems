<?php

namespace App\Http\Requests\Vendor;

use App\Models\Payout;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

/** A seller asks for a payout: an amount in pesos. The rules about the balance live in RequestPayout. */
class PayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Payout::class);
    }

    protected function prepareForValidation(): void
    {
        $amount = $this->input('amount');
        $this->merge(['amount' => is_string($amount) ? str_replace([',', ' ', '₱'], '', trim($amount)) : $amount]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['amount' => ['required', 'string', 'regex:'.Money::PESOS_PATTERN]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.required' => 'Enter how much to pay out, like 1,500.',
            'amount.regex' => 'Enter an amount in pesos, like 1,500 or 1,500.50.',
        ];
    }

    public function cents(): int
    {
        return Money::pesosToCentavos((string) $this->validated('amount'));
    }
}
