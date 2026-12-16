<?php

namespace App\Http\Requests\Account;

use App\Enums\ProblemOutcome;
use App\Enums\ProblemReason;
use App\Models\PayoutAccount;
use App\Models\ProblemReport;
use App\Models\SubOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProblemReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [ProblemReport::class, $this->subOrder()]);
    }

    public function subOrder(): SubOrder
    {
        return $this->route('subOrder');
    }

    /** Cash on Delivery: a refund has to go to a GCash or bank account. */
    public function paidInCash(): bool
    {
        return ! $this->subOrder()->loadMissing('order')->order->paidOnline();
    }

    protected function prepareForValidation(): void
    {
        if (! $this->paidInCash()) {
            return;
        }

        // Same clean-up as the stall's payout account.
        $number = preg_replace('/[\s\-().]/', '', (string) $this->input('refund_account_number'));
        if ($this->input('refund_account_type') === PayoutAccount::GCASH) {
            $number = preg_replace(['/^\+639/', '/^639(\d{9})$/', '/^9(\d{9})$/'], ['09', '09$1', '09$1'], $number);
        }

        $this->merge([
            'refund_account_number' => $number,
            'refund_account_name' => trim((string) $this->input('refund_account_name')),
            'refund_bank_name' => trim((string) $this->input('refund_bank_name')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $cash = $this->paidInCash();
        $gcash = $this->input('refund_account_type') === PayoutAccount::GCASH;

        return [
            'refund_account_type' => [Rule::requiredIf($cash), 'nullable', Rule::in([PayoutAccount::GCASH, PayoutAccount::BANK])],
            'refund_bank_name' => [Rule::requiredIf($cash && ! $gcash), 'nullable', 'string', 'max:60'],
            'refund_account_name' => [Rule::requiredIf($cash), 'nullable', 'string', 'max:100'],
            'refund_account_number' => [Rule::requiredIf($cash), 'nullable', 'string', $gcash ? 'regex:/^09\d{9}$/' : 'regex:/^\d{8,16}$/'],
            'reason' => ['required', Rule::enum(ProblemReason::class)],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'distinct', Rule::in($this->subOrder()->items()->pluck('id')->all())],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'note' => ['required', 'string', 'min:10', 'max:2000'],
            'photos' => ['nullable', 'array', 'max:'.ProblemReport::MAX_PHOTOS],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'wanted' => ['required', Rule::enum(ProblemOutcome::class)],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $bought = $this->subOrder()->items()->pluck('quantity', 'id');
            foreach ((array) $this->input('items') as $i => $line) {
                if ((int) $line['quantity'] > (int) $bought[(int) $line['id']]) {
                    $validator->errors()->add("items.{$i}.quantity", 'That’s more than you bought.');
                }
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.required' => 'Choose what went wrong.',
            'reason.enum' => 'Choose what went wrong.',
            'items.required' => 'Tick at least one item the problem is about.',
            'items.min' => 'Tick at least one item the problem is about.',
            'items.*.id.in' => 'That item isn’t in this parcel. Reload the page and try again.',
            'items.*.quantity.min' => 'Choose at least 1.',
            'note.required' => 'Tell the stall what happened.',
            'note.min' => 'Add a little more, so the stall knows what happened.',
            'note.max' => 'Keep it under 2,000 characters.',
            'photos.max' => 'Add up to '.ProblemReport::MAX_PHOTOS.' photos.',
            'photos.*.image' => 'Photos must be JPG, PNG or WebP files.',
            'photos.*.mimes' => 'Photos must be JPG, PNG or WebP files.',
            'photos.*.max' => 'Each photo can be up to 5 MB.',
            'wanted.required' => 'Choose what you’d like.',
            'wanted.enum' => 'Choose what you’d like.',
            'refund_account_type.*' => 'Choose GCash or a bank account for a refund.',
            'refund_bank_name.required' => 'Enter your bank, like BDO or BPI.',
            'refund_account_name.required' => 'Enter the name on the account.',
            'refund_account_number.required' => $this->input('refund_account_type') === PayoutAccount::GCASH ? 'Enter your GCash number.' : 'Enter your account number.',
            'refund_account_number.regex' => $this->input('refund_account_type') === PayoutAccount::GCASH
                ? 'Enter a GCash number like 0917 123 4567.'
                : 'Enter the account number as digits only, 8 to 16 of them.',
        ];
    }
}
