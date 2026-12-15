<?php

namespace App\Http\Controllers\Vendor;

use App\Actions\Orders\FulfilSubOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\CancelSubOrderRequest;
use App\Http\Requests\Vendor\ShipSubOrderRequest;
use App\Models\SubOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/** The buttons on a stall's order page: each moves the parcel one step. */
class FulfilmentController extends Controller
{
    public function __construct(private FulfilSubOrder $fulfil) {}

    public function pack(SubOrder $subOrder): RedirectResponse
    {
        Gate::authorize('update', $subOrder);
        $this->fulfil->startPacking($subOrder);

        return $this->done($subOrder, 'Marked as packing. Ship it when it’s ready.');
    }

    public function ship(ShipSubOrderRequest $request, SubOrder $subOrder): RedirectResponse
    {
        $this->fulfil->ship($subOrder, $request->validated('courier'), $request->validated('tracking_number'));

        return $this->done($subOrder, 'Marked as shipped. Mark it delivered once the courier hands it over.');
    }

    public function tracking(ShipSubOrderRequest $request, SubOrder $subOrder): RedirectResponse
    {
        $this->fulfil->correctTracking($subOrder, $request->validated('courier'), $request->validated('tracking_number'));

        return $this->done($subOrder, 'Courier and tracking number updated.');
    }

    public function deliver(SubOrder $subOrder): RedirectResponse
    {
        Gate::authorize('update', $subOrder);
        $this->fulfil->deliver($subOrder);

        return $this->done($subOrder, 'Marked as delivered.');
    }

    public function cancel(CancelSubOrderRequest $request, SubOrder $subOrder): RedirectResponse
    {
        $this->fulfil->cancel($subOrder, $request->validated('reason'));

        return $this->done($subOrder, 'Order cancelled. The items are back in stock.');
    }

    private function done(SubOrder $subOrder, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('vendor.orders.show', $subOrder->number);
    }
}
