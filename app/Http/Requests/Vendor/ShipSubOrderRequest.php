<?php

namespace App\Http\Requests\Vendor;

use Illuminate\Foundation\Http\FormRequest;

/** Courier and tracking number, when a parcel ships or to correct them. */
class ShipSubOrderRequest extends FormRequest
{
    /** Suggestions only; sellers can type any courier. */
    public const COURIERS = ['J&T Express', 'LBC', 'Ninja Van', 'Flash Express', '2GO', 'Lalamove'];

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('subOrder'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'courier' => preg_replace('/\s+/', ' ', trim((string) $this->input('courier'))),
            'tracking_number' => strtoupper(preg_replace('/\s+/', '', (string) $this->input('tracking_number'))),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'courier' => ['required', 'string', 'max:60'],
            'tracking_number' => ['required', 'string', 'min:6', 'max:40', 'regex:/^[A-Z0-9-]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'courier.required' => 'Enter the courier, so the shopper knows who’s bringing it.',
            'courier.max' => 'Keep the courier’s name to 60 characters or fewer.',
            'tracking_number.required' => 'Enter the tracking number from the courier’s receipt.',
            'tracking_number.min' => 'That tracking number looks short. Check the courier’s receipt.',
            'tracking_number.max' => 'That tracking number looks too long. Check the courier’s receipt.',
            'tracking_number.regex' => 'Use only the letters, numbers and dashes on the receipt.',
        ];
    }
}
