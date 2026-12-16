<?php

namespace App\Http\Requests\Admin;

use App\Models\Settlement;
use App\Support\AdminMetrics;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordSettlementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Settlement::class);
    }

    protected function prepareForValidation(): void
    {
        $amount = $this->input('amount');
        $this->merge([
            'amount' => is_string($amount) ? str_replace([',', ' ', '₱'], '', trim($amount)) : $amount,
            'reference' => trim((string) $this->input('reference')),
            'note' => trim((string) $this->input('note')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        // Staff pick the date in Manila time; the app clock runs in UTC, which is
        // still "yesterday" there until 8am.
        $today = now(AdminMetrics::TZ);

        return [
            'amount' => ['required', 'string', 'regex:'.Money::PESOS_PATTERN, 'not_regex:/^0+(\.0+)?$/'],
            'method' => ['required', Rule::in(array_keys(Settlement::METHODS))],
            'reference' => ['required', 'string', 'max:60'],
            'received_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today->toDateString(), 'after_or_equal:'.$today->copy()->subYear()->toDateString()],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.required' => 'Enter the amount received, like 1,500.',
            'amount.regex' => 'Enter an amount in pesos, like 1,500 or 1,500.50.',
            'amount.not_regex' => 'Enter an amount above ₱0.',
            'method.*' => 'Choose GCash or bank transfer.',
            'reference.required' => 'Enter the reference number from the receipt.',
            'reference.max' => 'Keep the reference to 60 characters.',
            'received_on.required' => 'Enter the date the money arrived.',
            'received_on.date_format' => 'Enter the date the money arrived.',
            'received_on.before_or_equal' => 'The date can’t be in the future.',
            'received_on.after_or_equal' => 'That’s more than a year ago. Check the date.',
            'note.max' => 'Keep the note to 500 characters.',
        ];
    }

    /** @return array{amount_cents: int, method: string, reference: string, received_on: string, note: ?string} */
    public function settlement(): array
    {
        $data = $this->validated();

        return [
            'amount_cents' => Money::pesosToCentavos((string) $data['amount']),
            'method' => $data['method'],
            'reference' => $data['reference'],
            'received_on' => $data['received_on'],
            'note' => ($data['note'] ?? '') === '' ? null : $data['note'],
        ];
    }
}
