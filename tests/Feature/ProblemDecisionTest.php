<?php

use App\Enums\ModerationAction;
use App\Enums\ProblemResolution;
use App\Enums\ProblemStatus;
use App\Enums\UserRole;
use App\Models\ModerationLog;
use App\Models\ProblemReport;
use App\Models\Refund;
use App\Models\Store;
use App\Models\SubOrder;
use App\Models\User;
use App\Notifications\ProblemDecidedForStall;
use App\Notifications\ProblemEscalatedToStall;
use App\Notifications\ProblemUpdated;
use App\Support\AdminMetrics;
use App\Support\StoreEarnings;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Step 3 of problems: the shopper asking staff to look again, confirming or
 * disputing a Cash on Delivery refund, and staff deciding escalated reports.
 * The parcel from parcelToReport(): items ₱800, shipping ₱100, 10% commission.
 */
beforeEach(function () {
    Notification::fake();
    config(['services.paymongo.secret_key' => 'sk_test_x']);
});

/** A report on one mug, in the given state. */
function reportIn(SubOrder $parcel, array $attributes = []): ProblemReport
{
    $report = ProblemReport::factory()->for($parcel)->create($attributes);
    $report->items()->create(['order_item_id' => $parcel->items[0]->id, 'quantity' => 1]);

    return $report;
}

function problemStaff(UserRole $role = UserRole::Moderator): User
{
    return $role === UserRole::Admin
        ? User::factory()->admin()->create()
        : User::factory()->moderator()->create();
}

/** A stall's GCash refund of ₱250 on the report, waiting for the shopper. */
function stallRefund(ProblemReport $report, array $attributes = []): Refund
{
    $refund = (new Refund)->forceFill([
        'sub_order_id' => $report->sub_order_id, 'problem_report_id' => $report->id,
        'amount_cents' => 25000, 'items_cents' => 25000, 'shipping_cents' => 0, 'commission_returned_cents' => 2500,
        'reason' => Refund::PROBLEM_REPORTED, 'method' => Refund::METHOD_GCASH, 'from_platform' => false,
        'reference' => '0042118', 'status' => 'sent', ...$attributes,
    ]);
    $refund->save();

    return $refund;
}

describe('the shopper asks staff to look again', function () {
    it('escalates a declined report within the days allowed', function () {
        $parcel = parcelToReport();
        $report = reportIn($parcel, ['status' => ProblemStatus::Resolved, 'resolution' => ProblemResolution::Declined,
            'resolved_at' => now()->subDay(), 'stall_response' => 'decline', 'stall_note' => 'Looks fine to us.']);

        $this->actingAs($parcel->order->user)->get(route('account.problems.show', $report))
            ->assertInertia(fn (Assert $page) => $page->where('can.escalate', true));

        $this->actingAs($parcel->order->user)->post(route('account.problems.escalate', $report), ['note' => 'The chip is clear in my second photo.'])
            ->assertRedirect(route('account.problems.show', $report));

        expect($report->fresh()->only('status', 'escalation_reason', 'escalation_note'))
            ->toBe(['status' => ProblemStatus::Escalated, 'escalation_reason' => 'shopper', 'escalation_note' => 'The chip is clear in my second photo.']);
        Notification::assertSentTo($parcel->store->user, ProblemEscalatedToStall::class);
    });

    it('can’t escalate too late, a full refund, someone else’s report, or a staff decision', function (string $case) {
        $parcel = parcelToReport();
        $attributes = ['status' => ProblemStatus::Resolved, 'resolution' => ProblemResolution::Declined, 'resolved_at' => now()->subDay()];
        $user = $parcel->order->user;
        match ($case) {
            'too late' => $attributes['resolved_at'] = now()->subDays(ProblemReport::ESCALATE_DAYS)->subMinute(),
            'full refund' => $attributes['resolution'] = ProblemResolution::Refunded,
            'decided' => $attributes += ['decided_at' => now(), 'decided_by' => problemStaff()->id, 'decision_note' => 'Final.'],
            'someone else' => $user = User::factory()->create(),
        };
        $report = reportIn($parcel, $attributes);

        $this->actingAs($user)->post(route('account.problems.escalate', $report), ['note' => 'Please look at this again.'])->assertForbidden();
        expect($report->fresh()->status)->toBe(ProblemStatus::Resolved);
    })->with(['too late', 'full refund', 'decided', 'someone else']);

    it('needs a note', function () {
        $parcel = parcelToReport();
        $report = reportIn($parcel, ['status' => ProblemStatus::Resolved, 'resolution' => ProblemResolution::Declined, 'resolved_at' => now()]);

        $this->actingAs($parcel->order->user)->post(route('account.problems.escalate', $report), ['note' => ''])
            ->assertSessionHasErrors(['note' => 'Tell us why the stall’s answer doesn’t put it right.']);
    });
});

describe('Cash on Delivery refunds: confirm or dispute', function () {
    it('confirms that it arrived', function () {
        $parcel = parcelToReport();
        $report = reportIn($parcel, ['status' => ProblemStatus::Resolved, 'resolution' => ProblemResolution::PartiallyRefunded, 'resolved_at' => now()]);
        $refund = stallRefund($report);

        $this->actingAs($parcel->order->user)->get(route('account.problems.show', $report))
            ->assertInertia(fn (Assert $page) => $page->where('can.confirm', [$refund->id])->where('can.dispute', [$refund->id]));

        $this->actingAs($parcel->order->user)->post(route('account.problems.refunds.confirm', [$report, $refund]))->assertRedirect();

        expect($refund->fresh()->confirmed_at)->not->toBeNull();
        $this->actingAs($parcel->order->user)->post(route('account.problems.refunds.dispute', [$report, $refund]))
            ->assertSessionHasErrors('refund');
    });

    it('sends a refund that never arrived to staff', function () {
        $parcel = parcelToReport();
        $report = reportIn($parcel, ['status' => ProblemStatus::Resolved, 'resolution' => ProblemResolution::Refunded, 'resolved_at' => now()]);
        $refund = stallRefund($report);

        $this->actingAs($parcel->order->user)->post(route('account.problems.refunds.dispute', [$report, $refund]))->assertRedirect();

        expect($refund->fresh()->disputed_at)->not->toBeNull()
            ->and($report->fresh()->only('status', 'escalation_reason'))->toBe(['status' => ProblemStatus::Escalated, 'escalation_reason' => 'refund_not_received']);
        Notification::assertSentTo($parcel->store->user, ProblemEscalatedToStall::class);
    });

    it('refuses another shopper', function () {
        $parcel = parcelToReport();
        $report = reportIn($parcel, ['status' => ProblemStatus::Resolved, 'resolution' => ProblemResolution::Refunded, 'resolved_at' => now()]);
        $refund = stallRefund($report);

        $this->actingAs(User::factory()->create())->post(route('account.problems.refunds.confirm', [$report, $refund]))->assertForbidden();
        expect($refund->fresh()->confirmed_at)->toBeNull();
    });

    it('counts unanswered refunds as received after the days allowed', function () {
        $parcel = parcelToReport();
        $report = reportIn($parcel, ['status' => ProblemStatus::Resolved, 'resolved_at' => now()]);
        $old = stallRefund($report);
        $old->forceFill(['created_at' => now()->subDays(ProblemReport::CONFIRM_DAYS)->subMinute()])->save();
        $recent = stallRefund($report);
        $disputed = stallRefund($report, ['disputed_at' => now()]);
        $disputed->forceFill(['created_at' => now()->subDays(30)])->save();

        $this->artisan('problems:confirm-refunds')->expectsOutputToContain('Confirmed 1')->assertSuccessful();

        expect($old->fresh()->confirmed_at)->not->toBeNull()
            ->and($recent->fresh()->confirmed_at)->toBeNull()
            ->and($disputed->fresh()->confirmed_at)->toBeNull();
    });
});

describe('staff decide escalated reports', function () {
    it('lets moderators and admins see the queue, and nobody else', function () {
        $parcel = parcelToReport();
        $report = reportIn($parcel, ['status' => ProblemStatus::Escalated, 'escalated_at' => now(), 'escalation_reason' => 'stall_no_reply']);

        foreach ([UserRole::Moderator, UserRole::Admin] as $role) {
            $this->actingAs(problemStaff($role))->get(route('admin.problems.index'))
                ->assertInertia(fn (Assert $page) => $page->component('Admin/Problems/Index')
                    ->where('counts.escalated', 1)->where('reports.data.0.id', $report->id)->where('adminCounts.escalatedProblems', 1));
            $this->actingAs(problemStaff($role))->get(route('admin.problems.show', $report))
                ->assertInertia(fn (Assert $page) => $page->where('can.decide', true)->where('report.parcel.recipient_name', 'Ana Reyes'));
        }

        $this->actingAs($parcel->order->user)->get(route('admin.problems.index'))->assertForbidden();
        $this->actingAs($parcel->store->user)->get(route('admin.problems.show', $report))->assertForbidden();
        $this->actingAs($parcel->store->user)->post(route('admin.problems.decide', $report), ['decision' => 'decline', 'reason' => 'Trying to decide my own.'])->assertForbidden();
        $this->post(route('logout'));
        $this->get(route('admin.problems.index'))->assertRedirect(route('login'));
    });

    it('declines with a reason, logged, and tells both sides', function () {
        $parcel = parcelToReport();
        $report = reportIn($parcel, ['status' => ProblemStatus::Escalated, 'escalated_at' => now(), 'escalation_reason' => 'shopper']);
        $moderator = problemStaff();

        $this->actingAs($moderator)->post(route('admin.problems.decide', $report), ['decision' => 'decline', 'reason' => 'The photos show wear from use, not damage in transit.'])
            ->assertRedirect(route('admin.problems.show', $report));

        expect($report->fresh()->only('status', 'resolution', 'decided_by'))
            ->toBe(['status' => ProblemStatus::Resolved, 'resolution' => ProblemResolution::Declined, 'decided_by' => $moderator->id])
            ->and(ModerationLog::sole()->only('action', 'actor_id'))->toBe(['action' => ModerationAction::ProblemDecided, 'actor_id' => $moderator->id]);
        Notification::assertSentTo($parcel->order->user, ProblemUpdated::class, fn (ProblemUpdated $n) => $n->event === ProblemUpdated::DECIDED);
        Notification::assertSentTo($parcel->store->user, ProblemDecidedForStall::class);

        // Final: no second decision, and the shopper can't escalate it again.
        $this->actingAs($moderator)->post(route('admin.problems.decide', $report), ['decision' => 'refund', 'reason' => 'Changing my mind here.'])->assertForbidden();
        expect(Gate::forUser($parcel->order->user)->allows('escalate', $report->fresh()))->toBeFalse();
    });

    it('refunds a Cash on Delivery parcel from Gooditems, taking it off the stall’s balance', function () {
        $parcel = parcelToReport();
        $report = reportIn($parcel, ['status' => ProblemStatus::Escalated, 'escalated_at' => now(), 'escalation_reason' => 'stall_no_reply']);
        $before = StoreEarnings::summary($parcel->store);

        $this->actingAs(problemStaff(UserRole::Admin))->post(route('admin.problems.decide', $report), [
            'decision' => 'partial_refund', 'amount' => '250', 'method' => 'gcash', 'reference' => 'GI-REF-889', 'reason' => 'One mug cracked; the stall didn’t reply.',
        ])->assertSessionHasNoErrors();

        expect(Refund::sole()->only('amount_cents', 'commission_returned_cents', 'from_platform', 'method'))
            ->toBe(['amount_cents' => 25000, 'commission_returned_cents' => 2500, 'from_platform' => true, 'method' => 'gcash'])
            ->and($report->fresh()->resolution)->toBe(ProblemResolution::PartiallyRefunded);

        // Gooditems paid it, so the stall's share comes off what it's owed.
        $after = StoreEarnings::summary($parcel->store);
        expect($after['balance_cents'])->toBe($before['balance_cents'] - 22500);
    });

    it('needs the method and reference on Cash on Delivery, and a reason always', function () {
        $parcel = parcelToReport();
        $report = reportIn($parcel, ['status' => ProblemStatus::Escalated, 'escalated_at' => now()]);

        $this->actingAs(problemStaff())->post(route('admin.problems.decide', $report), ['decision' => 'refund'])
            ->assertSessionHasErrors(['method', 'reference', 'reason' => 'Say why. The shopper and the stall both read it.']);
        expect(Refund::count())->toBe(0);
    });

    it('refunds an online parcel through PayMongo', function () {
        Http::fake(['https://api.paymongo.com/v1/refunds' => Http::response(['data' => ['id' => 'ref_d1', 'attributes' => ['status' => 'pending']]])]);
        $parcel = parcelToReport(online: true);
        $report = reportIn($parcel, ['status' => ProblemStatus::Escalated, 'escalated_at' => now()]);

        $this->actingAs(problemStaff())->post(route('admin.problems.decide', $report), ['decision' => 'refund', 'reason' => 'The stall didn’t answer in time.'])
            ->assertSessionHasNoErrors();

        Http::assertSentCount(1);
        expect(Refund::sole()->only('amount_cents', 'method', 'from_platform'))->toBe(['amount_cents' => 90000, 'method' => 'paymongo', 'from_platform' => true]);
    });

    it('cancels a disputed stall refund when deciding to refund, and confirms it when declining', function (string $decision) {
        $parcel = parcelToReport();
        $report = reportIn($parcel, ['status' => ProblemStatus::Escalated, 'escalated_at' => now(), 'escalation_reason' => 'refund_not_received']);
        $disputed = stallRefund($report, ['disputed_at' => now()]);

        $this->actingAs(problemStaff())->post(route('admin.problems.decide', $report), [
            'decision' => $decision, 'method' => 'gcash', 'reference' => 'GI-REF-1', 'reason' => 'Checked the stall’s GCash history.',
        ])->assertSessionHasNoErrors();

        if ($decision === 'refund') {
            // The failed one no longer counts, so the full ₱900 is refunded again.
            expect($disputed->fresh()->status)->toBe('failed')
                ->and(Refund::query()->where('from_platform', true)->sole()->amount_cents)->toBe(90000);
        } else {
            expect($disputed->fresh()->confirmed_at)->not->toBeNull()->and(Refund::count())->toBe(1);
        }
    })->with(['refund', 'decline']);

    it('has the stall send a replacement staff decided on', function () {
        $parcel = parcelToReport();
        $report = reportIn($parcel, ['status' => ProblemStatus::Escalated, 'escalated_at' => now()]);
        $this->actingAs(problemStaff())->post(route('admin.problems.decide', $report), ['decision' => 'replacement', 'reason' => 'Same mug again, as asked.']);

        $this->actingAs($parcel->store->user)->get(route('vendor.problems.show', $report))
            ->assertInertia(fn (Assert $page) => $page->where('can.shipReplacement', true)->where('decisionNote', 'Same mug again, as asked.'));

        $this->actingAs($parcel->store->user)->post(route('vendor.problems.replace', $report), ['courier' => 'J&T Express', 'tracking_number' => 'JT0001112223'])
            ->assertRedirect();
        expect($report->fresh()->only('resolution', 'replacement_tracking'))->toBe(['resolution' => ProblemResolution::Replaced, 'replacement_tracking' => 'JT0001112223']);

        // Only once.
        $this->actingAs($parcel->store->user)->post(route('vendor.problems.replace', $report), ['courier' => 'LBC', 'tracking_number' => 'LBC99999999'])->assertForbidden();
    });

    it('lists decisions in the moderation log for moderators', function () {
        $parcel = parcelToReport();
        $report = reportIn($parcel, ['status' => ProblemStatus::Escalated, 'escalated_at' => now()]);
        $this->actingAs(problemStaff())->post(route('admin.problems.decide', $report), ['decision' => 'decline', 'reason' => 'Not covered: changed their mind.']);

        $this->actingAs(problemStaff())->get(route('admin.log', ['type' => 'problems']))
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 1)
                ->where('logs.data.0.subject.label', 'Problem '.$report->reference())
                ->where('logs.data.0.subject.href', route('admin.problems.show', $report)));
    });
});

it('takes refunds after problem reports out of the admin sales and commission', function () {
    $store = Store::factory()->approved()->withShippingFee(10000)->create();
    $parcel = parcelToReport(store: $store);
    $parcel->order->forceFill(['created_at' => now()->subDay()])->save();
    $before = AdminMetrics::for('7d')->sales();

    $report = reportIn($parcel, ['status' => ProblemStatus::Resolved, 'resolved_at' => now()]);
    stallRefund($report);

    $after = AdminMetrics::for('7d')->sales();
    expect($after['sales_cents'][0])->toBe($before['sales_cents'][0] - 25000)
        ->and($after['commission_cents'][0])->toBe($before['commission_cents'][0] - 2500);
});
