<?php

namespace App\Http\Controllers\Account;

use App\Actions\Reviews\SubmitReview;
use App\Enums\SubOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\ReviewRequest;
use App\Models\OrderItem;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    /** Things waiting for a rating, then the reviews you've written. */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $toRate = OrderItem::query()
            ->whereDoesntHave('review')
            ->whereNotNull('product_id')
            ->whereHas('subOrder', fn ($q) => $q->where('status', SubOrderStatus::Delivered)
                ->whereHas('order', fn ($o) => $o->where('user_id', $user->id)))
            ->whereHas('product.store', fn ($q) => $q->where('user_id', '!=', $user->id))
            ->with('subOrder', 'product.primaryImage', 'product.category.parent')
            ->latest('id')
            ->limit(20)
            ->get();

        $reviews = Review::query()
            ->where('user_id', $user->id)
            ->with('orderItem', 'product.primaryImage', 'product.category.parent', 'product.store')
            ->latest()
            ->paginate(20);

        return Inertia::render('Account/Reviews/Index', [
            'toRate' => $toRate->map(fn (OrderItem $i) => [
                'id' => $i->id,
                'name' => $i->product_name,
                'image_url' => $i->product?->primaryImage?->url(400),
                'category_icon' => ($i->product?->category?->icon ?? $i->product?->category?->parent?->icon)?->value,
                'delivered_at' => $i->subOrder->delivered_at?->timezone('Asia/Manila')->format('j M Y'),
            ])->values(),
            'reviews' => $reviews->through(fn (Review $r) => [
                'id' => $r->id,
                'name' => $r->orderItem->product_name,
                'slug' => $r->product->isVisible() ? $r->product->slug : null,
                'image_url' => $r->product->primaryImage?->url(400),
                'category_icon' => ($r->product->category?->icon ?? $r->product->category?->parent?->icon)?->value,
                'rating' => $r->rating,
                'body' => $r->body,
                'created_at' => $r->created_at->timezone('Asia/Manila')->format('j M Y'),
                'reply' => $r->reply,
                'store_name' => $r->product->store->name,
                'hidden_reason' => $r->isHidden() ? $r->hide_reason : null,
            ]),
        ]);
    }

    public function create(Request $request, OrderItem $item): Response
    {
        $this->loadForPolicy($item);
        Gate::authorize('create', [Review::class, $item]);

        return Inertia::render('Account/Reviews/Create', [
            'item' => [
                'id' => $item->id,
                'name' => $item->product_name,
                'image_url' => $item->product->primaryImage?->url(400),
                'category_icon' => ($item->product->category?->icon ?? $item->product->category?->parent?->icon)?->value,
                'store_name' => $item->product->store->name,
                'order_number' => $item->subOrder->order->number,
                'delivered_at' => $item->subOrder->delivered_at?->timezone('Asia/Manila')->format('j M Y'),
            ],
            'words' => Review::WORDS,
            'bodyMax' => Review::BODY_MAX,
        ]);
    }

    public function store(ReviewRequest $request, OrderItem $item, SubmitReview $submit): RedirectResponse
    {
        $this->loadForPolicy($item);
        Gate::authorize('create', [Review::class, $item]);

        $submit->handle($request->user(), $item, (int) $request->validated('rating'), $request->validated('body'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "Thanks for rating {$item->product_name}."]);

        return redirect()->route('account.orders.show', $item->subOrder->order->number);
    }

    private function loadForPolicy(OrderItem $item): void
    {
        $item->load('subOrder.order', 'review', 'product.store', 'product.primaryImage', 'product.category.parent');
    }
}
