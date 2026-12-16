<?php

use App\Jobs\MakeImageVariants;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
use App\Support\ImageResizer;
use App\Support\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 12, step 2: resized WebP copies of uploads, and the media disk.
*/

beforeEach(fn () => Storage::fake('public'));

/** A real JPEG of the given size, stored on the media disk. */
function storedJpeg(string $path, int $width, int $height): string
{
    Media::disk()->put($path, UploadedFile::fake()->image('x.jpg', $width, $height)->getContent());

    return $path;
}

function productWithPhoto(int $width = 2000, int $height = 1500): ProductImage
{
    $store = Store::factory()->approved()->withShippingFee()->create();
    $product = Product::factory()->for($store)->published()->create(['slug' => 'ash-glaze-mug']);
    $product->images()->delete();

    return $product->images()->create(['path' => storedJpeg('products/1/front.jpg', $width, $height), 'position' => 0]);
}

it('makes 400, 800 and 1600px WebP copies of a large photo', function () {
    $image = productWithPhoto(2000, 1500)->fresh();

    expect($image->variants)->toBe(['width' => 2000, 'height' => 1500, 'widths' => [400, 800, 1600]]);

    foreach ([400 => 300, 800 => 600, 1600 => 1200] as $w => $h) {
        $file = 'products/1/front-'.$w.'.webp';
        Storage::disk('public')->assertExists($file);
        $size = getimagesizefromstring(Storage::disk('public')->get($file));
        expect($size[0])->toBe($w)->and($size[1])->toBe($h)->and($size['mime'])->toBe('image/webp');
    }
});

it('never makes a copy wider than the original, but adds one at its own width', function () {
    expect(array_keys(ImageResizer::copies(UploadedFile::fake()->image('a.jpg', 700, 700)->getContent())['copies']))
        ->toBe([400, 700])
        ->and(array_keys(ImageResizer::copies(UploadedFile::fake()->image('b.png', 300, 200)->getContent())['copies']))
        ->toBe([300])
        ->and(array_keys(ImageResizer::copies(UploadedFile::fake()->image('c.jpg', 1600, 900)->getContent())['copies']))
        ->toBe([400, 800]);
});

it('turns a sideways phone photo upright', function () {
    // A 40 × 20 JPEG carrying EXIF orientation 6 ("rotate 90° clockwise to view").
    $jpeg = UploadedFile::fake()->image('p.jpg', 40, 20)->getContent();
    $exif = "Exif\0\0".'MM'."\x00\x2A\x00\x00\x00\x08"."\x00\x01"
        ."\x01\x12\x00\x03\x00\x00\x00\x01\x00\x06\x00\x00"."\x00\x00\x00\x00";
    $app1 = "\xFF\xE1".pack('n', strlen($exif) + 2).$exif;
    $rotated = substr($jpeg, 0, 2).$app1.substr($jpeg, 2);

    $result = ImageResizer::copies($rotated);

    expect($result['width'])->toBe(20)->and($result['height'])->toBe(40);
});

it('gives shoppers the copies through srcset, and thumbnails the 400px copy', function () {
    productWithPhoto(2000, 1500);

    $this->get('/products/ash-glaze-mug')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('product.images.0.url', fn (string $url) => str_ends_with($url, '/products/1/front-1600.webp'))
        ->where('product.images.0.thumb_url', fn (string $url) => str_ends_with($url, '/products/1/front-400.webp'))
        ->where('product.images.0.srcset', fn (string $srcset) => str_contains($srcset, 'front-400.webp 400w')
            && str_contains($srcset, 'front-800.webp 800w') && str_contains($srcset, 'front-1600.webp 1600w'))
        // Sharing and search engines get the original JPEG.
        ->where('meta.image', fn (string $url) => str_ends_with($url, '/products/1/front.jpg')));

    $this->get('/products')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('products.data.0.image_url', fn (string $url) => str_ends_with($url, 'front-800.webp'))
        ->where('products.data.0.image_srcset', fn (string $s) => str_contains($s, '400w')));
});

it('shows the original until the copies are made', function () {
    Queue::fake();
    productWithPhoto();

    Queue::assertPushed(MakeImageVariants::class, fn ($job) => $job->path === 'products/1/front.jpg');

    $this->get('/products/ash-glaze-mug')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('product.images.0.url', fn (string $url) => str_ends_with($url, '/products/1/front.jpg'))
        ->where('product.images.0.thumb_url', fn (string $url) => str_ends_with($url, '/products/1/front.jpg'))
        ->where('product.images.0.srcset', null));
});

it('makes copies when a seller uploads product photos', function () {
    $seller = Store::factory()->approved()->withShippingFee()->create();
    $product = Product::factory()->for($seller)->create();
    $product->images()->delete();

    $this->actingAs($seller->user)->put("/vendor/products/{$product->id}", [
        'name' => 'Woven bag', 'slug' => $product->slug, 'description' => '', 'category_id' => $product->category_id,
        'price' => '850', 'compare_at' => '', 'stock' => '4', 'sku' => '', 'status' => 'draft',
        'images' => [['file' => UploadedFile::fake()->image('bag.jpg', 1000, 1000), 'alt' => '']],
    ])->assertSessionHasNoErrors();

    $image = $product->images()->first();
    expect($image->variants['widths'])->toBe([400, 800, 1000]);
    Storage::disk('public')->assertExists(Media::variantPath($image->path, 800));
});

it('replaces a store logo and its copies together', function () {
    $store = Store::factory()->approved()->create();
    $store->update(['logo_path' => storedJpeg('stores/old.jpg', 900, 900)]);
    expect($store->fresh()->logo_variants['widths'])->toBe([400, 800, 900]);
    Storage::disk('public')->assertExists('stores/old-900.webp');

    $this->actingAs($store->user)->put('/vendor/store', [
        'name' => $store->name, 'tagline' => $store->tagline, 'description' => $store->description,
        'contact_email' => 'hello@example.com', 'contact_phone' => '',
        'address_street' => $store->address_street, 'address_barangay' => $store->address_barangay,
        'address_city' => $store->address_city, 'address_province' => $store->address_province,
        'address_region' => $store->address_region, 'address_postal_code' => $store->address_postal_code,
        'shipping_fee' => '150',
        'logo' => UploadedFile::fake()->image('logo.png', 500, 500),
    ])->assertSessionHasNoErrors();

    $store->refresh();
    expect($store->logo_path)->not->toBe('stores/old.jpg')
        ->and($store->logo_variants['widths'])->toBe([400, 500])
        ->and($store->logoUrl(400))->toEndWith('-400.webp');
    Storage::disk('public')->assertMissing('stores/old.jpg');
    Storage::disk('public')->assertMissing('stores/old-400.webp');
    Storage::disk('public')->assertMissing('stores/old-900.webp');
});

it('deletes a photo with all of its copies and leaves other files alone', function () {
    storedJpeg('products/9/a.jpg', 1000, 1000);
    storedJpeg('products/9/a-b.jpg', 10, 10);
    foreach (['a-400.webp', 'a-800.webp', 'a-1000.webp', 'a-b-400.webp'] as $file) {
        Media::disk()->put("products/9/{$file}", 'x');
    }

    Media::delete('products/9/a.jpg');

    Storage::disk('public')->assertMissing(['products/9/a.jpg', 'products/9/a-400.webp', 'products/9/a-800.webp', 'products/9/a-1000.webp']);
    Storage::disk('public')->assertExists(['products/9/a-b.jpg', 'products/9/a-b-400.webp']);
});

it('skips an image that was replaced before its copies were made', function () {
    Queue::fake();
    $image = productWithPhoto();
    $job = new MakeImageVariants($image, 'path', 'variants', 'products/1/front.jpg');

    $image->update(['path' => storedJpeg('products/1/new.jpg', 800, 800)]);
    $job->handle();

    expect($image->fresh()->variants)->toBeNull();
    Storage::disk('public')->assertMissing('products/1/front-400.webp');
});

it('keeps showing the original when the file is missing or not an image', function () {
    $category = Category::factory()->create(['image_path' => 'categories/missing.jpg']);
    expect($category->fresh()->image_variants)->toBeNull()
        ->and($category->imageUrl(400))->toEndWith('/categories/missing.jpg');

    Media::disk()->put('categories/broken.jpg', 'not an image');
    $category->update(['image_path' => 'categories/broken.jpg']);
    expect($category->fresh()->image_variants)->toBeNull();
});

it('queues copies for images uploaded before, once', function () {
    Queue::fake();
    productWithPhoto();
    Store::factory()->approved()->create(['logo_path' => 'stores/l.jpg', 'banner_path' => 'stores/b.jpg']);
    // Already has its copies (set after saving: a new path clears them).
    Category::factory()->create(['image_path' => 'categories/c.jpg'])
        ->forceFill(['image_variants' => ['width' => 10, 'height' => 10, 'widths' => [10]]])->saveQuietly();
    Queue::fake(); // forget the uploads' own jobs

    $this->artisan('images:variants')->expectsOutputToContain('Queued copies for 3 images')->assertSuccessful();
    Queue::assertPushed(MakeImageVariants::class, 3);

    Queue::fake();
    $this->artisan('images:variants --force')->assertSuccessful();
    Queue::assertPushed(MakeImageVariants::class, 4);
});

it('can send uploads to another disk', function () {
    Storage::fake('r2');
    config(['filesystems.media' => 'r2']);

    $store = Store::factory()->approved()->create();
    $this->actingAs($store->user)->put('/vendor/store', [
        'name' => $store->name, 'tagline' => $store->tagline, 'description' => $store->description,
        'contact_email' => 'hello@example.com', 'contact_phone' => '',
        'address_street' => $store->address_street, 'address_barangay' => $store->address_barangay,
        'address_city' => $store->address_city, 'address_province' => $store->address_province,
        'address_region' => $store->address_region, 'address_postal_code' => $store->address_postal_code,
        'shipping_fee' => '150',
        'banner' => UploadedFile::fake()->image('banner.jpg', 1600, 400),
    ])->assertSessionHasNoErrors();

    $path = $store->fresh()->banner_path;
    Storage::disk('r2')->assertExists([$path, Media::variantPath($path, 800)]);
    Storage::disk('public')->assertMissing($path);
});
