<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Support\OnlinePaymentMethods;
use App\Support\PayMongoSignature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Local testing: PayMongo can't reach gooditems.test, so this sends the app
 * the signed "checkout_session.payment.paid" event PayMongo would send, through
 * the real webhook route (signature check included).
 */
class SimulatePayMongoPayment extends Command
{
    protected $signature = 'paymongo:simulate
        {order : The order number, like GI-261215-7K3Q}
        {--method=gcash : One of the enabled methods (PAYMONGO_METHODS), like gcash, paymaya or card}';

    protected $description = 'Send the app a signed PayMongo "paid" webhook for an online order (local only)';

    public function handle(Kernel $kernel): int
    {
        if (app()->isProduction()) {
            $this->error('Not in production.');

            return self::FAILURE;
        }

        $secret = config('services.paymongo.webhook_secret');
        if (! $secret) {
            $this->error('Set PAYMONGO_WEBHOOK_SECRET in .env first (any value works locally), then restart app and queue.');

            return self::FAILURE;
        }

        $order = Order::with('payment')->where('number', $this->argument('order'))->first();
        if (! $order?->payment?->checkout_session_id) {
            $this->error('No online order with a PayMongo checkout has that number.');

            return self::FAILURE;
        }

        if (! in_array($this->option('method'), OnlinePaymentMethods::codes(), true)) {
            $this->error('Use one of the enabled methods: '.implode(', ', OnlinePaymentMethods::codes()).'.');

            return self::FAILURE;
        }

        $body = json_encode(self::paidEvent($order, (string) $this->option('method')), JSON_THROW_ON_ERROR);
        $request = Request::create(route('webhooks.paymongo', absolute: false), 'POST', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYMONGO_SIGNATURE' => PayMongoSignature::sign($body, $secret, time()),
        ], content: $body);

        $response = $kernel->handle($request);
        $this->line("Webhook answered {$response->getStatusCode()}: {$response->getContent()}");
        $order->refresh();
        $this->info("Order {$order->number} is now: {$order->payment_status->label()}.");

        return $response->isSuccessful() ? self::SUCCESS : self::FAILURE;
    }

    /** The shape of PayMongo's event, trimmed to what the app reads. @return array<string, mixed> */
    public static function paidEvent(Order $order, string $method = 'gcash', ?int $amount = null): array
    {
        return ['data' => [
            'id' => 'evt_'.Str::random(24),
            'type' => 'event',
            'attributes' => [
                'type' => 'checkout_session.payment.paid',
                'livemode' => false,
                'data' => [
                    'id' => $order->payment->checkout_session_id,
                    'type' => 'checkout_session',
                    'attributes' => [
                        'reference_number' => $order->number,
                        'payment_method_used' => $method,
                        'payments' => [[
                            'id' => 'pay_'.Str::random(24),
                            'type' => 'payment',
                            'attributes' => [
                                'amount' => $amount ?? $order->total_cents,
                                'currency' => 'PHP',
                                'status' => 'paid',
                                'source' => ['type' => $method],
                            ],
                        ]],
                    ],
                ],
            ],
        ]];
    }
}
