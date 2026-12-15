<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Marking a payout paid needs the transfer's reference; declining needs a reason the seller reads. */
class DecidePayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('decide', $this->route('payout'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reference' => is_string($this->reference) ? trim($this->reference) : $this->reference,
            'reason' => is_string($this->reason) ? trim($this->reason) : $this->reason,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->routeIs('admin.payouts.paid')
            ? ['reference' => ['required', 'string', 'min:4', 'max:60']]
            : ['reason' => ['required', 'string', 'min:10', 'max:500']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reference.required' => 'Enter the reference number from the bank or GCash transfer.',
            'reference.min' => 'That reference looks too short. Copy it from the transfer receipt.',
            'reference.max' => 'Keep the reference under 60 characters.',
            'reason.required' => 'Tell the seller why, so they can fix it.',
            'reason.min' => 'Say a little more, so the seller knows what to fix.',
            'reason.max' => 'Keep the reason under 500 characters.',
        ];
    }
}
