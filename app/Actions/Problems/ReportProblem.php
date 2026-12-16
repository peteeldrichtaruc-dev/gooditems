<?php

namespace App\Actions\Problems;

use App\Enums\ProblemStatus;
use App\Models\PayoutAccount;
use App\Models\ProblemReport;
use App\Models\SubOrder;
use App\Models\User;
use App\Notifications\ProblemReceived;
use App\Notifications\ProblemReported;
use App\Support\Media;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Opens a problem report on a delivered parcel. The parcel is locked and the
 * rules checked again, so two quick submits can't open two reports.
 */
class ReportProblem
{
    /**
     * @param  array{reason: string, note: string, wanted: string, items: list<array{id: int|string, quantity: int|string}>, refund_account_type?: ?string, refund_bank_name?: ?string, refund_account_name?: ?string, refund_account_number?: ?string}  $data
     * @param  list<UploadedFile>  $photos
     */
    public function __invoke(User $shopper, SubOrder $subOrder, array $data, array $photos): ProblemReport
    {
        // Store the files first: a rolled-back report only leaves orphans, never a report without its photos.
        $paths = array_map(fn (UploadedFile $file) => $file->store('problems', Media::diskName()), $photos);

        try {
            return DB::transaction(function () use ($shopper, $subOrder, $data, $paths) {
                $locked = SubOrder::query()->lockForUpdate()->findOrFail($subOrder->id);

                if (! $shopper->can('create', [ProblemReport::class, $locked])) {
                    throw new AuthorizationException('This parcel can’t be reported any more.');
                }

                $report = new ProblemReport([
                    'reason' => $data['reason'],
                    'note' => trim($data['note']),
                    'wanted' => $data['wanted'],
                ]);
                $report->subOrder()->associate($locked);
                $report->user()->associate($shopper);
                $report->status = ProblemStatus::Open;
                $report->reply_due_at = now()->addDays(ProblemReport::REPLY_DAYS);
                if (! $locked->order()->firstOrFail()->paidOnline() && ! empty($data['refund_account_type'])) {
                    $gcash = $data['refund_account_type'] === PayoutAccount::GCASH;
                    $report->forceFill([
                        'refund_account_type' => $data['refund_account_type'],
                        'refund_bank_name' => $gcash ? null : $data['refund_bank_name'],
                        'refund_account_name' => $data['refund_account_name'],
                        'refund_account_number' => $data['refund_account_number'],
                    ]);
                }
                $report->save();

                foreach ($data['items'] as $line) {
                    $report->items()->create(['order_item_id' => (int) $line['id'], 'quantity' => (int) $line['quantity']]);
                }
                foreach (array_values($paths) as $i => $path) {
                    $report->photos()->create(['path' => $path, 'position' => $i]);
                }

                $locked->load('store.user');
                $locked->store->user?->notify(new ProblemReported($report));
                $shopper->notify(new ProblemReceived($report));

                return $report;
            });
        } catch (\Throwable $e) {
            foreach ($paths as $path) {
                Media::delete($path);
            }

            throw $e;
        }
    }
}
