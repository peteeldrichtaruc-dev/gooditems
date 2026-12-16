<?php

namespace App\Http\Requests\Storefront;

use App\Models\Store;
use App\Rules\Turnstile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A seller application, new (POST) or edited (PUT), authorized through StorePolicy
 * before anything is validated, so the human check and uploads never run for
 * someone who may not apply.
 */
class StoreApplicationRequest extends FormRequest
{
    /** Philippine mobile (09XX XXX XXXX / +639XX…) or landline with area code. */
    public const PHONE_PATTERN = '/^(\+63|0)\d{9,10}$/';

    public const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public function authorize(): bool
    {
        $store = $this->user()->store;

        return $this->isMethod('post')
            ? $this->user()->can('create', Store::class)
            : $store !== null && $this->user()->can('updateApplication', $store);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => is_string($this->slug) ? strtolower(trim($this->slug)) : $this->slug,
            'contact_phone' => is_string($this->contact_phone)
                ? preg_replace('/[\s\-().]/', '', $this->contact_phone)
                : $this->contact_phone,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Store|null $store */
        $store = $this->user()->store;

        return [
            ...self::detailRules($store?->id),
            // A first application must agree to the Seller Agreement; a correction already did.
            'accept_seller_terms' => [$store ? 'nullable' : 'accepted'],
            'turnstile_token' => [new Turnstile($this->ip())],
        ];
    }

    /**
     * The store's details, shared with the seller dashboard's store profile.
     *
     * @return array<string, mixed>
     */
    public static function detailRules(?int $ignoreStoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'slug' => [
                'required', 'string', 'min:3', 'max:60', 'regex:'.self::SLUG_PATTERN,
                Rule::unique('stores', 'slug')->ignore($ignoreStoreId),
            ],
            'tagline' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'min:40', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=200,min_height=200'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=1200,min_height=300'],
            'contact_email' => ['nullable', 'required_without:contact_phone', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'required_without:contact_email', 'regex:'.self::PHONE_PATTERN],
            'address_street' => ['required', 'string', 'max:255'],
            'address_barangay' => ['required', 'string', 'max:100'],
            'address_city' => ['required', 'string', 'max:100'],
            'address_province' => ['required', 'string', 'max:100'],
            'address_region' => ['required', 'string', 'max:100'],
            'address_postal_code' => ['required', 'digits:4'],
        ];
    }

    public function messages(): array
    {
        return [
            ...self::detailMessages(),
            'accept_seller_terms.accepted' => 'Tick the box to agree to the Seller Agreement.',
        ];
    }

    /** Problem plus fix, in plain words (DESIGN.md › Form field). */
    public static function detailMessages(): array
    {
        return [
            'name.required' => 'Enter your store’s name.',
            'name.max' => 'Keep the store name to 60 characters or fewer.',
            'slug.required' => 'Choose a web address for your store.',
            'slug.min' => 'Make the web address at least 3 characters.',
            'slug.max' => 'Keep the web address to 60 characters or fewer.',
            'slug.regex' => 'Use only lowercase letters, numbers and single hyphens, like kape-bukid.',
            'slug.unique' => 'Another store has this web address. Try adding your town, like kape-bukid-benguet.',
            'tagline.required' => 'Add a one-line tagline that says what you sell.',
            'tagline.max' => 'Keep the tagline to 100 characters or fewer.',
            'description.required' => 'Tell us about your store: what you sell and how it’s made.',
            'description.min' => 'Write a little more about your store, at least 40 characters.',
            'description.max' => 'Keep the description to 2,000 characters or fewer.',
            'logo.image' => 'The logo must be a JPG, PNG or WebP image.',
            'logo.mimes' => 'The logo must be a JPG, PNG or WebP image.',
            'logo.max' => 'The logo is over 2 MB. Save a smaller copy and try again.',
            'logo.dimensions' => 'The logo needs to be at least 200 × 200 pixels.',
            'logo.uploaded' => 'The logo didn’t upload. Try again, or pick a smaller file.',
            'banner.image' => 'The banner must be a JPG, PNG or WebP image.',
            'banner.mimes' => 'The banner must be a JPG, PNG or WebP image.',
            'banner.max' => 'The banner is over 5 MB. Save a smaller copy and try again.',
            'banner.dimensions' => 'The banner needs to be at least 1200 × 300 pixels.',
            'banner.uploaded' => 'The banner didn’t upload. Try again, or pick a smaller file.',
            'contact_email.required_without' => 'Give us an email or a phone number so we can reach you.',
            'contact_email.email' => 'Enter an email address like name@example.com.',
            'contact_phone.required_without' => 'Give us a phone number or an email so we can reach you.',
            'contact_phone.regex' => 'Enter a Philippine number like 0917 123 4567 or +63 917 123 4567.',
            'address_street.required' => 'Enter the street and house or unit number.',
            'address_barangay.required' => 'Enter the barangay.',
            'address_city.required' => 'Enter the city or municipality.',
            'address_province.required' => 'Enter the province.',
            'address_region.required' => 'Enter the region.',
            'address_postal_code.required' => 'Enter the 4-digit postal code.',
            'address_postal_code.digits' => 'Postal codes are 4 digits, like 1800.',
        ];
    }
}
