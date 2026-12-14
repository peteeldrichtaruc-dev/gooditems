<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 2, step 2: sellers manage their own products (drafts, publishing,
| ordered photos, stock) at /vendor/products.
*/

beforeEach(function () {
    Storage::fake('public');
    $this->store = Store::factory()->approved()->withShippingFee()->create();
    $this->seller = $this->store->user;
    $this->category = Category::factory()->create();
});

function photo(int $size = 800): UploadedFile
{
    return UploadedFile::fake()->image('photo.jpg', $size, $size);
}

function productInput(array $overrides = []): array
{
    return [
        'name' => 'Stoneware mug, ash glaze, 350 ml',
        'slug' => '',
        'description' => 'Wheel-thrown in Marikina.',
        'category_id' => test()->category->id,
        'price' => '650',
        'compare_at' => '',
        'stock' => '12',
        'sku' => 'LS-MUG',
        'status' => 'draft',
        ...$overrides,
    ];
}

describe('who can manage products', function () {
    it('opens for the owner of an approved store', function () {
        $this->actingAs($this->seller)->get('/vendor/products')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Vendor/Products/Index'));
        $this->actingAs($this->seller)->get('/vendor/products/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Vendor/Products/Form')->where('product', null)->where('maxImages', 8));
    });

    it('stays closed without an approved store', function (Closure $who) {
        $user = $who();
        $this->actingAs($user)->get('/vendor/products')->assertForbidden();
        $this->actingAs($user)->post('/vendor/products', productInput())->assertForbidden();
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
        'pending store' => [fn () => Store::factory()->create()->user],
        'suspended store' => [fn () => Store::factory()->suspended()->create()->user],
    ]);

    it('sends guests to log in', function () {
        $this->get('/vendor/products')->assertRedirect('/login');
    });

    it('keeps other sellers out of a product', function () {
        $theirs = Product::factory()->create(); // another approved store

        $this->actingAs($this->seller)->get("/vendor/products/{$theirs->id}/edit")->assertForbidden();
        $this->actingAs($this->seller)->put("/vendor/products/{$theirs->id}", productInput())->assertForbidden();
        $this->actingAs($this->seller)->delete("/vendor/products/{$theirs->id}")->assertForbidden();
        expect($theirs->fresh()->name)->not->toBe('Stoneware mug, ash glaze, 350 ml');
    });

    it('closes a product once its store is suspended', function () {
        $product = Product::factory()->for($this->store)->create();
        $this->store->forceFill(['status' => 'suspended'])->save();

        $this->actingAs($this->seller->fresh())->get("/vendor/products/{$product->id}/edit")->assertForbidden();
    });
});

describe('the list', function () {
    it('lists only this store’s products with status and stock', function () {
        Product::factory()->for($this->store)->published()->create(['name' => 'Mug', 'stock' => 3, 'sku' => 'M-1']);
        Product::factory()->for($this->store)->create(['name' => 'Bowl', 'stock' => 0, 'category_id' => null]);
        Product::factory()->create(['name' => 'Someone else’s']);

        $this->actingAs($this->seller)->get('/vendor/products')
            ->assertInertia(fn (Assert $page) => $page
                ->where('counts', ['all' => 2, 'published' => 1, 'draft' => 1])
                ->has('products.data', 2)
                ->where('products.data.0.name', 'Bowl')
                ->where('products.data.0.stock_state', 'sold_out')
                ->where('products.data.0.category', null)
                ->where('products.data.0.image_url', null)
                ->where('products.data.1.stock_state', 'low')
                ->where('products.data.1.status', 'published')
                ->whereType('products.data.1.image_url', 'string'));
    });

    it('searches by name or SKU and filters by status', function () {
        Product::factory()->for($this->store)->published()->create(['name' => 'Ash glaze mug', 'sku' => 'LS-1']);
        Product::factory()->for($this->store)->create(['name' => 'Serving bowl', 'sku' => 'LS-MUG-2']);
        Product::factory()->for($this->store)->create(['name' => 'Plate', 'sku' => 'LS-3']);

        $this->actingAs($this->seller)->get('/vendor/products?q=mug')
            ->assertInertia(fn (Assert $page) => $page->has('products.data', 2)->where('filters.q', 'mug'));
        $this->actingAs($this->seller)->get('/vendor/products?q=mug&status=draft')
            ->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.name', 'Serving bowl'));
        $this->actingAs($this->seller)->get('/vendor/products?status=nonsense')->assertSessionHasErrors('status');
    });
});

describe('adding a product', function () {
    it('saves an incomplete draft and makes the web address from the name', function () {
        $this->actingAs($this->seller)
            ->post('/vendor/products', productInput(['category_id' => '', 'price' => '', 'sku' => '']))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Saved Stoneware mug, ash glaze, 350 ml as a draft.');

        $product = Product::firstOrFail();
        expect($product)
            ->store_id->toBe($this->store->id)
            ->slug->toBe('stoneware-mug-ash-glaze-350-ml')
            ->status->value->toBe('draft')
            ->price_cents->toBeNull()
            ->category_id->toBeNull()
            ->published_at->toBeNull();
    });

    it('adds -2 when the web address is taken', function () {
        Product::factory()->create(['slug' => 'stoneware-mug-ash-glaze-350-ml']);

        $this->actingAs($this->seller)->post('/vendor/products', productInput())->assertSessionHasNoErrors();

        expect(Product::latest('id')->first()->slug)->toBe('stoneware-mug-ash-glaze-350-ml-2');
    });

    it('publishes with a photo, a price and a category', function () {
        $this->actingAs($this->seller)
            ->post('/vendor/products', productInput([
                'status' => 'published',
                'price' => '₱1,299.50',
                'compare_at' => '1500',
                'images' => [['file' => photo(), 'alt' => 'Mug from the side']],
            ]))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Published Stoneware mug, ash glaze, 350 ml.');

        $product = Product::with('images')->firstOrFail();
        expect($product)
            ->price_cents->toBe(129950)
            ->compare_at_cents->toBe(150000)
            ->published_at->not->toBeNull()
            ->and($product->images)->toHaveCount(1)
            ->and($product->images[0])->position->toBe(0)->alt->toBe('Mug from the side');
        Storage::disk('public')->assertExists($product->images[0]->path);
    });

    it('can’t be pointed at another store', function () {
        $other = Store::factory()->approved()->create();

        $this->actingAs($this->seller)->post('/vendor/products', productInput(['store_id' => $other->id]));

        expect(Product::first()->store_id)->toBe($this->store->id);
    });

    it('says what publishing still needs', function () {
        $this->actingAs($this->seller)->from('/vendor/products/create')
            ->post('/vendor/products', productInput(['status' => 'published', 'category_id' => '', 'price' => '']))
            ->assertSessionHasErrors([
                'category_id' => 'Choose a category to publish. Shoppers browse by them.',
                'price' => 'Enter a price to publish.',
                'images' => 'Add at least one photo to publish. You can save it as a draft without one.',
            ]);

        expect(Product::count())->toBe(0);
    });

    it('explains what it can’t take', function (Closure $input, string $field, string $message) {
        Product::factory()->for($this->store)->create(['sku' => 'TAKEN']);

        $this->actingAs($this->seller)->from('/vendor/products/create')
            ->post('/vendor/products', productInput($input()))
            ->assertSessionHasErrors([$field => $message]);
    })->with([
        'no name' => [fn () => ['name' => ''], 'name', 'Enter a name for the product.'],
        'price in words' => [fn () => ['price' => 'cheap'], 'price', 'Enter the price in pesos, like 420 or 420.50.'],
        'price under ₱1' => [fn () => ['price' => '0.50'], 'price', 'The price needs to be at least ₱1.'],
        'price too high' => [fn () => ['price' => '1000000.01'], 'price', 'Keep prices at ₱1,000,000 or less.'],
        'compare-at not higher' => [fn () => ['compare_at' => '650'], 'compare_at', 'The compare-at price must be higher than the price, or leave it blank.'],
        'negative stock' => [fn () => ['stock' => '-1'], 'stock', 'Stock can’t be below 0.'],
        'fractional stock' => [fn () => ['stock' => '1.5'], 'stock', 'Enter stock as a whole number, like 12.'],
        'sku taken in this store' => [fn () => ['sku' => 'TAKEN'], 'sku', 'Another of your products has this SKU.'],
        'sku with spaces' => [fn () => ['sku' => 'LS MUG'], 'sku', 'Use letters, numbers, dots, dashes and underscores only, like KB-ARA-250.'],
        'bad web address' => [fn () => ['slug' => 'Mug!'], 'slug', 'Use only lowercase letters, numbers and single hyphens, like ash-glaze-mug.'],
        'unknown category' => [fn () => ['category_id' => 999999], 'category_id', 'Choose a category from the list.'],
        'small photo' => [fn () => ['images' => [['file' => photo(400)]]], 'images.0.file', 'Photos need to be at least 600 × 600 pixels.'],
        'not an image' => [fn () => ['images' => [['file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]]], 'images.0.file', 'Photos must be JPG, PNG or WebP files.'],
        'nine photos' => [fn () => ['images' => array_fill(0, 9, ['file' => photo(600)])], 'images', 'Products can have up to 8 photos.'],
    ]);

    it('allows the same SKU in a different store', function () {
        Product::factory()->create(['sku' => 'LS-MUG']);

        $this->actingAs($this->seller)->post('/vendor/products', productInput())->assertSessionHasNoErrors();
    });
});

describe('editing a product', function () {
    it('shows the product with prices in pesos and photos in order', function () {
        $product = Product::factory()->for($this->store)->create(['price_cents' => 65050, 'compare_at_cents' => null]);
        $second = $product->images()->create(['path' => 'products/b.jpg', 'position' => 1]);
        $first = $product->images()->create(['path' => 'products/a.jpg', 'position' => 0, 'alt' => 'Front']);

        $this->actingAs($this->seller)->get("/vendor/products/{$product->id}/edit")
            ->assertInertia(fn (Assert $page) => $page
                ->where('product.price', '650.50')
                ->where('product.compare_at', '')
                ->where('product.slug_locked', false)
                ->where('product.images.0.id', $first->id)
                ->where('product.images.0.alt', 'Front')
                ->where('product.images.1.id', $second->id));
    });

    it('reorders, adds and removes photos in one save', function () {
        $product = Product::factory()->for($this->store)->published()->create();
        $a = $product->images()->first(); // from the published state, position 0
        $b = $product->images()->create(['path' => 'products/b.jpg', 'position' => 1]);
        $c = $product->images()->create(['path' => 'products/c.jpg', 'position' => 2]);
        Storage::disk('public')->put('products/c.jpg', 'c');

        $this->actingAs($this->seller)
            ->put("/vendor/products/{$product->id}", productInput([
                'status' => 'published',
                'images' => [
                    ['id' => $b->id, 'alt' => 'Now the main photo'],
                    ['file' => photo()],
                    ['id' => $a->id],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $images = $product->fresh()->images;
        expect($images)->toHaveCount(3)
            ->and($images[0]->id)->toBe($b->id)
            ->and($images[0]->alt)->toBe('Now the main photo')
            ->and($images[1]->id)->not->toBeIn([$a->id, $b->id, $c->id])
            ->and($images[2]->id)->toBe($a->id)
            ->and(ProductImage::find($c->id))->toBeNull();
        Storage::disk('public')->assertMissing('products/c.jpg');
    });

    it('refuses a photo from another product', function () {
        $product = Product::factory()->for($this->store)->create();
        $foreign = Product::factory()->published()->create()->images()->first();

        $this->actingAs($this->seller)
            ->put("/vendor/products/{$product->id}", productInput(['images' => [['id' => $foreign->id]]]))
            ->assertSessionHasErrors(['images.0.id' => 'That photo is no longer on this product. Reload the page and try again.']);

        expect($foreign->fresh()->product_id)->not->toBe($product->id);
    });

    it('fixes the web address once published', function () {
        $product = Product::factory()->for($this->store)->published()->create(['slug' => 'ash-mug']);

        $this->actingAs($this->seller)
            ->put("/vendor/products/{$product->id}", productInput(['slug' => 'new-address', 'status' => 'published', 'images' => [['id' => $product->images()->first()->id]]]))
            ->assertSessionHasNoErrors();

        expect($product->fresh()->slug)->toBe('ash-mug');
    });

    it('lets a draft change its web address', function () {
        $product = Product::factory()->for($this->store)->create(['slug' => 'old']);

        $this->actingAs($this->seller)->put("/vendor/products/{$product->id}", productInput(['slug' => 'new-address']));

        expect($product->fresh()->slug)->toBe('new-address');
    });

    it('moves a published product back to drafts and says so', function () {
        $product = Product::factory()->for($this->store)->published()->create(['name' => 'Mug']);

        $this->actingAs($this->seller)
            ->put("/vendor/products/{$product->id}", productInput(['name' => 'Mug', 'status' => 'draft', 'images' => [['id' => $product->images()->first()->id]]]))
            ->assertInertiaFlash('toast.message', 'Moved Mug back to drafts. Shoppers can’t see it now.');

        expect($product->fresh())->status->value->toBe('draft')->published_at->not->toBeNull();
    });

    it('won’t publish once the last photo is removed', function () {
        $product = Product::factory()->for($this->store)->published()->create();

        $this->actingAs($this->seller)
            ->put("/vendor/products/{$product->id}", productInput(['status' => 'published', 'images' => []]))
            ->assertSessionHasErrors('images');

        expect($product->images()->count())->toBe(1);
    });
});

describe('deleting a product', function () {
    it('deletes the product and its photo files', function () {
        $product = Product::factory()->for($this->store)->create(['name' => 'Mug']);
        $product->images()->create(['path' => 'products/x.jpg', 'position' => 0]);
        Storage::disk('public')->put('products/x.jpg', 'x');

        $this->actingAs($this->seller)->delete("/vendor/products/{$product->id}")
            ->assertRedirect('/vendor/products')
            ->assertInertiaFlash('toast.message', 'Deleted Mug.');

        expect($product->fresh())->toBeNull();
        Storage::disk('public')->assertMissing('products/x.jpg');
    });
});

describe('around the dashboard', function () {
    it('counts products and ticks the checklist once one is published', function () {
        $this->actingAs($this->seller)->get('/vendor')
            ->assertInertia(fn (Assert $page) => $page
                ->where('products', ['total' => 0, 'published' => 0, 'drafts' => 0, 'sold_out' => 0])
                ->where('checklist.3', ['key' => 'product', 'label' => 'Publish your first product', 'done' => false]));

        Product::factory()->for($this->store)->published()->create(['stock' => 0]);
        Product::factory()->for($this->store)->create();

        $this->actingAs($this->seller)->get('/vendor')
            ->assertInertia(fn (Assert $page) => $page
                ->where('products', ['total' => 2, 'published' => 1, 'drafts' => 1, 'sold_out' => 1])
                ->where('checklist.3.done', true));
    });

    it('stops admins deleting a category that has products', function () {
        Product::factory()->count(2)->for($this->store)->create(['category_id' => $this->category->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/admin/categories/{$this->category->id}")
            ->assertInertiaFlash('toast.type', 'error');

        expect($this->category->fresh())->not->toBeNull();
    });
});
