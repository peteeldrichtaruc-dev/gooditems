<?php

namespace App\Http\Controllers\Account;

use App\Actions\Problems\ReportProblem;
use App\Actions\Problems\ResolveProblem;
use App\Enums\ProblemOutcome;
use App\Enums\ProblemReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\ProblemReportRequest;
use App\Http\Requests\Vendor\PayoutAccountRequest;
use App\Models\OrderItem;
use App\Models\ProblemReport;
use App\Models\Refund;
use App\Models\SubOrder;
use App\Support\ProblemDetails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** A shopper's problem reports: /account/problems. */
class ProblemController extends Controller
{
    public function index(Request $request): Response
    {
        $reports = ProblemReport::query()
            ->where('user_id', $request->user()->id)
            ->with('subOrder.store', 'subOrder.order')
            ->latest('id')
            ->paginate(20);

        return Inertia::render('Account/Problems/Index', [
            'reports' => $reports->through(fn (ProblemReport $r) => [
                'id' => $r->id,
                'reference' => $r->reference(),
                'parcel' => $r->subOrder->number,
                'order_number' => $r->subOrder->order->number,
                'store_name' => $r->subOrder->store->name,
                'reason' => $r->reason->label(),
                'status' => $r->status->value,
                'status_label' => $r->status->label(),
                'created_at' => $r->created_at->timezone('Asia/Manila')->format('j M Y'),
            ]),
        ]);
    }

    public function create(SubOrder $subOrder): Response
    {
        Gate::authorize('create', [ProblemReport::class, $subOrder]);

        $subOrder->load('store', 'order', 'items.product.primaryImage', 'items.product.category.parent');

        return Inertia::render('Account/Problems/Create', [
            'parcel' => [
                'number' => $subOrder->number,
                'order_number' => $subOrder->order->number,
                'store_name' => $subOrder->store->name,
                'delivered_at' => $subOrder->delivered_at->timezone('Asia/Manila')->format('F j'),
                'report_until' => ProblemReport::reportDeadline($subOrder)->timezone('Asia/Manila')->format('F j, g:i A'),
                'paid_online' => $subOrder->order->paidOnline(),
                'items' => $subOrder->items->map(fn (OrderItem $i) => [
                    'id' => $i->id,
                    'name' => $i->product_name,
                    'quantity' => $i->quantity,
                    'unit_price_cents' => $i->unit_price_cents,
                    'image_url' => $i->product?->primaryImage?->url(400),
                    'category_icon' => ($i->product?->category?->icon ?? $i->product?->category?->parent?->icon)?->value,
                ])->values(),
            ],
            'reasons' => collect(ProblemReason::cases())->map(fn (ProblemReason $r) => ['value' => $r->value, 'label' => $r->label()]),
            'outcomes' => collect(ProblemOutcome::cases())->map(fn (ProblemOutcome $o) => ['value' => $o->value, 'label' => $o->label()]),
            'maxPhotos' => ProblemReport::MAX_PHOTOS,
            'banks' => PayoutAccountRequest::BANKS,
            'replyDays' => ProblemReport::REPLY_DAYS,
        ]);
    }

    public function store(ProblemReportRequest $request, SubOrder $subOrder, ReportProblem $report): RedirectResponse
    {
        $problem = $report($request->user(), $subOrder, $request->safe()->only(['reason', 'note', 'wanted', 'items', 'refund_account_type', 'refund_bank_name', 'refund_account_name', 'refund_account_number']), $request->file('photos', []));

        Inertia::flash('toast', ['type' => 'success', 'message' => "Sent to {$subOrder->store->name}. They have ".ProblemReport::REPLY_DAYS.' days to reply.']);

        return to_route('account.problems.show', $problem);
    }

    public function show(ProblemReport $problem): Response
    {
        Gate::authorize('view', $problem);

        $problem->load('refunds');

        return Inertia::render('Account/Problems/Show', [
            'report' => ProblemDetails::for($problem, ProblemDetails::SHOPPER),
            'can' => [
                'escalate' => Gate::allows('escalate', $problem),
                // GCash and bank refunds still waiting for the shopper's answer.
                'confirm' => $problem->refunds->filter(fn (Refund $r) => $r->awaitsConfirmation())->pluck('id')->values(),
                // Only a stall's own refund can be reported as never arriving.
                'dispute' => $problem->refunds->filter(fn (Refund $r) => $r->awaitsConfirmation() && ! $r->from_platform)->pluck('id')->values(),
            ],
            'escalateUntil' => $problem->escalateUntil()?->timezone('Asia/Manila')->format('F j, g:i A'),
            'confirmDays' => ProblemReport::CONFIRM_DAYS,
        ]);
    }

    /** Ask the Gooditems team to look again at the stall's answer. */
    public function escalate(Request $request, ProblemReport $problem, ResolveProblem $resolve): RedirectResponse
    {
        Gate::authorize('escalate', $problem);
        $data = $request->validate(['note' => ['required', 'string', 'min:10', 'max:2000']], [
            'note.required' => 'Tell us why the stall’s answer doesn’t put it right.',
            'note.min' => 'Add a little more, so our team understands.',
            'note.max' => 'Keep it under 2,000 characters.',
        ]);

        $resolve->escalateByShopper($problem, trim($data['note']));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sent to our team. We’ll email you our decision.']);

        return to_route('account.problems.show', $problem);
    }

    public function confirmRefund(ProblemReport $problem, Refund $refund, ResolveProblem $resolve): RedirectResponse
    {
        Gate::authorize('confirmRefund', $problem);
        $resolve->confirmRefund($problem, $refund);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Thanks. We’ve noted that it arrived.']);

        return to_route('account.problems.show', $problem);
    }

    public function disputeRefund(ProblemReport $problem, Refund $refund, ResolveProblem $resolve): RedirectResponse
    {
        Gate::authorize('confirmRefund', $problem);
        $resolve->disputeRefund($problem, $refund);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sent to our team. They’ll check with the stall and email you.']);

        return to_route('account.problems.show', $problem);
    }
}
