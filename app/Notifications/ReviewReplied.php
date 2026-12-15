<?php

namespace App\Notifications;

use App\Models\Review;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the review's author when the stall replies. */
class ReviewReplied extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Review $review)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app = config('app.name');
        $store = $this->review->product->store->name;
        $product = $this->review->product;
        $mail = (new MailMessage)
            ->subject("{$store} replied to your rating")
            ->greeting("Hi {$notifiable->name},")
            ->line("{$store} replied to your rating of {$this->review->orderItem->product_name}:")
            ->line("> {$this->review->reply}");

        return ($product->isVisible()
            ? $mail->action('See it on the product page', route('products.show', $product->slug).'#reviews')
            : $mail->action('See your reviews', route('account.reviews.index')))
            ->line('Replies can’t be answered on the site. If something’s wrong with your order, contact the stall directly.')
            ->salutation("The {$app} team");
    }
}
