<?php

use App\Models\Category;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 2, step 1: admins manage categories (one level deep); the storefront
| aisles come from them.
*/

beforeEach(fn () => Storage::fake('public'));

function categoryInput(array $overrides = []): array
{
    return ['name' => 'Coffee & pantry', 'slug' => 'coffee-pantry', 'parent_id' => null, 'blurb' => 'Beans, tablea, jams', 'icon' => 'coffee', ...$overrides];
}

describe('who can manage categories', function () {
    it('is open to admins', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/categories')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Categories/Index'));
    });

    it('is closed to everyone else', function (Closure $who) {
        $user = $who();
        $category = Category::factory()->create();

        foreach ([
            ['get', '/admin/categories'],
            ['get', '/admin/categories/create'],
            ['post', '/admin/categories'],
            ['get', "/admin/categories/{$category->id}/edit"],
            ['put', "/admin/categories/{$category->id}"],
            ['post', "/admin/categories/{$category->id}/move"],
            ['delete', "/admin/categories/{$category->id}"],
        ] as [$method, $url]) {
            $this->actingAs($user)->{$method}($url, categoryInput())->assertForbidden();
        }

        expect($category->fresh())->not->toBeNull();
    })->with([
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'customer' => [fn () => User::factory()->create()],
        'vendor' => [fn () => Store::factory()->approved()->create()->user],
    ]);

    it('sends guests to log in', function () {
        $this->get('/admin/categories')->assertRedirect('/login');
    });

    it('shows the Categories nav item to admins only', function () {
        $this->actingAs(User::factory()->admin()->create())->get('/admin')
            ->assertInertia(fn (Assert $page) => $page->where('auth.can.managePlatform', true));
        $this->actingAs(User::factory()->moderator()->create())->get('/admin')
            ->assertInertia(fn (Assert $page) => $page->where('auth.can.managePlatform', false));
    });
});

describe('the list', function () {
    it('lists top-level categories in order with their subcategories', function () {
        $second = Category::factory()->create(['name' => 'Bath & body', 'position' => 2]);
        $first = Category::factory()->create(['name' => 'Coffee & pantry', 'position' => 1]);
        Category::factory()->childOf($first)->create(['name' => 'Jams', 'position' => 2]);
        Category::factory()->childOf($first)->create(['name' => 'Coffee', 'position' => 1]);

        $this->actingAs(User::factory()->admin()->create())->get('/admin/categories')
            ->assertInertia(fn (Assert $page) => $page
                ->has('categories', 2)
                ->where('categories.0.name', 'Coffee & pantry')
                ->where('categories.0.children.0.name', 'Coffee')
                ->where('categories.0.children.1.name', 'Jams')
                ->where('categories.1.name', 'Bath & body')
                ->where('categories.1.children', []));
    });
});

describe('adding and editing', function () {
    it('adds a top-level category at the end, with an image', function () {
        Category::factory()->create(['position' => 1]);
        Category::factory()->create(['position' => 4]);

        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/categories', categoryInput(['image' => UploadedFile::fake()->image('c.jpg', 500, 500)]))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/categories')
            ->assertInertiaFlash('toast.message', 'Added Coffee & pantry.');

        $category = Category::where('slug', 'coffee-pantry')->firstOrFail();
        expect($category)
            ->parent_id->toBeNull()
            ->position->toBe(5)
            ->icon->value->toBe('coffee');
        Storage::disk('public')->assertExists($category->image_path);
    });

    it('adds a subcategory under a top-level category', function () {
        $parent = Category::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/categories', categoryInput(['name' => 'Coffee', 'slug' => 'coffee', 'parent_id' => $parent->id]))
            ->assertSessionHasNoErrors();

        expect(Category::where('slug', 'coffee')->first()->parent_id)->toBe($parent->id);
    });

    it('treats blank parent and icon as none', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/categories', categoryInput(['parent_id' => 0, 'icon' => '']))
            ->assertSessionHasNoErrors();

        expect(Category::first())->parent_id->toBeNull()->icon->toBeNull();
    });

    it('edits a category and replaces its image', function () {
        $category = Category::factory()->create(['image_path' => 'categories/old.jpg']);
        Storage::disk('public')->put('categories/old.jpg', 'old');

        $this->actingAs(User::factory()->admin()->create())
            ->put("/admin/categories/{$category->id}", categoryInput([
                'name' => 'Pantry',
                'image' => UploadedFile::fake()->image('n.jpg', 400, 400),
            ]))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Saved Pantry.');

        $category->refresh();
        expect($category->name)->toBe('Pantry');
        Storage::disk('public')->assertMissing('categories/old.jpg');
        Storage::disk('public')->assertExists($category->image_path);
    });

    it('moves a category under a new parent to the end of its siblings', function () {
        $parent = Category::factory()->create();
        Category::factory()->childOf($parent)->create(['position' => 3]);
        $category = Category::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put("/admin/categories/{$category->id}", categoryInput(['parent_id' => $parent->id]))
            ->assertSessionHasNoErrors();

        expect($category->fresh())->parent_id->toBe($parent->id)->position->toBe(4);
    });

    it('explains what it can’t take', function (Closure $input, string $field, string $message) {
        Category::factory()->create(['slug' => 'taken']);

        $this->actingAs(User::factory()->admin()->create())->from('/admin/categories/create')
            ->post('/admin/categories', categoryInput($input()))
            ->assertSessionHasErrors([$field => $message]);
    })->with([
        'no name' => [fn () => ['name' => ''], 'name', 'Enter a name for the category.'],
        'bad slug' => [fn () => ['slug' => 'Coffee Pantry!'], 'slug', 'Use only lowercase letters, numbers and single hyphens, like coffee-pantry.'],
        'taken slug' => [fn () => ['slug' => 'taken'], 'slug', 'Another category has this web address. Try a more specific one.'],
        'unknown icon' => [fn () => ['icon' => 'rocket'], 'icon', 'Choose one of the icons in the list.'],
        'parent is a subcategory' => [
            fn () => ['parent_id' => Category::factory()->childOf(Category::factory()->create())->create()->id],
            'parent_id',
            'Choose a top-level category as the parent. Categories go one level deep.',
        ],
        'small image' => [fn () => ['image' => UploadedFile::fake()->image('s.jpg', 200, 200)], 'image', 'The image needs to be at least 400 × 400 pixels.'],
    ]);

    it('keeps a category with subcategories at the top level', function () {
        $category = Category::factory()->create();
        Category::factory()->childOf($category)->create();
        $other = Category::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put("/admin/categories/{$category->id}", categoryInput(['parent_id' => $other->id]))
            ->assertSessionHasErrors(['parent_id' => 'This category has its own subcategories, so it can’t go under another one. Move them first.']);

        expect($category->fresh()->parent_id)->toBeNull();
    });

    it('refuses to make a category its own parent', function () {
        $category = Category::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put("/admin/categories/{$category->id}", categoryInput(['parent_id' => $category->id]))
            ->assertSessionHasErrors(['parent_id' => 'A category can’t be its own parent.']);
    });

    it('lets a category keep its own slug', function () {
        $category = Category::factory()->create(['slug' => 'coffee-pantry']);

        $this->actingAs(User::factory()->admin()->create())
            ->put("/admin/categories/{$category->id}", categoryInput())
            ->assertSessionHasNoErrors();
    });
});

describe('ordering', function () {
    it('swaps a category with its neighbour and keeps positions tidy', function () {
        $a = Category::factory()->create(['position' => 1]);
        $b = Category::factory()->create(['position' => 5]);
        $c = Category::factory()->create(['position' => 9]);

        $this->actingAs(User::factory()->admin()->create())
            ->post("/admin/categories/{$c->id}/move", ['direction' => 'up'])
            ->assertRedirect();

        expect([$a->fresh()->position, $c->fresh()->position, $b->fresh()->position])->toBe([1, 2, 3]);
    });

    it('moves subcategories only among their siblings', function () {
        $parent = Category::factory()->create(['position' => 1]);
        $top = Category::factory()->create(['position' => 2]);
        $x = Category::factory()->childOf($parent)->create(['position' => 1]);
        $y = Category::factory()->childOf($parent)->create(['position' => 2]);

        $this->actingAs(User::factory()->admin()->create())
            ->post("/admin/categories/{$x->id}/move", ['direction' => 'down']);

        expect([$y->fresh()->position, $x->fresh()->position, $top->fresh()->position])->toBe([1, 2, 2]);
    });

    it('does nothing past either end', function () {
        $a = Category::factory()->create(['position' => 1]);
        Category::factory()->create(['position' => 2]);

        $this->actingAs(User::factory()->admin()->create())
            ->post("/admin/categories/{$a->id}/move", ['direction' => 'up']);

        expect($a->fresh()->position)->toBe(1);
    });

    it('rejects an unknown direction', function () {
        $a = Category::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post("/admin/categories/{$a->id}/move", ['direction' => 'sideways'])
            ->assertSessionHasErrors('direction');
    });
});

describe('deleting', function () {
    it('deletes an empty category and its image', function () {
        $category = Category::factory()->create(['image_path' => 'categories/x.jpg']);
        Storage::disk('public')->put('categories/x.jpg', 'x');

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/admin/categories/{$category->id}")
            ->assertRedirect('/admin/categories')
            ->assertInertiaFlash('toast.message', "Deleted {$category->name}.");

        expect($category->fresh())->toBeNull();
        Storage::disk('public')->assertMissing('categories/x.jpg');
    });

    it('refuses while it has subcategories, and says why', function () {
        $category = Category::factory()->create(['name' => 'Pantry']);
        Category::factory()->childOf($category)->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/admin/categories/{$category->id}")
            ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Pantry has 2 subcategories. Move or delete them first.']);

        expect($category->fresh())->not->toBeNull();
    });
});

describe('the storefront aisles', function () {
    it('shares top-level categories in order, without subcategories', function () {
        $bath = Category::factory()->create(['name' => 'Bath & body', 'slug' => 'bath-body', 'icon' => 'bath', 'blurb' => 'Soap', 'position' => 2]);
        $coffee = Category::factory()->create(['name' => 'Coffee & pantry', 'slug' => 'coffee-pantry', 'position' => 1]);
        Category::factory()->childOf($coffee)->create();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('navCategories', 2)
            ->where('navCategories.0', ['slug' => 'coffee-pantry', 'name' => 'Coffee & pantry', 'blurb' => null, 'icon' => null])
            ->where('navCategories.1', ['slug' => 'bath-body', 'name' => 'Bath & body', 'blurb' => 'Soap', 'icon' => 'bath']));
    });
});
