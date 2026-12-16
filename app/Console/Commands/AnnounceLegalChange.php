<?php

namespace App\Console\Commands;

use App\Enums\StoreStatus;
use App\Models\User;
use App\Notifications\LegalDocumentChanged;
use App\Support\Legal;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Emails everyone a legal document applies to that it changes on a date.
 * Edit the document's version and effective date first; this checks they
 * match. Notice: 7 days for shoppers' documents, 14 for the Seller Agreement
 * (as the documents themselves promise). --short-notice skips that check,
 * for changes the law requires sooner.
 */
class AnnounceLegalChange extends Command
{
    protected $signature = 'legal:announce {document : terms, seller-terms, privacy or refunds} {effective : the date it takes effect, YYYY-MM-DD} {--short-notice} {--force : don\'t ask to confirm}';

    protected $description = 'Email accounts that a legal document changes on a date';

    public function handle(): int
    {
        $document = $this->argument('document');
        if (! array_key_exists($document, Legal::DOCUMENTS)) {
            $this->error('Unknown document. Use one of: '.implode(', ', array_keys(Legal::DOCUMENTS)).'.');

            return self::FAILURE;
        }

        $tz = config('app.timezone');
        try {
            $effective = Carbon::createFromFormat('!Y-m-d', $this->argument('effective'), $tz);
        } catch (\Throwable) {
            $effective = false;
        }
        if (! $effective) {
            $this->error('Give the effective date as YYYY-MM-DD.');

            return self::FAILURE;
        }

        $inFile = Legal::document($document)['effective']->toDateString();
        if ($inFile !== $effective->toDateString()) {
            $this->error("resources/legal/{$document}.md says it takes effect on {$inFile}. Update its version and effective date first.");

            return self::FAILURE;
        }

        $days = $document === 'seller-terms' ? 14 : 7;
        if (! $this->option('short-notice') && $effective->lt(Carbon::today($tz)->addDays($days))) {
            $this->error("That's less than {$days} days away. Choose a later date, or use --short-notice when the law requires the change sooner.");

            return self::FAILURE;
        }

        $users = User::query()->whereNull('suspended_at');
        if ($document === 'seller-terms') {
            $users->whereHas('store', fn ($q) => $q->whereIn('status', [StoreStatus::Approved, StoreStatus::Pending, StoreStatus::Suspended]));
        }

        $count = $users->count();
        if (! $this->option('force') && ! $this->confirm("Email {$count} accounts that the ".Legal::DOCUMENTS[$document]." changes on {$effective->format('F j, Y')}?")) {
            return self::FAILURE;
        }

        $users->lazyById(500)->each(fn (User $user) => $user->notify(new LegalDocumentChanged($document, $effective->toDateString())));
        $this->info("Queued {$count} emails.");

        return self::SUCCESS;
    }
}
