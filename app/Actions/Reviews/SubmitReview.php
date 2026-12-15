<?php

namespace App\Actions\Reviews;

use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitReview
{
    /** Saves the review and refreshes the product's rating, once per item. */
    public function handle(User $user, OrderItem $item, int $rating, ?string $body): Review
    {
        return DB::transaction(function () use ($user, $item, $rating, $body) {
            // A second tab or a double submit: only the first review counts.
            $locked = OrderItem::query()->lockForUpdate()->findOrFail($item->id);
            if ($locked->review()->exists()) {
                throw ValidationException::withMessages(['rating' => 'You’ve already rated this.']);
            }

            $review = new Review(['rating' => $rating, 'body' => $body]);
            $review->product_id = $locked->product_id;
            $review->order_item_id = $locked->id;
            $review->user_id = $user->id;
            $review->save();

            $review->product->refreshRating();

            return $review;
        });
    }
}
