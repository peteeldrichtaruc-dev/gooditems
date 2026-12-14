<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Adding to or changing a basket line: just a quantity (the product is in the
 * URL or found by slug in the controller). Stock is checked in the controller,
 * against the product as it is now.
 */
class BasketItemRequest extends FormRequest
{
    public const MAX_QUANTITY = 999;

    public function authorize(): bool
    {
        return true; // ProductPolicy::addToBasket, in the controller.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'quantity.required' => 'Choose how many you want.',
            'quantity.integer' => 'Enter a whole number, like 2.',
            'quantity.min' => 'Choose at least 1. To take it out, use Remove.',
            'quantity.max' => 'That’s more than any stall has. Choose a smaller number.',
        ];
    }

    public function quantity(): int
    {
        return (int) $this->validated('quantity');
    }
}
