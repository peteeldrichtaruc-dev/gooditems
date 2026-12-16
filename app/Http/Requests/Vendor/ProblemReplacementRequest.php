<?php

namespace App\Http\Requests\Vendor;

/** A replacement parcel: the same courier and tracking rules as shipping an order. */
class ProblemReplacementRequest extends ShipSubOrderRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('respond', $this->route('problem'));
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['note' => trim((string) $this->input('note')) ?: null]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...parent::rules(), 'note' => ['nullable', 'string', 'max:1000']];
    }
}
