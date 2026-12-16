<?php

use App\Models\ProblemReport;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Notifications\LegalDocumentChanged;
use App\Notifications\OrderPlaced;
use App\Support\Legal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
| The Returns & Refunds Policy (/refunds): the one place the refund rules are
| written, linked from where shoppers need it, and announcing legal changes.
*/

it('shows the policy with the figures and support email from config', function () {
    config(['gooditems.contact.support_email' => 'help@palengke.example']);

    $this->get('/refunds')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Storefront/Legal')
        ->where('document.title', 'Returns & Refunds Policy')
        ->where('document.toc', fn ($toc) => collect($toc)->pluck('title')->all() === [
            "What's covered", 'How to report a problem', 'What happens next', 'Sending an item back',
            'How you get your money back', 'Partial refunds and replacements', 'Cancelled orders', 'Your rights', 'Contact us',
        ])
        ->where('document.html', fn (string $html) => str_contains($html, ProblemReport::REPORT_DAYS.' days from delivery')
            && str_contains($html, 'replies within '.ProblemReport::REPLY_DAYS.' days')
            && str_contains($html, 'RA 7394') && str_contains($html, 'RA 11967')
            && str_contains($html, 'mailto:help@palengke.example')
            && ! str_contains($html, '{')));
});

it('is linked from the Terms and the Seller Agreement, which don’t repeat its rules', function () {
    $refunds = route('legal.refunds');
    $terms = Legal::document('terms')['html'];
    $seller = Legal::document('seller-terms')['html'];

    expect($terms)->toContain('href="'.$refunds.'"')
        ->and($seller)->toContain('href="'.$refunds.'"');

    // The shopper-facing rules live only in the policy.
    foreach (['How refunds are paid', 'What the stall does', 'When Gooditems steps in', 'never more than you paid', 'Tap <strong>It arrived</strong>'] as $rule) {
        expect($terms)->not->toContain($rule)->and($seller)->not->toContain($rule);
    }
    expect(substr_count(strtolower($terms), 'banking days'))->toBe(0)
        ->and(Legal::document('refunds')['html'])->toContain('banking days');
});

it('links the policy from the product page, the sitemap and the order email', function () {
    $product = Product::factory()->published()->create();

    $this->get(route('products.show', $product->slug))
        ->assertInertia(fn (Assert $page) => $page->where('reportDays', ProblemReport::REPORT_DAYS));

    $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>'.route('legal.refunds').'</loc>', false);

    $parcel = parcelToReport();
    $mail = (new OrderPlaced($parcel->order))->toMail($parcel->order->user)->render();
    expect((string) $mail)->toContain(route('legal.refunds'));
});

describe('legal:announce', function () {
    beforeEach(fn () => Notification::fake());

    it('emails every active account about a change with enough notice', function () {
        Carbon::setTestNow('2026-12-01 09:00');
        $date = Legal::document('terms')['effective']->toDateString();
        Carbon::setTestNow(Carbon::parse($date)->subDays(8));
        $users = User::factory()->count(2)->create();
        $suspended = User::factory()->create(['suspended_at' => now()]);

        $this->artisan('legal:announce', ['document' => 'terms', 'effective' => $date, '--force' => true])
            ->expectsOutputToContain('Queued 2 emails')->assertSuccessful();

        Notification::assertSentTo($users, LegalDocumentChanged::class, fn (LegalDocumentChanged $n) => $n->document === 'terms');
        Notification::assertNotSentTo($suspended, LegalDocumentChanged::class);
        Carbon::setTestNow();
    });

    it('sends the Seller Agreement only to store owners, with 14 days’ notice', function () {
        $date = Legal::document('seller-terms')['effective'];
        Carbon::setTestNow($date->copy()->subDays(10));
        $owner = Store::factory()->approved()->create()->user;
        $shopper = User::factory()->create();

        $this->artisan('legal:announce', ['document' => 'seller-terms', 'effective' => $date->toDateString(), '--force' => true])
            ->expectsOutputToContain('less than 14 days')->assertFailed();
        $this->artisan('legal:announce', ['document' => 'seller-terms', 'effective' => $date->toDateString(), '--force' => true, '--short-notice' => true])
            ->assertSuccessful();

        Notification::assertSentTo($owner, LegalDocumentChanged::class);
        Notification::assertNotSentTo($shopper, LegalDocumentChanged::class);
        Carbon::setTestNow();
    });

    it('refuses a date the document doesn’t say, or an unknown document', function () {
        $this->artisan('legal:announce', ['document' => 'refunds', 'effective' => '2030-01-01', '--force' => true])
            ->expectsOutputToContain('Update its version and effective date first')->assertFailed();
        $this->artisan('legal:announce', ['document' => 'cookies', 'effective' => '2030-01-01', '--force' => true])->assertFailed();
        Notification::assertNothingSent();
    });
});
