<?php

namespace App\Http\Requests\Admin;

use App\Models\ProblemReport;
use App\Models\Refund;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A staff decision on an escalated report. Amounts are checked again in ResolveProblem. */
class DecideProblemRequest extends FormRequest
{
    public const DECISIONS = ['refund', 'partial_refund', 'replacement', 'decline'];

    public function authorize(): bool
    {
        return $this->user()->can('decide', $this->report());
    }

    public function report(): ProblemReport
    {
        return $this->route('problem');
    }

    /** Cash on Delivery: Gooditems sends the money and says how. */
    private function paidInCash(): bool
    {
        return ! $this->report()->loadMissing('subOrder.order')->subOrder->order->paidOnline();
    }

    protected function prepareForValidation(): void
    {
        $amount = $this->input('amount');
        $this->merge([
            'amount' => is_string($amount) ? str_replace([',', ' ', '₱'], '', trim($amount)) : $amount,
            'reference' => trim((string) $this->input('reference')),
            'reason' => trim((string) $this->input('reason')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $refund = in_array($this->input('decision'), ['refund', 'partial_refund'], true);
        $cash = $refund && $this->paidInCash();

        return [
            'decision' => ['required', Rule::in(self::DECISIONS)],
            'amount' => [Rule::requiredIf($this->input('decision') === 'partial_refund'), 'nullable', 'string', 'regex:'.Money::PESOS_PATTERN],
            'method' => [Rule::requiredIf($cash), 'nullable', Rule::in([Refund::METHOD_GCASH, Refund::METHOD_BANK])],
            'reference' => [Rule::requiredIf($cash), 'nullable', 'string', 'min:4', 'max:80'],
            'reason' => ['required', 'string', 'min:15', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'decision.*' => 'Choose a decision.',
            'amount.required' => 'Enter how much to refund, like 250.',
            'amount.regex' => 'Enter an amount in pesos, like 250 or 250.50.',
            'method.*' => 'Choose how Gooditems sent it: GCash or bank transfer.',
            'reference.required' => 'Enter the reference number from the GCash or bank receipt.',
            'reference.min' => 'That reference looks short. Check the receipt.',
            'reason.required' => 'Say why. The shopper and the stall both read it.',
            'reason.min' => 'Add a little more, so both sides understand the decision.',
            'reason.max' => 'Keep it under 2,000 characters.',
        ];
    }

    public function itemsCents(): ?int
    {
        return $this->validated('decision') === 'partial_refund' ? Money::pesosToCentavos((string) $this->validated('amount')) : null;
    }
}
