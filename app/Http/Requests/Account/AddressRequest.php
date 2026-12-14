<?php

namespace App\Http\Requests\Account;

use App\Enums\PhRegion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A delivery address in Philippine format. The phone is a PH mobile number. */
class AddressRequest extends FormRequest
{
    /** After tidying: 09 and nine more digits. */
    public const MOBILE_PATTERN = '/^09\d{9}$/';

    public function authorize(): bool
    {
        return true; // Ownership: AddressPolicy, in the controller.
    }

    protected function prepareForValidation(): void
    {
        // "+63 917 123 4567", "0917-123-4567" and "9171234567" all become 09171234567.
        $phone = is_string($this->phone) ? preg_replace('/[\s\-().]/', '', $this->phone) : $this->phone;
        if (is_string($phone)) {
            $phone = preg_replace(['/^\+639/', '/^639(\d{9})$/', '/^9(\d{9})$/'], ['09', '09$1', '09$1'], $phone);
        }

        $this->merge([
            'phone' => $phone,
            'postal_code' => is_string($this->postal_code) ? trim($this->postal_code) : $this->postal_code,
            'is_default' => $this->boolean('is_default'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'label' => ['nullable', 'string', 'max:40'],
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:'.self::MOBILE_PATTERN],
            'street' => ['required', 'string', 'max:255'],
            'barangay' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'region' => ['required', Rule::enum(PhRegion::class)],
            'postal_code' => ['required', 'digits:4'],
            'is_default' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'label.max' => 'Keep the label short, like Home or Office.',
            'recipient_name.required' => 'Enter who will receive the parcel.',
            'recipient_name.max' => 'Keep the name to 100 characters or fewer.',
            'phone.required' => 'Enter a mobile number so the courier can call on delivery.',
            'phone.regex' => 'Enter a Philippine mobile number like 0917 123 4567 or +63 917 123 4567.',
            'street.required' => 'Enter the house or unit number and street.',
            'barangay.required' => 'Enter the barangay.',
            'city.required' => 'Enter the city or municipality.',
            'province.required' => 'Enter the province. For Metro Manila, enter Metro Manila.',
            'region.required' => 'Choose the region.',
            'region.enum' => 'Choose a region from the list.',
            'postal_code.required' => 'Enter the 4-digit postal code.',
            'postal_code.digits' => 'Postal codes are 4 digits, like 1800.',
        ];
    }

    /** @return array<string, mixed> */
    public function fields(): array
    {
        return collect($this->validated())->except('is_default')->all();
    }
}
