<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductUnpublished extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Product $product)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app = config('app.name');

        return (new MailMessage)
            ->subject("We took {$this->product->name} off the storefront")
            ->greeting("Hi {$notifiable->name},")
            ->line("Our team unpublished {$this->product->name} from your store, so shoppers can’t see it for now. Here’s why:")
            ->line($this->product->unpublished_reason)
            ->line('It’s in your drafts. Once you’ve fixed it, you can publish it again.')
            ->action('Edit the product', route('vendor.products.edit', $this->product))
            ->salutation("The {$app} team");
    }
}
