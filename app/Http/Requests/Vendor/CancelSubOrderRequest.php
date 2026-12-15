<?php

namespace App\Http\Requests\Vendor;

use Illuminate\Foundation\Http\FormRequest;

/** Why the stall can't send this parcel; the shopper reads it. */
class CancelSubOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('subOrder'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Tell the shopper why you can’t send this order.',
            'reason.min' => 'Say a little more, at least 10 characters, so the shopper understands.',
            'reason.max' => 'Keep the reason to 500 characters or fewer.',
        ];
    }
}
