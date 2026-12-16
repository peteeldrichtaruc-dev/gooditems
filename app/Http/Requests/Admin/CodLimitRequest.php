<?php

namespace App\Http\Requests\Admin;

use App\Support\CodLimit;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

class CodLimitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // routes use can:manage-platform
    }

    protected function prepareForValidation(): void
    {
        $limit = $this->input('limit');
        $this->merge(['limit' => is_string($limit) ? str_replace([',', ' ', '₱'], '', trim($limit)) : $limit]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'limit' => ['required', 'string', 'regex:'.Money::PESOS_PATTERN, function (string $a, mixed $v, \Closure $fail) {
                if (! preg_match(Money::PESOS_PATTERN, (string) $v)) {
                    return;
                }
                $cents = Money::pesosToCentavos((string) $v);
                if ($cents < 10000) {
                    $fail('Set it to at least ₱100.');
                } elseif ($cents > CodLimit::CEILING_CENTS) {
                    $fail('Keep it at '.Money::format(CodLimit::CEILING_CENTS).' or less.');
                }
            }],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'limit.required' => 'Enter the most a store may owe, like 2,000.',
            'limit.regex' => 'Enter an amount in pesos, like 2,000.',
        ];
    }

    public function cents(): int
    {
        return Money::pesosToCentavos((string) $this->validated('limit'));
    }
}
