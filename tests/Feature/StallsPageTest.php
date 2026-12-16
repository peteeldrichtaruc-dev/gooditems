<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

/*
| The Stalls page (/stores) and what drives the header's main links.
*/

describe('the Stalls page', function () {
    it('lists only approved stores, for anyone', function (?Closure $who) {
        $open = Store::factory()->approved()->withShippingFee()->create(['name' => 'Luwad Studio']);
        Store::factory()->create(['name' => 'Pending Stall']);
        Store::factory()->rejected()->create(['name' => 'Rejected Stall']);
        Store::factory()->approved()->suspended()->create(['name' => 'Suspended Stall']);

        if ($who) {
            $this->actingAs($who());
        }

        $this->get('/stores')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Storefront/Stores')
                ->where('stores.data', fn ($data) => collect($data)->pluck('slug')->contains($open->slug)
                    && collect($data)->pluck('name')->intersect(['Pending Stall', 'Rejected Stall', 'Suspended Stall'])->isEmpty())
                ->where('hasStalls', true));
    })->with([
        'guest' => [null],
        'shopper' => [fn () => User::factory()->create()],
        'seller' => [fn () => Store::factory()->approved()->create(['name' => 'Zzz own'])->user],
        'admin' => [fn () => User::factory()->admin()->create()],
    ]);

    it('shows newest first, with what each card needs', function () {
        $older = Store::factory()->approved()->withShippingFee()->create(['reviewed_at' => Carbon::now()->subWeek()]);
        $newer = Store::factory()->approved()->withShippingFee()->create(['reviewed_at' => Carbon::now()->subDay(), 'accepts_cod' => false]);
        Product::factory()->for($newer)->published()->create(['rating_count' => 2, 'rating_sum' => 9]);
        Product::factory()->for($newer)->published()->create(['rating_count' => 1, 'rating_sum' => 4]);
        Product::factory()->for($newer)->create(); // a draft: not counted

        $this->get('/stores')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stores.data.0.slug', $newer->slug)
                ->where('stores.data.0.products_count', 2)
                ->where('stores.data.0.rating', ['average' => 4.3, 'count' => 3])
                ->where('stores.data.0.cod', false)
                ->where('stores.data.1.slug', $older->slug)
                ->where('stores.data.1.products_count', 0)
                ->where('stores.data.1.rating', null)
                ->where('stores.data.1.cod', true));
    });

    it('labels a stall over the owing limit as online only too', function () {
        $store = owingStore(250000);

        $this->get('/stores')
            ->assertInertia(fn (Assert $page) => $page->where('stores.data.0.slug', $store->slug)->where('stores.data.0.cod', false));
    });

    it('searches by name', function () {
        Store::factory()->approved()->create(['name' => 'Luwad Studio']);
        Store::factory()->approved()->create(['name' => 'Habi Lane']);

        $this->get('/stores?q=luwad')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stores.total', 1)
                ->where('stores.data.0.name', 'Luwad Studio')
                ->where('filters.q', 'luwad'));
    });

    it('treats % and _ in a search as plain text', function () {
        Store::factory()->approved()->create(['name' => 'Habi Lane']);

        $this->get('/stores?q=%25')->assertInertia(fn (Assert $page) => $page->where('stores.total', 0));
    });

    it('filters by aisle, subcategories included, counting published products only', function () {
        $kitchen = Category::factory()->create(['slug' => 'kitchen-table']);
        $linen = Category::factory()->childOf($kitchen)->create();
        $bath = Category::factory()->create();

        $direct = Store::factory()->approved()->withShippingFee()->create(['name' => 'Direct']);
        Product::factory()->for($direct)->published()->create(['category_id' => $kitchen->id]);
        $sub = Store::factory()->approved()->withShippingFee()->create(['name' => 'Sub']);
        Product::factory()->for($sub)->published()->create(['category_id' => $linen->id]);
        $draftOnly = Store::factory()->approved()->withShippingFee()->create(['name' => 'Draft only']);
        Product::factory()->for($draftOnly)->create(['category_id' => $kitchen->id]);
        $other = Store::factory()->approved()->withShippingFee()->create(['name' => 'Other']);
        Product::factory()->for($other)->published()->create(['category_id' => $bath->id]);

        $this->get('/stores?category=kitchen-table')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stores.total', 2)
                ->where('stores.data', fn ($data) => collect($data)->pluck('name')->sort()->values()->all() === ['Direct', 'Sub'])
                ->where('category.slug', 'kitchen-table'));
    });

    it('ignores an unknown aisle', function () {
        Store::factory()->approved()->create();

        $this->get('/stores?category=no-such-aisle')
            ->assertInertia(fn (Assert $page) => $page->where('stores.total', 1)->where('category', null)->where('filters.category', ''));
    });

    it('pages 12 at a time', function () {
        Store::factory()->approved()->count(13)->create();

        $this->get('/stores?page=2')
            ->assertInertia(fn (Assert $page) => $page->where('stores.total', 13)->has('stores.data', 1))
            ->assertInertia(fn (Assert $page) => $page->where('meta.canonical', route('stores.index').'?page=2'));
    });

    it('tells "none yet" from "none match"', function () {
        $this->get('/stores')->assertInertia(fn (Assert $page) => $page->where('stores.total', 0)->where('hasStalls', false));

        Store::factory()->approved()->create(['name' => 'Habi Lane']);
        $this->get('/stores?q=zzz')->assertInertia(fn (Assert $page) => $page->where('stores.total', 0)->where('hasStalls', true));
    });

    it('keeps searches out of search engines', function () {
        Store::factory()->approved()->create();

        $this->get('/stores')->assertInertia(fn (Assert $page) => $page->where('meta.robots', null)->where('meta.canonical', route('stores.index')));
        $this->get('/stores?q=x')->assertInertia(fn (Assert $page) => $page->where('meta.robots', 'noindex, follow'));
    });

    it('is in the sitemap', function () {
        $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>'.route('stores.index').'</loc>', false);
    });
});

describe('the header’s main links', function () {
    it('know whether to offer Sell: only to people without a store', function (Closure $who, bool $hasStore) {
        $this->actingAs($who())->get('/')
            ->assertInertia(fn (Assert $page) => $hasStore
                ? $page->whereNot('auth.store', null)
                : $page->where('auth.store', null));
    })->with([
        'shopper' => [fn () => User::factory()->create(), false],
        'approved seller' => [fn () => Store::factory()->approved()->create()->user, true],
        'pending application' => [fn () => Store::factory()->create()->user, true],
        'suspended seller' => [fn () => Store::factory()->approved()->suspended()->create()->user, true],
    ]);

    it('offer Sell to guests', function () {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('auth.store', null));
    });
});
