<?php

namespace App\Http\Requests\Vendor;

use App\Models\ProblemReport;
use App\Models\Refund;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A full or partial refund from the stall. Amounts are checked again in ResolveProblem. */
class ProblemRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('respond', $this->report());
    }

    public function report(): ProblemReport
    {
        return $this->route('problem');
    }

    /** Cash on Delivery: the stall sends the money itself and says how. */
    public function paidInCash(): bool
    {
        return ! $this->report()->loadMissing('subOrder.order')->subOrder->order->paidOnline();
    }

    protected function prepareForValidation(): void
    {
        $amount = $this->input('amount');
        $this->merge([
            'amount' => is_string($amount) ? str_replace([',', ' ', '₱'], '', trim($amount)) : $amount,
            'reference' => trim((string) $this->input('reference')),
            'note' => trim((string) $this->input('note')) ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $partial = $this->input('type') === 'partial';
        $cash = $this->paidInCash();

        return [
            'type' => ['required', Rule::in(['full', 'partial'])],
            'amount' => [Rule::requiredIf($partial), 'nullable', 'string', 'regex:'.Money::PESOS_PATTERN],
            'method' => [Rule::requiredIf($cash), 'nullable', Rule::in([Refund::METHOD_GCASH, Refund::METHOD_BANK])],
            'reference' => [Rule::requiredIf($cash), 'nullable', 'string', 'min:4', 'max:80'],
            'note' => [Rule::requiredIf($partial), 'nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'type.*' => 'Choose a full or a partial refund.',
            'amount.required' => 'Enter how much to refund, like 250.',
            'amount.regex' => 'Enter an amount in pesos, like 250 or 250.50.',
            'method.*' => 'Choose how you sent it: GCash or bank transfer.',
            'reference.required' => 'Enter the reference number from your GCash or bank receipt.',
            'reference.min' => 'That reference looks short. Check your receipt.',
            'note.required' => 'Tell the shopper what this partial refund covers.',
            'note.max' => 'Keep it under 1,000 characters.',
        ];
    }

    /** Null for a full refund. */
    public function itemsCents(): ?int
    {
        return $this->validated('type') === 'partial' ? Money::pesosToCentavos((string) $this->validated('amount')) : null;
    }
}
