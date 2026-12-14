<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 3, step 1: the public product page.
*/

it('shows a visible product with its photos, trail and stall', function () {
    $aisle = Category::factory()->create(['name' => 'Kitchen & table', 'slug' => 'kitchen-table', 'icon' => 'kitchen']);
    $mugs = Category::factory()->childOf($aisle)->create(['name' => 'Mugs & cups', 'slug' => 'mugs-cups']);
    $store = Store::factory()->approved()->create(['name' => 'Luwad Studio', 'address_city' => 'Marikina City', 'address_province' => 'Metro Manila']);
    $store->forceFill(['shipping_fee_cents' => 15000])->save();
    $product = Product::factory()->for($store)->published()->create([
        'name' => 'Ash glaze mug', 'slug' => 'ash-glaze-mug', 'category_id' => $mugs->id,
        'price_cents' => 65000, 'compare_at_cents' => 72000, 'stock' => 2,
    ]);
    $product->images()->create(['path' => 'products/side.jpg', 'position' => 1, 'alt' => 'Mug from the side']);

    $this->get('/products/ash-glaze-mug')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storefront/Product')
            ->where('product.name', 'Ash glaze mug')
            ->where('product.price_cents', 65000)
            ->where('product.compare_at_cents', 72000)
            ->where('product.stock', 2)
            ->where('product.category_icon', 'kitchen')
            ->where('product.images.0.alt', 'Ash glaze mug')
            ->where('product.images.1.alt', 'Mug from the side')
            ->where('product.trail', [['name' => 'Kitchen & table', 'slug' => 'kitchen-table'], ['name' => 'Mugs & cups', 'slug' => 'mugs-cups']])
            ->where('product.store.name', 'Luwad Studio')
            ->where('product.store.town', 'Marikina City, Metro Manila')
            ->where('product.store.shipping_fee_cents', 15000)
            ->missing('product.sku')
            ->missing('product.id')
            ->where('can.edit', false)
            ->where('editUrl', null));
});

it('doesn’t exist unless shoppers can see it', function (Closure $make) {
    $product = $make();

    $this->get("/products/{$product->slug}")->assertNotFound();
    // Not for its seller or staff either: they manage it in their dashboards.
    $this->actingAs($product->store->user)->get("/products/{$product->slug}")->assertNotFound();
    $this->actingAs(User::factory()->admin()->create())->get("/products/{$product->slug}")->assertNotFound();
})->with([
    'draft' => [fn () => Product::factory()->create()],
    'suspended store' => [fn () => Product::factory()->published()->for(Store::factory()->suspended())->create()],
    'pending store' => [fn () => Product::factory()->published()->for(Store::factory())->create()],
]);

it('returns 404 for an unknown product', function () {
    $this->get('/products/nothing-here')->assertNotFound();
});

it('tells the seller it’s their product and links to edit it', function () {
    $product = Product::factory()->published()->create();

    $this->actingAs($product->store->user)->get("/products/{$product->slug}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.edit', true)
            ->where('editUrl', route('vendor.products.edit', $product)));
});

it('treats everyone else as a shopper', function (Closure $who) {
    $product = Product::factory()->published()->create();

    $this->actingAs($who())->get("/products/{$product->slug}")
        ->assertInertia(fn (Assert $page) => $page->where('can.edit', false)->where('editUrl', null));
})->with([
    'customer' => [fn () => User::factory()->create()],
    'another seller' => [fn () => Store::factory()->approved()->create()->user],
    'moderator' => [fn () => User::factory()->moderator()->create()],
    'admin' => [fn () => User::factory()->admin()->create()],
]);

it('loads related products after the page, from the category, then the aisle', function () {
    $aisle = Category::factory()->create();
    $mugs = Category::factory()->childOf($aisle)->create();
    $plates = Category::factory()->childOf($aisle)->create();
    $other = Category::factory()->create();

    $product = Product::factory()->published()->create(['category_id' => $mugs->id]);
    $sameCategory = Product::factory()->published()->create(['category_id' => $mugs->id, 'published_at' => now()->subDays(3)]);
    $sameAisle = Product::factory()->published()->count(4)->create(['category_id' => $plates->id]);
    Product::factory()->published()->create(['category_id' => $other->id]);
    Product::factory()->create(['category_id' => $mugs->id]); // draft

    $this->get("/products/{$product->slug}")
        ->assertInertia(fn (Assert $page) => $page
            // Not in the first response: the page shows skeleton boards for it.
            ->missing('related')
            ->where('hasRelated', true)
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('related', 4)
                ->where('related.0.slug', $sameCategory->slug)
                ->where('related.1.slug', fn (string $slug) => $sameAisle->pluck('slug')->contains($slug))));
});

it('leaves out related products when there’s no category', function () {
    $product = Product::factory()->published()->create(['category_id' => null]);

    $this->get("/products/{$product->slug}")->assertInertia(fn (Assert $page) => $page
        // No category, so no space is held for related products.
        ->where('hasRelated', false)
        ->loadDeferredProps(fn (Assert $reload) => $reload->where('related', [])));
});
