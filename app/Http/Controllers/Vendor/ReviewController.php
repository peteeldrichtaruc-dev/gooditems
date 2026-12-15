<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\ReviewReplyRequest;
use App\Models\Review;
use App\Notifications\ReviewReplied;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    public const TABS = ['all', 'unreplied'];

    /** The stall's reviews, newest first. Hidden reviews stay out. */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Review::class);

        $filters = $request->validate(['tab' => ['nullable', Rule::in(self::TABS)]]);
        $tab = $filters['tab'] ?? 'all';
        $user = $request->user();

        $base = fn () => Review::query()->visible()
            ->whereHas('product', fn (Builder $q) => $q->where('store_id', $user->store->id));

        $reviews = $base()
            ->when($tab === 'unreplied', fn (Builder $q) => $q->whereNull('reply'))
            ->with('user', 'orderItem.subOrder.order', 'product.store')
            ->latest()->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Vendor/Reviews/Index', [
            'tab' => $tab,
            'counts' => ['all' => $base()->count(), 'unreplied' => $base()->whereNull('reply')->count()],
            'replyMax' => ReviewReplyRequest::MAX,
            'reviews' => [
                ...$reviews->toArray(),
                'data' => $reviews->getCollection()->map(fn (Review $r) => [
                    'id' => $r->id,
                    'product' => $r->orderItem->product_name,
                    'product_url' => $r->product->isVisible() ? route('products.show', $r->product->slug) : null,
                    'rating' => $r->rating,
                    'body' => $r->body,
                    'author' => $r->user?->publicName() ?? 'A former shopper',
                    'created_at' => $r->created_at->timezone('Asia/Manila')->format('j M Y'),
                    'order_number' => $r->orderItem->subOrder->number,
                    'reply' => $r->reply,
                    'replied_at' => $r->replied_at?->timezone('Asia/Manila')->format('j M Y'),
                    'can_reply' => $user->can('reply', $r),
                ])->all(),
            ],
        ]);
    }

    /** One reply per review; the author is emailed. */
    public function reply(ReviewReplyRequest $request, Review $review): RedirectResponse
    {
        $review->load('product.store');
        Gate::authorize('reply', $review);

        DB::transaction(function () use ($review, $request) {
            $locked = Review::query()->lockForUpdate()->findOrFail($review->id);
            if ($locked->reply !== null) {
                throw ValidationException::withMessages(['reply' => 'This review already has a reply. Reload to see it.']);
            }
            $locked->forceFill(['reply' => $request->validated('reply'), 'replied_at' => now()])->save();
            $locked->load('product.store', 'orderItem', 'user');
            $locked->user?->notify(new ReviewReplied($locked));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Reply posted. The shopper will get an email.']);

        return back();
    }
}
