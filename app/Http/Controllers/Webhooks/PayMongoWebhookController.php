<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\Payments\MarkOrderPaid;
use App\Http\Controllers\Controller;
use App\Models\Refund;
use App\Models\WebhookEvent;
use App\Support\PayMongoSignature;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * PayMongo's events. Only a correctly signed event counts. Each event id is
 * handled once (PayMongo may deliver more than once), and anything we don't
 * act on is still acknowledged so PayMongo stops retrying.
 */
class PayMongoWebhookController extends Controller
{
    public function __invoke(Request $request, MarkOrderPaid $markPaid): JsonResponse
    {
        $body = $request->getContent();

        if (! PayMongoSignature::valid(
            $request->header('Paymongo-Signature'),
            $body,
            config('services.paymongo.webhook_secret'),
            config('services.paymongo.webhook_tolerance'),
        )) {
            Log::warning('PayMongo: webhook with a bad signature refused');

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $event = json_decode($body, true);
        $eventId = data_get($event, 'data.id');
        $type = data_get($event, 'data.attributes.type');

        if (! is_string($eventId) || ! is_string($type)) {
            return response()->json(['message' => 'Not an event.'], 422);
        }

        try {
            DB::transaction(function () use ($eventId, $type, $event, $markPaid) {
                WebhookEvent::create(['provider' => 'paymongo', 'event_id' => $eventId, 'type' => $type]);

                match ($type) {
                    'checkout_session.payment.paid' => $markPaid((array) data_get($event, 'data.attributes.data')),
                    'payment.refund.updated' => $this->refundUpdated((array) data_get($event, 'data.attributes.data')),
                    default => null, // acknowledged, nothing to do
                };
            });
        } catch (UniqueConstraintViolationException) {
            // Seen this event already.
        }

        return response()->json(['received' => true]);
    }

    /** PayMongo finished (or failed) a refund we sent. @param array<string, mixed> $refund */
    private function refundUpdated(array $refund): void
    {
        $status = data_get($refund, 'attributes.status');
        if (! in_array($status, ['succeeded', 'processing', 'failed'], true)) {
            return;
        }

        $updated = Refund::query()->where('provider_refund_id', data_get($refund, 'id'))->update(['status' => $status]);
        if ($updated && $status === 'failed') {
            Log::error('PayMongo: a refund failed', ['refund' => data_get($refund, 'id')]);
        }
    }
}
