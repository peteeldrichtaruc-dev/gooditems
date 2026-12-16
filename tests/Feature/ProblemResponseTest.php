<?php

use App\Enums\ProblemResolution;
use App\Enums\ProblemStatus;
use App\Enums\StoreStatus;
use App\Enums\UserRole;
use App\Jobs\SendRefund;
use App\Models\ProblemReport;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Store;
use App\Models\SubOrder;
use App\Models\User;
use App\Notifications\ProblemEscalatedToStall;
use App\Notifications\ProblemUpdated;
use App\Services\PayMongo;
use App\Support\StoreEarnings;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * The stall's side of a problem report: refunds (full and partial, online and
 * Cash on Delivery), replacements, returns, declines, and the job that hands
 * overdue reports to staff. The parcel from parcelToReport(): 2 mugs at ₱250
 * and a bowl at ₱300, ₱100 shipping, 10% commission (₱80).
 */
const PAYMONGO_REFUNDS = 'https://api.paymongo.com/v1/refunds';

beforeEach(function () {
    Notification::fake();
    config(['services.paymongo.secret_key' => 'sk_test_x']);
});

/** An open report on one mug (or the given lines: order item index => quantity). */
function openReportOn(SubOrder $parcel, array $lines = [0 => 1], array $attributes = []): ProblemReport
{
    $report = ProblemReport::factory()->for($parcel)->create($attributes);
    foreach ($lines as $index => $quantity) {
        $report->items()->create(['order_item_id' => $parcel->items[$index]->id, 'quantity' => $quantity]);
    }

    return $report;
}

function stallOwner(SubOrder $parcel): User
{
    return $parcel->store->user;
}

describe('who can see and answer reports', function () {
    it('sends guests to sign in', function () {
        $report = openReportOn(parcelToReport());

        $this->get(route('vendor.problems.index'))->assertRedirect(route('login'));
        $this->get(route('vendor.problems.show', $report))->assertRedirect(route('login'));
    });

    it('keeps them from shoppers, other stalls and staff', function (string $who) {
        $parcel = parcelToReport();
        $report = openReportOn($parcel);
        $user = match ($who) {
            'shopper' => $parcel->order->user,
            'other seller' => Store::factory()->approved()->create()->user,
            'moderator' => User::factory()->create(['role' => UserRole::Moderator]),
            'admin' => User::factory()->create(['role' => UserRole::Admin]),
        };

        $this->actingAs($user)->get(route('vendor.problems.show', $report))->assertForbidden();
        $this->actingAs($user)->post(route('vendor.problems.decline', $report), ['note' => 'Not something we cover, sorry.'])->assertForbidden();
        expect($report->fresh()->status)->toBe(ProblemStatus::Open);
    })->with(['shopper', 'other seller', 'moderator', 'admin']);

    it('lists only the stall’s own reports, soonest deadline first', function () {
        $parcel = parcelToReport();
        $later = openReportOn($parcel, attributes: ['reply_due_at' => now()->addDays(2)]);
        $sooner = openReportOn(parcelToReport(store: $parcel->store), attributes: ['reply_due_at' => now()->addHour()]);
        openReportOn(parcelToReport()); // another stall's

        $this->actingAs(stallOwner($parcel))->get(route('vendor.problems.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vendor/Problems/Index')
                ->where('counts.open', 2)
                ->where('reports.data.0.id', $sooner->id)
                ->where('reports.data.1.id', $later->id)
                ->where('reports.data.0.items', '1 × Stoneware mug'));
    });

    it('shows the shopper’s refund account in full to the stall, with the count in the menu', function () {
        $parcel = parcelToReport();
        $report = openReportOn($parcel, attributes: [
            'refund_account_type' => 'gcash', 'refund_account_name' => 'Ana Reyes', 'refund_account_number' => '09171234567',
        ]);

        $this->actingAs(stallOwner($parcel))->get(route('vendor.problems.show', $report))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vendor/Problems/Show')
                ->where('report.refund_account.number', '09171234567')
                ->where('report.refund_to', null)
                ->where('report.refundable.total_cents', 90000)
                ->where('can.respond', true)
                ->where('vendorCounts.openProblems', 1));
    });

    it('puts the report at the top of the stall’s order page', function () {
        $parcel = parcelToReport();
        $report = openReportOn($parcel);

        $this->actingAs(stallOwner($parcel))->get(route('vendor.orders.show', $parcel->number))
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.problem.id', $report->id)
                ->where('order.problem.needs_you', true));
    });

    it('lets a suspended stall still answer', function () {
        $parcel = parcelToReport();
        $report = openReportOn($parcel);
        $parcel->store->update(['status' => StoreStatus::Suspended]);

        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.decline', $report), ['note' => 'The cup was fine when it left us.'])
            ->assertRedirect(route('vendor.problems.show', $report));
        expect($report->fresh()->resolution)->toBe(ProblemResolution::Declined);
    });

    it('refuses replies once it’s with staff or resolved', function (string $status) {
        $parcel = parcelToReport();
        $report = openReportOn($parcel, attributes: ['status' => $status]);

        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.refund', $report), ['type' => 'full', 'method' => 'gcash', 'reference' => '1234567'])
            ->assertForbidden();
        expect(Refund::count())->toBe(0);
    })->with(['escalated', 'resolved']);
});

describe('Cash on Delivery refunds', function () {
    it('records a full refund with shipping, returns all the commission and emails the shopper', function () {
        $parcel = parcelToReport();
        $report = openReportOn($parcel);
        $owner = stallOwner($parcel);
        $before = StoreEarnings::summary($parcel->store);

        $this->actingAs($owner)->post(route('vendor.problems.refund', $report), [
            'type' => 'full', 'method' => 'gcash', 'reference' => ' 0042 1188 ', 'note' => 'So sorry about the mug.',
        ])->assertRedirect(route('vendor.problems.show', $report));

        $refund = Refund::sole();
        expect($refund->only('amount_cents', 'items_cents', 'shipping_cents', 'commission_returned_cents', 'method', 'reference', 'status', 'reason'))
            ->toBe(['amount_cents' => 90000, 'items_cents' => 80000, 'shipping_cents' => 10000, 'commission_returned_cents' => 8000,
                'method' => 'gcash', 'reference' => '0042 1188', 'status' => 'sent', 'reason' => Refund::PROBLEM_REPORTED])
            ->and($report->fresh()->only('status', 'resolution', 'stall_response'))
            ->toBe(['status' => ProblemStatus::Resolved, 'resolution' => ProblemResolution::Refunded, 'stall_response' => 'refund']);

        // The stall paid the shopper itself; only the commission comes back.
        $after = StoreEarnings::summary($parcel->store);
        expect($after['cod_owed_cents'])->toBe($before['cod_owed_cents'] - 8000)
            ->and($after['balance_cents'])->toBe($before['balance_cents'] + 8000)
            ->and($after['refunded_cents'])->toBe(90000);

        Notification::assertSentTo($parcel->order->user, ProblemUpdated::class, function (ProblemUpdated $n) use ($parcel) {
            $mail = $n->toMail($parcel->order->user);

            return $n->event === ProblemUpdated::REFUNDED && str_contains(implode(' ', $mail->introLines), '₱900.00')
                && str_contains(implode(' ', $mail->introLines), 'reference 0042 1188');
        });
        Http::assertNothingSent();
    });

    it('records a partial refund of the items only, with commission in proportion', function () {
        $parcel = parcelToReport();
        $report = openReportOn($parcel);

        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.refund', $report), [
            'type' => 'partial', 'amount' => '₱250', 'method' => 'bank', 'reference' => 'BDO-55120', 'note' => 'Refunding the cracked mug.',
        ])->assertRedirect();

        expect(Refund::sole()->only('amount_cents', 'items_cents', 'shipping_cents', 'commission_returned_cents'))
            ->toBe(['amount_cents' => 25000, 'items_cents' => 25000, 'shipping_cents' => 0, 'commission_returned_cents' => 2500])
            ->and($report->fresh()->resolution)->toBe(ProblemResolution::PartiallyRefunded);
    });

    it('never refunds more than what’s left of the items', function () {
        $parcel = parcelToReport();
        $report = openReportOn($parcel);

        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.refund', $report), [
            'type' => 'partial', 'amount' => '800.01', 'method' => 'gcash', 'reference' => '1234567', 'note' => 'Refunding the lot.',
        ])->assertSessionHasErrors(['amount' => 'Enter up to ₱800.00, what’s left of the items.']);

        expect(Refund::count())->toBe(0)->and($report->fresh()->status)->toBe(ProblemStatus::Open);
    });

    it('needs how it was sent and a reference', function () {
        $parcel = parcelToReport();
        $report = openReportOn($parcel);

        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.refund', $report), ['type' => 'partial'])
            ->assertSessionHasErrors([
                'amount' => 'Enter how much to refund, like 250.',
                'method' => 'Choose how you sent it: GCash or bank transfer.',
                'reference' => 'Enter the reference number from your GCash or bank receipt.',
                'note' => 'Tell the shopper what this partial refund covers.',
            ]);
    });

    it('counts earlier refunds against what’s left, and a later full refund takes the rest', function () {
        $parcel = parcelToReport();
        $first = openReportOn($parcel);
        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.refund', $first), [
            'type' => 'partial', 'amount' => '250', 'method' => 'gcash', 'reference' => '1111111', 'note' => 'The cracked mug.',
        ]);

        $second = openReportOn($parcel, [1 => 1]);
        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.refund', $second), [
            'type' => 'full', 'method' => 'gcash', 'reference' => '2222222',
        ])->assertRedirect();

        $last = Refund::query()->latest('id')->first();
        expect($last->only('items_cents', 'shipping_cents', 'commission_returned_cents'))
            ->toBe(['items_cents' => 55000, 'shipping_cents' => 10000, 'commission_returned_cents' => 5500])
            ->and((int) Refund::sum('commission_returned_cents'))->toBe(8000)
            ->and((int) Refund::sum('amount_cents'))->toBe(90000);
    });
});

describe('online refunds', function () {
    it('sends a full refund to PayMongo once and takes the stall’s share off its balance', function () {
        Http::fake([PAYMONGO_REFUNDS => Http::response(['data' => ['id' => 'ref_p1', 'attributes' => ['status' => 'pending']]])]);
        $parcel = parcelToReport(online: true);
        $report = openReportOn($parcel);
        $before = StoreEarnings::summary($parcel->store);

        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.refund', $report), ['type' => 'full'])
            ->assertRedirect(route('vendor.problems.show', $report));

        Http::assertSentCount(1);
        Http::assertSent(fn (HttpRequest $r) => $r['data']['attributes']['amount'] === 90000
            && $r['data']['attributes']['payment_id'] === $parcel->order->payment->provider_payment_id);
        expect(Refund::sole()->only('method', 'status', 'provider_refund_id', 'commission_returned_cents'))
            ->toBe(['method' => 'paymongo', 'status' => 'processing', 'provider_refund_id' => 'ref_p1', 'commission_returned_cents' => 8000]);

        $after = StoreEarnings::summary($parcel->store);
        expect($after['available_cents'])->toBe($before['available_cents'] - 82000);

        // Sending the job again does nothing.
        (new SendRefund(Refund::sole()))->handle(app(PayMongo::class));
        Http::assertSentCount(1);
    });

    it('needs no method or reference', function () {
        Queue::fake();
        $parcel = parcelToReport(online: true);
        $report = openReportOn($parcel);

        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.refund', $report), ['type' => 'partial', 'amount' => '300', 'note' => 'The bowl.'])
            ->assertSessionHasNoErrors();

        Queue::assertPushed(SendRefund::class, 1);
        expect(Refund::sole()->amount_cents)->toBe(30000);
    });
});

describe('replacements, returns and declines', function () {
    it('sends a replacement from stock', function () {
        $parcel = parcelToReport();
        $report = openReportOn($parcel, [0 => 2]);
        $mug = Product::find($parcel->items[0]->product_id);
        $mug->update(['stock' => 5]);

        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.replace', $report), [
            'courier' => 'LBC', 'tracking_number' => 'lbc 1234 5678',
        ])->assertRedirect();

        expect($mug->fresh()->stock)->toBe(3)
            ->and($report->fresh()->only('resolution', 'replacement_courier', 'replacement_tracking'))
            ->toBe(['resolution' => ProblemResolution::Replaced, 'replacement_courier' => 'LBC', 'replacement_tracking' => 'LBC12345678']);
        Notification::assertSentTo($parcel->order->user, ProblemUpdated::class, fn (ProblemUpdated $n) => $n->event === ProblemUpdated::REPLACED);
    });

    it('refuses a replacement when there isn’t enough stock', function () {
        $parcel = parcelToReport();
        $report = openReportOn($parcel, [0 => 2]);
        Product::find($parcel->items[0]->product_id)->update(['stock' => 1]);

        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.replace', $report), ['courier' => 'LBC', 'tracking_number' => 'LBC12345678'])
            ->assertSessionHasErrors(['courier' => 'There isn’t enough Stoneware mug in stock for a replacement. Refund it instead.']);

        expect($report->fresh()->status)->toBe(ProblemStatus::Open);
    });

    it('asks for the item back, then refunds once it’s marked received and restocked', function () {
        $parcel = parcelToReport();
        $report = openReportOn($parcel);
        $owner = stallOwner($parcel);
        $mug = Product::find($parcel->items[0]->product_id);
        $stock = $mug->stock;

        $this->actingAs($owner)->post(route('vendor.problems.return', $report), ['note' => 'Our rider picks it up Thursday morning.'])->assertRedirect();
        expect($report->fresh()->status)->toBe(ProblemStatus::AwaitingReturn);
        Notification::assertSentTo($parcel->order->user, ProblemUpdated::class, fn (ProblemUpdated $n) => $n->event === ProblemUpdated::RETURN_REQUESTED);

        // Not before it's back.
        $this->actingAs($owner)->post(route('vendor.problems.refund', $report), ['type' => 'full', 'method' => 'gcash', 'reference' => '1234567'])
            ->assertSessionHasErrors('status');

        $this->actingAs($owner)->post(route('vendor.problems.received', $report), ['restock' => true])->assertRedirect();
        expect($mug->fresh()->stock)->toBe($stock + 1);

        $this->actingAs($owner)->post(route('vendor.problems.refund', $report), ['type' => 'full', 'method' => 'gcash', 'reference' => '1234567'])
            ->assertSessionHasNoErrors();
        expect($report->fresh()->only('status', 'resolution', 'stall_response'))
            ->toBe(['status' => ProblemStatus::Resolved, 'resolution' => ProblemResolution::Refunded, 'stall_response' => 'return']);
    });

    it('can’t decline or ask again while a return is on its way', function () {
        $parcel = parcelToReport();
        $report = openReportOn($parcel, attributes: ['status' => ProblemStatus::AwaitingReturn, 'return_requested_at' => now()]);

        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.decline', $report), ['note' => 'Changed our minds about this one.'])
            ->assertSessionHasErrors('status');
    });

    it('declines with a reason the shopper reads', function () {
        $parcel = parcelToReport();
        $report = openReportOn($parcel);

        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.decline', $report), ['note' => 'Too short'])
            ->assertSessionHasErrors(['note' => 'Add a little more, so the shopper understands why.']);

        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.decline', $report), ['note' => 'The photo shows a different mug from ours.'])
            ->assertRedirect();

        expect($report->fresh()->only('resolution', 'stall_note'))
            ->toBe(['resolution' => ProblemResolution::Declined, 'stall_note' => 'The photo shows a different mug from ours.']);
        Notification::assertSentTo($parcel->order->user, ProblemUpdated::class, fn (ProblemUpdated $n) => $n->event === ProblemUpdated::DECLINED
            && str_contains(implode(' ', $n->toMail($parcel->order->user)->introLines), 'The photo shows a different mug from ours.'));
    });

    it('shows the shopper the stall’s reply and the refund', function () {
        $parcel = parcelToReport();
        $report = openReportOn($parcel, attributes: [
            'refund_account_type' => 'gcash', 'refund_account_name' => 'Ana Reyes', 'refund_account_number' => '09171234567',
        ]);
        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.refund', $report), ['type' => 'full', 'method' => 'gcash', 'reference' => '7788990']);

        $this->actingAs($parcel->order->user)->get(route('account.problems.show', $report))
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.resolution', 'refunded')
                ->where('report.refund_to', 'GCash •••• 4567')
                ->where('report.refund_account', null)
                ->where('report.refunds.0.amount_cents', 90000)
                ->where('report.refunds.0.status_label', 'Sent, waiting for the shopper to confirm'));
    });

    it('lists each refund on the stall’s earnings page', function () {
        $parcel = parcelToReport();
        $report = openReportOn($parcel);
        $this->actingAs(stallOwner($parcel))->post(route('vendor.problems.refund', $report), [
            'type' => 'partial', 'amount' => '250', 'method' => 'gcash', 'reference' => '1234567', 'note' => 'The mug.',
        ]);

        $this->actingAs(stallOwner($parcel))->get(route('vendor.earnings.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('refunds', 1)
                ->where('refunds.0.parcel', $parcel->number)
                ->where('refunds.0.amount_cents', 25000)
                ->where('refunds.0.commission_returned_cents', 2500)
                ->where('summary.commission_returned_cents', 2500));
    });
});

describe('problems:escalate-overdue', function () {
    it('hands reports the stall didn’t answer to staff and tells both sides', function () {
        $parcel = parcelToReport();
        $late = openReportOn($parcel, attributes: ['reply_due_at' => now()->subMinute()]);
        $onTime = openReportOn(parcelToReport(), attributes: ['reply_due_at' => now()->addHour()]);

        $this->artisan('problems:escalate-overdue')->expectsOutputToContain('Escalated 1')->assertSuccessful();

        expect($late->fresh()->only('status', 'escalation_reason'))->toBe(['status' => ProblemStatus::Escalated, 'escalation_reason' => 'stall_no_reply'])
            ->and($onTime->fresh()->status)->toBe(ProblemStatus::Open);
        Notification::assertSentTo($parcel->order->user, ProblemUpdated::class, fn (ProblemUpdated $n) => $n->event === ProblemUpdated::ESCALATED);
        Notification::assertSentTo(stallOwner($parcel), ProblemEscalatedToStall::class);

        // Running again changes nothing.
        $this->artisan('problems:escalate-overdue')->expectsOutputToContain('Escalated 0');
    });

    it('hands over returns not marked received in time', function () {
        $parcel = parcelToReport();
        $overdue = openReportOn($parcel, attributes: ['status' => ProblemStatus::AwaitingReturn, 'return_requested_at' => now()->subDays(ProblemReport::RETURN_DAYS)->subMinute()]);
        $back = openReportOn(parcelToReport(), attributes: ['status' => ProblemStatus::AwaitingReturn, 'return_requested_at' => now()->subDays(20), 'return_received_at' => now()->subDay()]);
        $recent = openReportOn(parcelToReport(), attributes: ['status' => ProblemStatus::AwaitingReturn, 'return_requested_at' => now()->subDays(3)]);

        $this->artisan('problems:escalate-overdue')->assertSuccessful();

        expect($overdue->fresh()->escalation_reason)->toBe('return_overdue')
            ->and($back->fresh()->status)->toBe(ProblemStatus::AwaitingReturn)
            ->and($recent->fresh()->status)->toBe(ProblemStatus::AwaitingReturn);
    });

    it('is scheduled every minute', function () {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command, 'problems:escalate-overdue'));

        expect($events)->toHaveCount(1)->and($events->first()->expression)->toBe('* * * * *');
    });
});
