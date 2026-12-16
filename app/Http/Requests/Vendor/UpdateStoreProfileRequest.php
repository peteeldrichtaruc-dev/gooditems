<?php

namespace App\Http\Requests\Vendor;

use App\Http\Requests\Storefront\StoreApplicationRequest;
use App\Support\Money;
use App\Support\ShippingDefaults;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * The seller's own store profile, edited from the dashboard once approved.
 * The web address is fixed after approval (links to it are already out there).
 */
class UpdateStoreProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $store = $this->user()->store;

        return $store !== null && $this->user()->can('update', $store);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'contact_phone' => is_string($this->contact_phone)
                ? preg_replace('/[\s\-().]/', '', $this->contact_phone)
                : $this->contact_phone,
            'shipping_fee' => is_string($this->shipping_fee)
                ? str_replace([',', ' ', '₱'], '', trim($this->shipping_fee))
                : $this->shipping_fee,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...Arr::except(StoreApplicationRequest::detailRules($this->user()->store?->id), ['slug']),
            // Left out, the store keeps its current setting.
            'accepts_cod' => ['sometimes', 'boolean'],
            // Flat fee per order from this store, in pesos (stored as centavos), up to the platform maximum.
            // Optional until first set (it's a checklist step); once set it can't be blanked.
            'shipping_fee' => [Rule::requiredIf($this->user()->store?->shipping_fee_cents !== null), 'nullable', 'string', 'regex:'.Money::PESOS_PATTERN, function (string $attribute, mixed $value, \Closure $fail) {
                $max = ShippingDefaults::maxCents();
                if (preg_match(Money::PESOS_PATTERN, (string) $value) && Money::pesosToCentavos((string) $value) > $max) {
                    $fail('Keep the shipping fee at '.Money::format($max).' or less. Write to us if your items need more.');
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            ...StoreApplicationRequest::detailMessages(),
            'shipping_fee.required' => 'Set your shipping fee. Enter 0 if shipping is free.',
            'shipping_fee.regex' => 'Enter the fee in pesos, like 120 or 120.50.',
        ];
    }

    public function shippingFeeCentavos(): ?int
    {
        $fee = $this->validated('shipping_fee');

        return $fee === null ? null : Money::pesosToCentavos((string) $fee);
    }
}
