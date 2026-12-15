<?php

namespace App\Http\Requests\Storefront;

use App\Enums\PaymentMethod;
use App\Rules\Turnstile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the address is authorized in the controller (AddressPolicy::use)
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'turnstile_token' => [new Turnstile($this->ip())],
            'address_id' => ['required', 'integer', 'exists:addresses,id'],
            'fingerprint' => ['required', 'string', 'size:64'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'address_id.required' => 'Choose where we should deliver.',
            'address_id.exists' => 'That address was deleted. Choose another one.',
            'fingerprint.*' => 'Your order changed. Check it again, then place it.',
            'payment_method.*' => 'Choose how you’ll pay.',
        ];
    }
}
