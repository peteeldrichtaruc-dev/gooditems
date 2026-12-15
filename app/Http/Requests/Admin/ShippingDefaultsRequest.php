<?php

namespace App\Http\Requests\Admin;

use App\Support\Money;
use App\Support\ShippingDefaults;
use Illuminate\Foundation\Http\FormRequest;

class ShippingDefaultsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // routes use can:manage-platform
    }

    protected function prepareForValidation(): void
    {
        $clean = fn ($v) => is_string($v) ? str_replace([',', ' ', '₱'], '', trim($v)) : $v;
        $this->merge(['suggested' => $clean($this->input('suggested')), 'max' => $clean($this->input('max'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $ceiling = ShippingDefaults::CEILING_CENTS;

        return [
            'suggested' => ['nullable', 'string', 'regex:'.Money::PESOS_PATTERN, function (string $a, mixed $v, \Closure $fail) {
                if (preg_match(Money::PESOS_PATTERN, (string) $v) && preg_match(Money::PESOS_PATTERN, (string) $this->input('max'))
                    && Money::pesosToCentavos((string) $v) > Money::pesosToCentavos((string) $this->input('max'))) {
                    $fail('The suggested fee can’t be more than the maximum.');
                }
            }],
            'max' => ['required', 'string', 'regex:'.Money::PESOS_PATTERN, function (string $a, mixed $v, \Closure $fail) use ($ceiling) {
                if (preg_match(Money::PESOS_PATTERN, (string) $v) && Money::pesosToCentavos((string) $v) > $ceiling) {
                    $fail('Keep the maximum at '.Money::format($ceiling).' or less.');
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            'suggested.regex' => 'Enter the fee in pesos, like 120 or 120.50, or leave it blank.',
            'max.required' => 'Enter the most a store may charge, like 1000.',
            'max.regex' => 'Enter the maximum in pesos, like 1000.',
        ];
    }

    public function suggestedCents(): ?int
    {
        $v = $this->validated('suggested');

        return $v === null || $v === '' ? null : Money::pesosToCentavos((string) $v);
    }

    public function maxCents(): int
    {
        return Money::pesosToCentavos((string) $this->validated('max'));
    }
}
