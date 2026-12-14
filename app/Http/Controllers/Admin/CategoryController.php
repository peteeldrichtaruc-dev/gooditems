<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryIcon;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admins manage the category tree (one level deep): list, create, edit, order
 * among siblings and delete empty ones.
 */
class CategoryController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Category::class);

        $categories = Category::query()->topLevel()->ordered()->with('children')->get();

        return Inertia::render('Admin/Categories/Index', [
            'categories' => $categories->map(fn (Category $category) => [
                ...$this->row($category),
                'children' => $category->children->map(fn (Category $child) => $this->row($child))->all(),
            ])->all(),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Category::class);

        return Inertia::render('Admin/Categories/Form', [
            'category' => null,
            'parentOptions' => $this->parentOptions(),
            'iconOptions' => $this->iconOptions(),
            'defaultParentId' => $request->integer('parent') ?: null,
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = new Category($request->safe()->except('image'));
        $category->position = $this->nextPosition($category->parent_id);
        $category->image_path = $request->file('image')?->store('categories', 'public');
        $category->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Added {$category->name}."]);

        return to_route('admin.categories.index');
    }

    public function edit(Category $category): Response
    {
        Gate::authorize('update', $category);

        $category->loadCount('children');

        return Inertia::render('Admin/Categories/Form', [
            'category' => [
                ...$this->row($category),
                'image_url' => $category->imageUrl(),
                'children_count' => $category->children_count,
            ],
            'parentOptions' => $this->parentOptions(except: $category),
            'iconOptions' => $this->iconOptions(),
            'defaultParentId' => null,
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $movedParent = (int) $category->parent_id !== (int) $request->validated('parent_id');

        $category->fill($request->safe()->except('image'));

        if ($movedParent) {
            // Joining new siblings: go to the end of that list.
            $category->position = $this->nextPosition($category->parent_id);
        }

        if ($request->hasFile('image')) {
            $old = $category->image_path;
            $category->image_path = $request->file('image')->store('categories', 'public');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }

        $category->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Saved {$category->name}."]);

        return to_route('admin.categories.index');
    }

    /** Swap with the neighbour above or below among siblings. */
    public function move(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];

        DB::transaction(function () use ($category, $direction) {
            $siblings = Category::siblingsOf($category->parent_id)->ordered()->lockForUpdate()->get()->values();
            $index = $siblings->search(fn (Category $c) => $c->id === $category->id);
            $swapWith = $direction === 'up' ? $index - 1 : $index + 1;

            if ($index === false || ! $siblings->has($swapWith)) {
                return;
            }

            // Renumber the whole sibling list so positions stay 1..n.
            $ordered = $siblings->all();
            [$ordered[$index], $ordered[$swapWith]] = [$ordered[$swapWith], $ordered[$index]];
            foreach ($ordered as $position => $sibling) {
                $sibling->forceFill(['position' => $position + 1])->saveQuietly();
            }
        });

        return back();
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $children = $category->children()->count();

        if ($children > 0) {
            Inertia::flash('toast', ['type' => 'error', 'message' => "{$category->name} has {$children} ".str('subcategory')->plural($children).'. Move or delete '.($children === 1 ? 'it' : 'them').' first.']);

            return back();
        }

        $products = $category->products()->count();

        if ($products > 0) {
            Inertia::flash('toast', ['type' => 'error', 'message' => "{$category->name} has {$products} ".str('product')->plural($products).'. Sellers need to move '.($products === 1 ? 'it' : 'them').' to another category first.']);

            return back();
        }

        $category->delete();
        if ($category->image_path) {
            Storage::disk('public')->delete($category->image_path);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Deleted {$category->name}."]);

        return to_route('admin.categories.index');
    }

    /** @return array<string, mixed> */
    private function row(Category $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'blurb' => $category->blurb,
            'icon' => $category->icon?->value,
            'parent_id' => $category->parent_id,
        ];
    }

    /** @return list<array{value: int, label: string}> */
    private function parentOptions(?Category $except = null): array
    {
        return Category::query()->topLevel()->ordered()
            ->when($except, fn ($query) => $query->whereKeyNot($except->id))
            ->get(['id', 'name'])
            ->map(fn (Category $c) => ['value' => $c->id, 'label' => $c->name])
            ->all();
    }

    /** @return list<array{value: string, label: string}> */
    private function iconOptions(): array
    {
        return array_map(fn (CategoryIcon $icon) => ['value' => $icon->value, 'label' => $icon->label()], CategoryIcon::cases());
    }

    private function nextPosition(?int $parentId): int
    {
        return ((int) Category::siblingsOf($parentId)->max('position')) + 1;
    }
}
