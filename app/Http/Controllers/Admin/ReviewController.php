<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Reviews\HideReview;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HideReviewRequest;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    public const TABS = ['all', 'low', 'hidden'];

    /** Every review, newest first: all visible, 1–2 stars, or hidden. */
    public function index(Request $request): Response
    {
        Gate::authorize('moderate', Review::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tab' => ['nullable', Rule::in(self::TABS)],
        ]);
        $search = trim($filters['q'] ?? '');
        $tab = $filters['tab'] ?? 'all';

        $scoped = fn (string $t) => Review::query()
            ->when($t === 'hidden', fn (Builder $q) => $q->whereNotNull('hidden_at'), fn (Builder $q) => $q->whereNull('hidden_at'))
            ->when($t === 'low', fn (Builder $q) => $q->where('rating', '<=', 2));

        $reviews = $scoped($tab)
            ->with('user', 'orderItem', 'product.store', 'hiddenBy')
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('body', 'like', '%'.$search.'%')
                ->orWhereHas('orderItem', fn (Builder $q) => $q->where('product_name', 'like', '%'.$search.'%'))
                ->orWhereHas('product.store', fn (Builder $q) => $q->where('name', 'like', '%'.$search.'%'))))
            ->latest()->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Admin/Reviews/Index', [
            'filters' => ['q' => $search, 'tab' => $tab],
            'counts' => collect(self::TABS)->mapWithKeys(fn (string $t) => [$t => $scoped($t)->count()]),
            'reviews' => [
                ...$reviews->toArray(),
                'data' => $reviews->getCollection()->map(fn (Review $r) => [
                    'id' => $r->id,
                    'product' => $r->orderItem->product_name,
                    'product_url' => $r->product->isVisible() ? route('products.show', $r->product->slug) : null,
                    'store' => $r->product->store->name,
                    'rating' => $r->rating,
                    'body' => $r->body,
                    'author' => $r->user?->publicName() ?? 'A former shopper',
                    'created_at' => $r->created_at->toIso8601String(),
                    'reply' => $r->reply,
                    'hidden' => $r->isHidden() ? [
                        'reason' => $r->hide_reason,
                        'by' => $r->hiddenBy?->name ?? 'A former staff member',
                        'at' => $r->hidden_at->toIso8601String(),
                    ] : null,
                    'can_hide' => $request->user()->can('hide', $r),
                ])->all(),
            ],
        ]);
    }

    public function hide(HideReviewRequest $request, Review $review, HideReview $hide): RedirectResponse
    {
        $hide($review, $request->user(), $request->validated('reason'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Review hidden. It no longer counts toward the rating.']);

        return back();
    }
}
