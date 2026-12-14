<?php

namespace App\Http\Requests\Vendor;

use App\Enums\ProductStatus;
use App\Http\Requests\Storefront\StoreApplicationRequest;
use App\Models\Product;
use App\Support\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Create (POST) or edit (PUT) one of the seller's products. Drafts can be
 * incomplete; publishing needs a category, a price and at least one photo.
 *
 * Photos arrive as an ordered list: each entry keeps an existing photo (`id`)
 * or adds a new one (`file`), with optional alt text. The first is the main photo.
 */
class ProductRequest extends FormRequest
{
    public const MAX_IMAGES = 8;

    public const MAX_PRICE_CENTS = 100_000_000; // ₱1,000,000

    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product instanceof Product
            ? $this->user()->can('update', $product)
            : $this->user()->can('create', Product::class);
    }

    protected function prepareForValidation(): void
    {
        $money = fn ($value) => is_string($value) ? str_replace([',', ' ', '₱'], '', trim($value)) : $value;

        $this->merge([
            'slug' => is_string($this->slug) ? strtolower(trim($this->slug)) : $this->slug,
            'sku' => is_string($this->sku) ? (trim($this->sku) ?: null) : $this->sku,
            'price' => $money($this->price),
            'compare_at' => $money($this->compare_at),
            'category_id' => $this->category_id ?: null,
        ]);
    }

    public function publishing(): bool
    {
        return $this->input('status') === ProductStatus::Published->value;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');
        $storeId = $this->user()->store->id;

        $peso = function (string $attribute, mixed $value, Closure $fail) {
            if (is_string($value) && preg_match(Money::PESOS_PATTERN, $value)) {
                $cents = Money::pesosToCentavos($value);
                if ($cents < 100) {
                    $fail($attribute === 'price' ? 'The price needs to be at least ₱1.' : 'The compare-at price needs to be at least ₱1.');
                } elseif ($cents > self::MAX_PRICE_CENTS) {
                    $fail('Keep prices at ₱1,000,000 or less.');
                }
            }
        };

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => $product?->slugLocked()
                ? ['exclude']
                : ['nullable', 'string', 'max:130', 'regex:'.StoreApplicationRequest::SLUG_PATTERN, Rule::unique('products', 'slug')->ignore($product?->id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'category_id' => [Rule::requiredIf($this->publishing()), 'nullable', 'integer', Rule::exists('categories', 'id')],
            'price' => [Rule::requiredIf($this->publishing()), 'nullable', 'string', 'regex:'.Money::PESOS_PATTERN, $peso],
            'compare_at' => [
                'nullable', 'string', 'regex:'.Money::PESOS_PATTERN, $peso,
                function (string $attribute, mixed $value, Closure $fail) {
                    $price = $this->input('price');
                    if (is_string($value) && preg_match(Money::PESOS_PATTERN, $value)
                        && is_string($price) && preg_match(Money::PESOS_PATTERN, $price)
                        && Money::pesosToCentavos($value) <= Money::pesosToCentavos($price)) {
                        $fail('The compare-at price must be higher than the price, or leave it blank.');
                    }
                },
            ],
            'stock' => ['required', 'integer', 'min:0', 'max:99999'],
            'sku' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9._\-]+$/', Rule::unique('products', 'sku')->where('store_id', $storeId)->ignore($product?->id)],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'images' => ['array', 'max:'.self::MAX_IMAGES],
            'images.*' => ['array'],
            'images.*.id' => ['nullable', 'integer', Rule::in($product ? $product->images()->pluck('id')->all() : [])],
            'images.*.file' => ['required_without:images.*.id', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=600,min_height=600'],
            'images.*.alt' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->publishing() && $this->imageEntries() === []) {
                    $validator->errors()->add('images', 'Add at least one photo to publish. You can save it as a draft without one.');
                }
                // Shoppers see the shipping fee before they buy, and the basket needs it.
                if ($this->publishing() && $this->user()->store?->shipping_fee_cents === null) {
                    $validator->errors()->add('status', 'Set your shipping fee in Store profile before publishing. Shoppers see it before they buy. You can save this as a draft for now.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Enter a name for the product.',
            'name.max' => 'Keep the name to 120 characters or fewer.',
            'slug.regex' => 'Use only lowercase letters, numbers and single hyphens, like ash-glaze-mug.',
            'slug.unique' => 'Another product has this web address. Try adding a detail, like the size.',
            'description.max' => 'Keep the description to 5,000 characters or fewer.',
            'category_id.required' => 'Choose a category to publish. Shoppers browse by them.',
            'category_id.exists' => 'Choose a category from the list.',
            'price.required' => 'Enter a price to publish.',
            'price.regex' => 'Enter the price in pesos, like 420 or 420.50.',
            'compare_at.regex' => 'Enter the compare-at price in pesos, like 520 or 520.50.',
            'stock.required' => 'Enter how many you have. Enter 0 if it’s sold out.',
            'stock.integer' => 'Enter stock as a whole number, like 12.',
            'stock.min' => 'Stock can’t be below 0.',
            'stock.max' => 'Keep stock at 99,999 or less.',
            'sku.regex' => 'Use letters, numbers, dots, dashes and underscores only, like KB-ARA-250.',
            'sku.unique' => 'Another of your products has this SKU.',
            'sku.max' => 'Keep the SKU to 40 characters or fewer.',
            'images.max' => 'Products can have up to '.self::MAX_IMAGES.' photos.',
            'images.*.id.in' => 'That photo is no longer on this product. Reload the page and try again.',
            'images.*.file.required_without' => 'Choose a photo file.',
            'images.*.file.image' => 'Photos must be JPG, PNG or WebP files.',
            'images.*.file.mimes' => 'Photos must be JPG, PNG or WebP files.',
            'images.*.file.max' => 'This photo is over 5 MB. Save a smaller copy and try again.',
            'images.*.file.dimensions' => 'Photos need to be at least 600 × 600 pixels.',
            'images.*.alt.max' => 'Keep the description to 150 characters or fewer.',
        ];
    }

    /**
     * The photo list in order, input and files merged: [['id' => 3, 'alt' => ...], ['file' => UploadedFile, 'alt' => ...]].
     *
     * @return list<array{id?: int|string|null, file?: UploadedFile|null, alt?: string|null}>
     */
    public function imageEntries(): array
    {
        $entries = $this->all()['images'] ?? [];

        if (! is_array($entries)) {
            return [];
        }

        // Form fields and files are merged separately; the index is the order.
        ksort($entries, SORT_NUMERIC);

        return array_values(array_filter($entries, 'is_array'));
    }

    public function centavos(string $key): ?int
    {
        $value = $this->validated($key);

        return is_string($value) && $value !== '' ? Money::pesosToCentavos($value) : null;
    }
}
