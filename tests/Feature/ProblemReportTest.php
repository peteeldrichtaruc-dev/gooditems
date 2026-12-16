<?php

use App\Enums\ProblemStatus;
use App\Enums\SubOrderStatus;
use App\Enums\UserRole;
use App\Models\ProblemReport;
use App\Models\Refund;
use App\Models\SubOrder;
use App\Models\User;
use App\Notifications\ProblemReceived;
use App\Notifications\ProblemReported;
use App\Support\Refundable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 11, step 1: shoppers report a problem with a delivered parcel.
*/

beforeEach(function () {
    Storage::fake('public');
    Notification::fake();
});

/** A valid report for $parcel: the 2 mugs, damaged, refund wanted. */
function problem(SubOrder $parcel, array $overrides = []): array
{
    return [
        'reason' => 'damaged',
        'items' => [['id' => $parcel->items[0]->id, 'quantity' => 1]],
        'note' => 'One mug arrived with a crack along the rim.',
        'wanted' => 'refund',
        'refund_account_type' => 'gcash',
        'refund_account_name' => 'Ana Reyes',
        'refund_account_number' => '+63 917 555 1234',
        ...$overrides,
    ];
}

describe('who can report', function () {
    it('sends guests to log in', function () {
        $parcel = parcelToReport();

        $this->get(route('account.problems.create', $parcel->number))->assertRedirect(route('login'));
        $this->post(route('account.problems.store', $parcel->number), problem($parcel))->assertRedirect(route('login'));
    });

    it('lets the shopper report their own delivered parcel, whatever their role', function (UserRole $role) {
        $buyer = User::factory()->create(['role' => $role]);
        $parcel = parcelToReport($buyer);

        $this->actingAs($buyer)->get(route('account.problems.create', $parcel->number))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Problems/Create')
                ->where('parcel.number', $parcel->number)
                ->where('parcel.paid_online', false)
                ->has('parcel.items', 2)
                ->has('reasons', 5)
                ->where('maxPhotos', 3)
                ->where('replyDays', 3));
    })->with([UserRole::User, UserRole::Moderator, UserRole::Admin]);

    it('refuses anyone else, staff and the stall included', function (string $who) {
        $parcel = parcelToReport();
        $user = match ($who) {
            'stall' => $parcel->store->user,
            'moderator' => User::factory()->create(['role' => UserRole::Moderator]),
            'admin' => User::factory()->create(['role' => UserRole::Admin]),
            default => User::factory()->create(),
        };

        $this->actingAs($user)->get(route('account.problems.create', $parcel->number))->assertForbidden();
        $this->actingAs($user)->post(route('account.problems.store', $parcel->number), problem($parcel))->assertForbidden();
        expect(ProblemReport::count())->toBe(0);
    })->with(['another shopper', 'stall', 'moderator', 'admin']);

    it('only takes delivered parcels', function (SubOrderStatus $status) {
        $parcel = parcelToReport();
        $parcel->forceFill(['status' => $status])->save();

        $this->actingAs($parcel->order->user)->get(route('account.problems.create', $parcel->number))->assertForbidden();
    })->with([SubOrderStatus::Pending, SubOrderStatus::Processing, SubOrderStatus::Shipped, SubOrderStatus::Cancelled]);

    it('closes 7 days after delivery', function () {
        $late = parcelToReport(deliveredAt: now()->subDays(7)->subMinute());
        $inTime = parcelToReport(deliveredAt: now()->subDays(7)->addMinute());

        $this->actingAs($late->order->user)->get(route('account.problems.create', $late->number))->assertForbidden();
        $this->actingAs($inTime->order->user)->get(route('account.problems.create', $inTime->number))->assertOk();
    });

    it('allows one open report per parcel, and another after it’s resolved', function () {
        $parcel = parcelToReport();
        $report = ProblemReport::factory()->for($parcel)->create();

        $this->actingAs($parcel->order->user)->post(route('account.problems.store', $parcel->number), problem($parcel))->assertForbidden();

        $report->forceFill(['status' => ProblemStatus::Resolved, 'resolved_at' => now()])->save();
        $this->actingAs($parcel->order->user)->post(route('account.problems.store', $parcel->number), problem($parcel))
            ->assertSessionHasNoErrors();
        expect($parcel->problemReports()->count())->toBe(2);
    });
});

describe('reporting', function () {
    it('opens the report, saves the photos and tells the stall and the shopper', function () {
        $parcel = parcelToReport();
        $shopper = $parcel->order->user;

        $response = $this->actingAs($shopper)->post(route('account.problems.store', $parcel->number), problem($parcel, [
            'items' => [['id' => $parcel->items[0]->id, 'quantity' => 2], ['id' => $parcel->items[1]->id, 'quantity' => 1]],
            'photos' => [UploadedFile::fake()->image('crack.jpg', 800, 600), UploadedFile::fake()->image('box.png', 800, 600)],
        ]));

        $report = ProblemReport::sole();
        $response->assertRedirect(route('account.problems.show', $report));

        expect($report->status)->toBe(ProblemStatus::Open)
            ->and($report->user_id)->toBe($shopper->id)
            ->and($report->reply_due_at->diffInHours(now()->addDays(3)))->toBeLessThan(1)
            ->and($report->items->pluck('quantity', 'order_item_id')->all())->toBe([$parcel->items[0]->id => 2, $parcel->items[1]->id => 1])
            ->and($report->photos)->toHaveCount(2);
        Storage::disk('public')->assertExists($report->photos->pluck('path')->all());

        Notification::assertSentTo($parcel->store->user, ProblemReported::class);
        Notification::assertSentTo($shopper, ProblemReceived::class);
    });

    it('keeps the Cash on Delivery refund account, number encrypted and tidied', function () {
        $parcel = parcelToReport();

        $this->actingAs($parcel->order->user)->post(route('account.problems.store', $parcel->number), problem($parcel))
            ->assertSessionHasNoErrors();

        $report = ProblemReport::sole();
        expect($report->refund_account_number)->toBe('09175551234')
            ->and($report->refundAccountLabel())->toBe('GCash •••• 1234')
            ->and(DB::table('problem_reports')->value('refund_account_number'))->not->toContain('1234');
    });

    it('needs a refund account for Cash on Delivery, but not for online orders', function () {
        $cod = parcelToReport();
        $this->actingAs($cod->order->user)
            ->post(route('account.problems.store', $cod->number), problem($cod, ['refund_account_type' => null, 'refund_account_name' => '', 'refund_account_number' => '']))
            ->assertSessionHasErrors(['refund_account_type', 'refund_account_name', 'refund_account_number']);

        $online = parcelToReport(online: true);
        $this->actingAs($online->order->user)
            ->post(route('account.problems.store', $online->number), problem($online, ['refund_account_type' => null, 'refund_account_name' => '', 'refund_account_number' => '']))
            ->assertSessionHasNoErrors();
        expect(ProblemReport::sole()->refund_account_type)->toBeNull();
    });

    it('explains each problem in plain words', function (Closure $input, string $field, string $message) {
        $parcel = parcelToReport();

        $this->actingAs($parcel->order->user)
            ->post(route('account.problems.store', $parcel->number), problem($parcel, $input($parcel)))
            ->assertSessionHasErrors([$field => $message]);
        expect(ProblemReport::count())->toBe(0);
    })->with([
        'no reason' => [fn () => ['reason' => ''], 'reason', 'Choose what went wrong.'],
        'no items' => [fn () => ['items' => []], 'items', 'Tick at least one item the problem is about.'],
        'more than bought' => [fn ($p) => ['items' => [['id' => $p->items[1]->id, 'quantity' => 2]]], 'items.0.quantity', 'That’s more than you bought.'],
        'another parcel’s item' => [fn () => ['items' => [['id' => parcelToReport()->items[0]->id, 'quantity' => 1]]], 'items.0.id', 'That item isn’t in this parcel. Reload the page and try again.'],
        'too short' => [fn () => ['note' => 'Broken'], 'note', 'Add a little more, so the stall knows what happened.'],
        'four photos' => [fn () => ['photos' => array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, 4))], 'photos', 'Add up to 3 photos.'],
        'not a photo' => [fn () => ['photos' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')]], 'photos.0', 'Photos must be JPG, PNG or WebP files.'],
        'no outcome' => [fn () => ['wanted' => ''], 'wanted', 'Choose what you’d like.'],
        'bad GCash number' => [fn () => ['refund_account_number' => '12345'], 'refund_account_number', 'Enter a GCash number like 0917 123 4567.'],
        'bank without its name' => [fn () => ['refund_account_type' => 'bank', 'refund_account_number' => '001234567890'], 'refund_bank_name', 'Enter your bank, like BDO or BPI.'],
    ]);
});

describe('following a report', function () {
    it('shows the report to the shopper only', function () {
        $parcel = parcelToReport();
        $report = ProblemReport::factory()->for($parcel)->create();
        $report->items()->create(['order_item_id' => $parcel->items[0]->id, 'quantity' => 1]);

        $this->actingAs($parcel->order->user)->get(route('account.problems.show', $report))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Problems/Show')
                ->where('report.reference', $report->reference())
                ->where('report.status', 'open')
                ->where('report.parcel.number', $parcel->number)
                ->has('report.items', 1));

        $this->actingAs(User::factory()->create())->get(route('account.problems.show', $report))->assertForbidden();
    });

    it('lists the shopper’s own reports', function () {
        $parcel = parcelToReport();
        ProblemReport::factory()->for($parcel)->create();
        ProblemReport::factory()->for(parcelToReport())->create();

        $this->actingAs($parcel->order->user)->get(route('account.problems.index'))
            ->assertInertia(fn (Assert $page) => $page->component('Account/Problems/Index')->has('reports.data', 1));
    });

    it('offers the report link on the order page, with the deadline, until something is open', function () {
        $parcel = parcelToReport(deliveredAt: now()->subDays(2));
        $order = $parcel->order;

        $this->actingAs($order->user)->get(route('account.orders.show', $order))
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.sub_orders.0.can_report', true)
                ->where('order.sub_orders.0.report_until', $parcel->delivered_at->addDays(7)->timezone('Asia/Manila')->format('F j'))
                ->where('order.sub_orders.0.problem', null));

        $report = ProblemReport::factory()->for($parcel)->create();

        $this->actingAs($order->user)->get(route('account.orders.show', $order))
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.sub_orders.0.can_report', false)
                ->where('order.sub_orders.0.problem.id', $report->id)
                ->where('order.sub_orders.0.problem.status_label', 'Waiting for the stall'));
    });
});

it('counts what can still be refunded on a parcel', function () {
    $parcel = parcelToReport(online: true);
    expect(Refundable::for($parcel))->toBe(['items_cents' => 80000, 'shipping_cents' => 10000, 'total_cents' => 90000]);

    $parcel->order->payment->refunds()->create(['sub_order_id' => $parcel->id, 'amount_cents' => 25000, 'items_cents' => 25000, 'reason' => Refund::PROBLEM_REPORTED, 'status' => 'succeeded']);
    $parcel->order->payment->refunds()->create(['sub_order_id' => $parcel->id, 'amount_cents' => 5000, 'items_cents' => 5000, 'reason' => Refund::PROBLEM_REPORTED, 'status' => 'failed']);

    expect(Refundable::for($parcel))->toBe(['items_cents' => 55000, 'shipping_cents' => 10000, 'total_cents' => 65000]);
});

it('spells out the refund and returns policy, and the stall’s part of it', function () {
    $this->get('/refunds')->assertInertia(fn (Assert $page) => $page
        ->where('document.html', fn (string $html) => str_contains($html, '7 days from delivery')
            && str_contains($html, 'replies within 3 days')
            && str_contains($html, 'Return shipping is free for you')
            && str_contains($html, 'after 7 days')
            && str_contains($html, 'RA 7394')
            && str_contains($html, 'RA 11967')
            && ! str_contains($html, '{')));

    $this->get('/terms')->assertInertia(fn (Assert $page) => $page
        ->where('document.html', fn (string $html) => str_contains($html, 'Problems, returns and refunds')
            && str_contains($html, 'within 7 days of delivery')
            && str_contains($html, route('legal.refunds'))));

    $this->get('/seller-terms')->assertInertia(fn (Assert $page) => $page
        ->where('document.html', fn (string $html) => str_contains($html, 'Reply within 3 days')
            && str_contains($html, 'Pay for returns')
            && str_contains($html, 'gives back the commission on the refunded items')));
});
