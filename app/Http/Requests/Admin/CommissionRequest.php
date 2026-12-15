<?php

namespace App\Http\Requests\Admin;

use App\Support\Commission;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A commission rate in percent ("10", "7.5"), for the platform or one store.
 * For a store, blank means "use the platform rate".
 */
class CommissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // routes use can:manage-platform
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['commission' => trim(str_replace('%', '', (string) $this->input('commission')))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'commission' => [
                $this->routeIs('admin.stores.commission') ? 'nullable' : 'required',
                'regex:/^\d{1,2}(\.\d{1,2})?$/',
                'numeric', 'min:0', 'max:'.(Commission::MAX_BPS / 100),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $max = Commission::MAX_BPS / 100;

        return [
            'commission.required' => 'Enter the commission, like 10.',
            'commission.regex' => "Enter a percent from 0 to {$max}, with up to two decimals, like 7.5.",
            'commission.numeric' => "Enter a percent from 0 to {$max}, with up to two decimals, like 7.5.",
            'commission.min' => "Enter a percent from 0 to {$max}.",
            'commission.max' => "That’s more than {$max}%. Enter a percent from 0 to {$max}.",
        ];
    }

    public function bps(): ?int
    {
        return Commission::bpsFromPercent($this->validated('commission'));
    }
}
