<?php

namespace App\Services;

use App\Exceptions\PayMongoRefused;
use App\Exceptions\PayMongoUnavailable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SubOrder;
use App\Support\OnlinePaymentMethods;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * The few PayMongo calls Gooditems makes, over Laravel's HTTP client.
 * Amounts are centavos, as PayMongo expects. Failures throw
 * PayMongoUnavailable so callers can show a plain message.
 */
class PayMongo
{
    /**
     * Opens a hosted checkout for an order: its items, plus one line per
     * stall's shipping, so PayMongo's page adds up to the order total.
     *
     * @return array{id: string, checkout_url: string}
     */
    public function createCheckoutSession(Order $order, string $successUrl, string $cancelUrl): array
    {
        $order->loadMissing('subOrders.store', 'subOrders.items');

        $lines = [];
        foreach ($order->subOrders as $subOrder) {
            /** @var SubOrder $subOrder */
            foreach ($subOrder->items as $item) {
                /** @var OrderItem $item */
                $lines[] = [
                    'name' => $item->product_name,
                    'amount' => $item->unit_price_cents,
                    'currency' => 'PHP',
                    'quantity' => $item->quantity,
                ];
            }
            if ($subOrder->shipping_cents > 0) {
                $lines[] = [
                    'name' => "Shipping from {$subOrder->store->name}",
                    'amount' => $subOrder->shipping_cents,
                    'currency' => 'PHP',
                    'quantity' => 1,
                ];
            }
        }

        $data = $this->send('post', 'checkout_sessions', [
            'data' => ['attributes' => [
                'line_items' => $lines,
                'payment_method_types' => OnlinePaymentMethods::codes(),
                'reference_number' => $order->number,
                'description' => config('app.name')." order {$order->number}",
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'send_email_receipt' => false,
                'show_line_items' => true,
                'metadata' => ['order_number' => $order->number],
            ]],
        ]);

        return [
            'id' => (string) data_get($data, 'data.id'),
            'checkout_url' => (string) data_get($data, 'data.attributes.checkout_url'),
        ];
    }

    /**
     * Closes an unpaid checkout so it can't be paid any more. Returns false
     * when PayMongo refuses (already paid, expired, or a payment in progress).
     */
    public function expireCheckoutSession(string $id): bool
    {
        try {
            $this->send('post', "checkout_sessions/{$id}/expire");

            return true;
        } catch (PayMongoRefused) {
            return false;
        }
    }

    /** @return array<string, mixed> the checkout_session resource */
    public function getCheckoutSession(string $id): array
    {
        return (array) data_get($this->send('get', "checkout_sessions/{$id}"), 'data');
    }

    /**
     * Sends money back for a paid payment (all or part of it).
     *
     * @return array{id: string, status: string}
     */
    public function refund(string $paymentId, int $amount, string $notes): array
    {
        $data = $this->send('post', 'refunds', [
            'data' => ['attributes' => [
                'amount' => $amount,
                'payment_id' => $paymentId,
                'reason' => 'others',
                'notes' => $notes,
            ]],
        ]);

        return [
            'id' => (string) data_get($data, 'data.id'),
            'status' => (string) data_get($data, 'data.attributes.status', 'pending'),
        ];
    }

    /** @return array<string, mixed> */
    private function send(string $method, string $path, array $body = []): array
    {
        try {
            $response = $this->client()->{$method}($path, $body);
        } catch (ConnectionException $e) {
            throw new PayMongoUnavailable('PayMongo could not be reached.', previous: $e);
        }

        if ($response->clientError() && $response->status() !== 401 && $response->status() !== 429) {
            throw new PayMongoRefused("PayMongo {$path} refused ({$response->status()}): ".$response->body());
        }

        if ($response->failed()) {
            report(new PayMongoUnavailable("PayMongo {$path} answered {$response->status()}: ".$response->body()));
            throw new PayMongoUnavailable("PayMongo {$path} answered {$response->status()}.");
        }

        return $response->json() ?? [];
    }

    private function client(): PendingRequest
    {
        $key = config('services.paymongo.secret_key');
        if (! $key) {
            throw new PayMongoUnavailable('PAYMONGO_SECRET_KEY is not set.');
        }

        return Http::baseUrl(config('services.paymongo.base_url'))
            ->withBasicAuth($key, '')
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->connectTimeout(5);
    }
}
